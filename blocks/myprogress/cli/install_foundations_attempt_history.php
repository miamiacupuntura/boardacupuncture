<?php
// This file is part of Moodle - http://moodle.org/.

define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');

$dbman = $DB->get_manager();
$table = new xmldb_table('block_myprogress_fom_attempt');
$factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_history');
$lock = $factory->get_lock('install', 10);
if (!$lock) {
    fwrite(STDERR, "No se pudo bloquear la instalación del historial. Intenta de nuevo.\n");
    exit(1);
}
try {
    if (!$dbman->table_exists($table)) {
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('attemptkey', XMLDB_TYPE_CHAR, '24', null, XMLDB_NOTNULL);
        $table->add_field('track', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL);
        $table->add_field('mode', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL);
        $table->add_field('examnumber', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        $table->add_field('casecode', XMLDB_TYPE_CHAR, '60');
        foreach (['score', 'answered', 'total', 'timestarted', 'lastactivity', 'timecompleted'] as $field) {
            $table->add_field($field, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        }
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('user', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('attemptkey', XMLDB_INDEX_UNIQUE, ['attemptkey']);
        $table->add_index('usertrackstart', XMLDB_INDEX_NOTUNIQUE, ['userid', 'track', 'timestarted']);
        $dbman->create_table($table);
    }
} finally {
    $lock->release();
}
echo "Historial de intentos de Foundations listo.\n";
