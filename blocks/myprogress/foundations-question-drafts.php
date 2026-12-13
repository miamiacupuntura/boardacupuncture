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
