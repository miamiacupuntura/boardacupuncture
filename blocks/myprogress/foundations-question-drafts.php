<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Validate the bilingual parts of a draft from the editor or the Moodle AI provider.
 *
 * @param mixed $draft Draft fields
 * @return array Validated draft
 */
function block_myprogress_foundations_validate_draft(mixed $draft): array {
    $letters = ['A', 'B', 'C', 'D'];
    $key = $draft['correctLabel'] ?? null;
    if (!in_array($key, $letters, true)) {
        throw new InvalidArgumentException('correctLabel');
    }

    $field = static function ($value, int $limit): string {
        if (!is_string($value) || trim($value) === '' || core_text::strlen($value) > $limit) {
            throw new InvalidArgumentException('text');
        }
        return trim($value);
    };

    $validated = ['correctLabel' => $key];
    foreach (['en', 'es'] as $lang) {
        $locale = $draft[$lang] ?? [];
        $formatted = [
            'prompt' => $field($locale['prompt'] ?? null, 6000),
            'inference' => $field($locale['inference'] ?? null, 4000),
            'options' => [],
            'reasons' => [],
        ];
        foreach ($letters as $letter) {
            $formatted['options'][$letter] = $field($locale['options'][$letter] ?? null, 1200);
            $formatted['reasons'][$letter] = $field($locale['reasons'][$letter] ?? null, 2000);
        }
        $normalized = array_map(
            static fn(string $option): string => core_text::strtolower(preg_replace('/\s+/u', ' ', $option)),
            $formatted['options']
        );
        if (count(array_unique($normalized)) !== 4) {
            throw new InvalidArgumentException('options');
        }
        $validated[$lang] = $formatted;
    }
    return $validated;
}

/**
 * Render the Herbology Mock feedback headings and derive the verdict from the shared answer key.
 *
 * @param array $locale Validated language-specific question
 * @param string $key Correct letter
 * @param bool $spanish Whether to render Spanish
 * @return array Question in the Herbology bank format
 */
function block_myprogress_foundations_export_locale(array $locale, string $key, bool $spanish): array {
    $inference = $spanish ? 'Paso de inferencia 1' : 'Inference step 1';
    $explanation = ["$inference: " . $locale['inference']];
    $options = [];
    foreach ($locale['options'] as $letter => $text) {
        $options[] = ['label' => $letter, 'text' => $text];
        $heading = $spanish ? "Opción $letter" : "Option $letter";
        $verdict = $letter === $key
            ? ($spanish ? 'Correcta' : 'Correct')
            : ($spanish ? 'Incorrecta' : 'Incorrect');
        $explanation[] = "$heading: $verdict. " . $locale['reasons'][$letter];
    }
    return ['prompt' => $locale['prompt'], 'options' => $options, 'explanation' => implode("\n\n", $explanation)];
}

/**
 * Save a draft atomically under the Moodle data directory with optimistic version checking.
 *
 * @param string $directory Private draft directory
 * @param string $id Server-generated draft identifier
 * @param array $draft Draft to save
 * @param string $revision Content hash for updates, or empty for a new draft
 */
function block_myprogress_foundations_write_draft(string $directory, string $id, array $draft, string $revision): void {
    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_drafts');
    $lock = $factory->get_lock($id, 5);
    if (!$lock) {
        throw new RuntimeException('lock');
    }
    $temporary = null;
    try {
        $path = "$directory/$id.json";
        if (is_file($path)) {
            if ($revision === '' || hash_file('sha256', $path) !== $revision) {
                throw new DomainException('revision');
            }
        } elseif ($revision !== '') {
            throw new DomainException('revision');
        }
        if (!make_writable_directory($directory, false)) {
            throw new RuntimeException('directory');
        }
        $json = json_encode($draft, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $temporary = tempnam($directory, '.draft-');
        if ($temporary === false || file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $path)) {
            throw new RuntimeException('write');
        }
    } finally {
        if ($temporary && is_file($temporary)) {
            unlink($temporary);
        }
        $lock->release();
    }
}

/** Return the target number of questions in each official Foundations domain. */
function block_myprogress_foundations_exam_quotas(): array {
    return ['assessment' => 28, 'differentiation' => 38, 'planning' => 34];
}

/** Read the editable and individually published questions from private storage. */
function block_myprogress_foundations_read_drafts(string $directory, ?array &$revisions = null): array {
    $drafts = [];
    foreach (glob("$directory/FOM-*.json") ?: [] as $path) {
        $content = (string)file_get_contents($path);
        $draft = json_decode($content, true);
        if (isset($draft['updated'], $draft['topic'], $draft['domain'], $draft['questionId'])) {
            $drafts[$draft['questionId']] = $draft;
            if ($revisions !== null) {
                $revisions[$draft['questionId']] = hash('sha256', $content);
            }
        }
    }
    return $drafts;
}

