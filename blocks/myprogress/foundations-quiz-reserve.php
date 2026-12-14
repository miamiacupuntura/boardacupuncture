<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/** Read the source questions set aside for review or future exams. */
function block_myprogress_foundations_quiz_reserve(string $directory): array {
    $items = [];
    foreach (glob("$directory/quiz-reserve/FQ-*.json") ?: [] as $path) {
        $record = json_decode((string)file_get_contents($path), true);
        $item = $record['item'] ?? null;
        if (is_array($item) && isset($item['sourceId'], $item['type'], $item['formattedEnglish'])
                && basename($path) === $item['sourceId'] . '.json') {
            $items[$item['sourceId']] = $item;
        }
    }
    return $items;
}

/** Retrieve a reserved source even if a later Quiz import replaces the active bank. */
function block_myprogress_foundations_quiz_reserved_item(string $directory, string $sourceid): ?array {
    if (!preg_match('/\AFQ-[a-f0-9]{24}\z/', $sourceid)) {
        throw new InvalidArgumentException('Quiz source');
    }
    $path = "$directory/quiz-reserve/$sourceid.json";
    $record = is_readable($path) ? json_decode((string)file_get_contents($path), true) : null;
    return ($record['item']['sourceId'] ?? '') === $sourceid ? $record['item'] : null;
}

/** Update one reserve entry without rewriting the Quiz bank or its linked draft. */
function block_myprogress_foundations_quiz_set_reserve(string $directory, string $sourceid, ?array $item, int $userid): void {
    if (!preg_match('/\AFQ-[a-f0-9]{24}\z/', $sourceid) || ($item !== null && ($item['sourceId'] ?? '') !== $sourceid)) {
        throw new InvalidArgumentException('Quiz source');
    }
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_quiz_reserve')->get_lock($sourceid, 5);
    if (!$lock) {
        throw new RuntimeException('reserve lock');
    }
    try {
        $path = "$directory/quiz-reserve/$sourceid.json";
        clearstatcache(true, $path);
        if ($item !== null && !is_file($path)) {
            block_myprogress_foundations_write_draft("$directory/quiz-reserve", $sourceid, [
                'item' => $item, 'reserved' => time(), 'reservedBy' => $userid,
            ], '');
        } elseif ($item === null && is_file($path) && !unlink($path)) {
            throw new RuntimeException('reserve removal');
        }
    } finally {
        $lock->release();
    }
}

/** Identify the original Quiz row consistently across creation and reserve. */
function block_myprogress_foundations_quiz_reference(array $item): string {
    $format = match ($item['type']) {
        'matching' => 'Matching · ',
        'multiple_response' => 'Multiple response · ',
        default => '',
    };
    return 'Foundations Quiz · ' . $format . $item['sourceTopic'] . ' · #' . $item['sourceNumber'];
}
