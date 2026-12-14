<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/** Store the latest progress without copying questions or answers into the history table. */
function block_myprogress_foundations_record_history(int $userid, array $entry): void {
    global $DB;
    $table = 'block_myprogress_fom_attempt';
    if (!$DB->get_manager()->table_exists(new xmldb_table($table))) {
        return;
    }
    $existing = $DB->get_record($table, ['userid' => $userid, 'attemptkey' => $entry['attemptkey']], 'id, timecompleted');
    if ($existing) {
        if (!$existing->timecompleted) {
            $DB->update_record($table, (object) ($entry + ['id' => $existing->id]));
        }
    } else {
        $DB->insert_record($table, (object) ($entry + ['userid' => $userid]));
    }
}

/** Return a student's most recent attempts for the selected section. */
function block_myprogress_foundations_attempt_history(int $userid, string $track): array {
    global $DB;
    $table = 'block_myprogress_fom_attempt';
    if (!$DB->get_manager()->table_exists(new xmldb_table($table))) {
        return [];
    }
    return $DB->get_records($table, ['userid' => $userid, 'track' => $track], 'timestarted DESC, id DESC', '*', 0, 10);
}

/** Score answers in the order served to the student. */
function block_myprogress_foundations_attempt_score(array $attempt, array $questions): int {
    $score = 0;
    foreach ($attempt['answers'] as $index => $choice) {
        $questionkey = $attempt['order'][$index] ?? $index;
        $score += ($questions[$questionkey]['correctLabel'] ?? null) === $choice ? 1 : 0;
    }
    return $score;
}