/** Convert a question exported in the bilingual Herbology Mock format into an editable Foundations draft. */
function block_myprogress_foundations_import_draft(mixed $question): array {
    $letters = ['A', 'B', 'C', 'D'];
    $key = $question['correctLabel'] ?? null;
    $id = $question['questionId'] ?? '';
    $domain = $question['domain'] ?? '';
    $topic = $question['topic'] ?? null;
    $category = $question['category'] ?? '';
    $source = $question['source'] ?? '';
    if (!is_string($id) || !preg_match('/\AFOM-[a-f0-9]{24}\z/', $id)
            || !is_string($domain) || !isset(block_myprogress_foundations_exam_quotas()[$domain])
            || !is_string($category) || ($category !== '' && !isset(block_myprogress_foundations_exam_topics()[$category]))
            || !is_string($topic) || trim($topic) === '' || core_text::strlen($topic) > 160
            || !is_string($source) || core_text::strlen($source) > 500 || !in_array($key, $letters, true)) {
        throw new InvalidArgumentException('metadata');
    }
    $draft = ['correctLabel' => $key];
    foreach (['en' => $question, 'es' => $question['translations']['es'] ?? []] as $lang => $locale) {
        $spanish = $lang === 'es';
        $options = $locale['options'] ?? [];
        $explanation = $locale['explanation'] ?? '';
        if (!is_array($options) || array_column($options, 'label') !== $letters || !is_string($explanation)) {
            throw new InvalidArgumentException('format');
        }
        $parts = preg_split('/\R[\t ]*\R/', trim($explanation));
        $inference = $spanish ? 'Paso de inferencia 1: ' : 'Inference step 1: ';
        if (count($parts) !== 5 || !str_starts_with($parts[0], $inference)) {
            throw new InvalidArgumentException('feedback');
        }
        $draft[$lang] = [
            'prompt' => $locale['prompt'] ?? '',
            'inference' => substr($parts[0], strlen($inference)),
            'options' => array_column($options, 'text', 'label'),
            'reasons' => [],
        ];
        foreach ($letters as $index => $letter) {
            $label = ($spanish ? 'Opción ' : 'Option ') . $letter . ': ';
            $verdict = $letter === $key ? ($spanish ? 'Correcta. ' : 'Correct. ') : ($spanish ? 'Incorrecta. ' : 'Incorrect. ');
            $prefix = $label . $verdict;
            if (!str_starts_with($parts[$index + 1], $prefix)) {
                throw new InvalidArgumentException('feedback');
            }
            $draft[$lang]['reasons'][$letter] = substr($parts[$index + 1], strlen($prefix));
        }
    }
    return block_myprogress_foundations_validate_draft($draft) + [
        'questionId' => $id, 'domain' => $domain, 'category' => $category, 'topic' => trim($topic), 'source' => trim($source), 'status' => 'draft',
    ];
}

/** Count the questions explicitly published for Exam 1 in each domain. */
function block_myprogress_foundations_exam_counts(array $drafts): array {
    $counts = array_fill_keys(array_keys(block_myprogress_foundations_exam_quotas()), 0);
    foreach ($drafts as $draft) {
        if ($draft['status'] === 'published' && isset($counts[$draft['domain']])) {
            $counts[$draft['domain']]++;
        }
    }
    return $counts;
}

/** Build the immutable student snapshot after all domain quotas have been met. */
function block_myprogress_foundations_exam_snapshot(array $drafts): array {
    if (block_myprogress_foundations_exam_counts($drafts) !== block_myprogress_foundations_exam_quotas()) {
        throw new DomainException('quota');
    }
    $bydomain = [];
    foreach ($drafts as $draft) {
        if ($draft['status'] === 'published') {
            $bydomain[$draft['domain']][] = $draft;
        }
    }
    $ordered = [];
    foreach (array_keys(block_myprogress_foundations_exam_quotas()) as $domain) {
        usort($bydomain[$domain], static fn(array $a, array $b): int => [$a['published'], $a['questionId']]
            <=> [$b['published'], $b['questionId']]);
        array_push($ordered, ...$bydomain[$domain]);
    }
    return ['published' => time(), 'questions' => $ordered];
}

/** Preserve the Foundations Exams List order in the editorial catalogue. */
function block_myprogress_foundations_exam_topics(): array {
    return [
        'yinyang' => 'Yin Yang Theory',
        'fiveelements' => 'Five Elements',
        'yinyangfive' => 'Yin–Yang and Five Elements (Combined)',
        'zangfu' => 'Zang Fu Theory',
        'zangfuvitals' => 'Zang Fu, Qi, Blood and Body Fluids',
        'vitals' => 'Semiology of Qi, Blood, Essence and Body Fluids',
        'diagnostics' => 'Diagnostic Methods',
        'semiology' => 'Semiology',
        'gynecology' => 'Physiology in Gynecology',
        'differentiation' => 'Differentiation of Syndromes',
        'pulsetongue' => 'Pulse and Tongue',
        'tonguefindings' => 'Tongue According to Clinical Manifestations',
        'pulsefindings' => 'Pulse According to Clinical Manifestations',
        'yinyangpatterns' => 'Patterns According to Yin Yang Theory',
        'fiveelementspatterns' => 'Patterns According to Five Elements Theory',
        'pulsesemiology' => 'Patterns According to Pulse Semiology',
        'eightprinciples' => 'Patterns According to the Eight Principles',
        'sixstages' => 'Patterns According to the Six Stages, Four Levels and San Jiao',
        'zangfupatterns' => 'Patterns According to Zang Fu Theory',
        'vitalpatterns' => 'Patterns According to Qi, Blood, Essence and Body Fluids',
        'extraordinarypatterns' => 'Patterns According to the Eight Extraordinary Channels',
        'rootbranch' => 'Patterns According to Root and Manifestation',
        'casehistory' => 'Patterns According to Case History',
        'patternmatching' => 'Patterns · Matching',
        'menses' => 'Menses Quality According to Gynecology Patterns',
        'strategies' => 'Treatment Strategies',
        'strategiesmatching' => 'Treatment Strategies · Matching',
        'prevention' => 'Prognosis and Prevention',
        'law' => 'Law, Medical Errors',
        'nutrition' => 'Nutrition',
        'pathogens' => 'Pathogenic Factors',
        'channels' => 'Channels Theory',
        'extraordinaryvessels' => 'Eight Extraordinary Vessels',
        'terminology' => 'Standard Terminologies on Traditional Medicine',
    ];
}
