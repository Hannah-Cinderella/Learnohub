<?php

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade script for local_learnohub plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_learnohub_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // --- previous upgrade---
    if ($oldversion < 2025071500) {
        $table = new xmldb_table('local_learnohub_assignments');

        $gradefield = new xmldb_field('grade', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null, 'submitted');
        if (!$dbman->field_exists($table, $gradefield)) {
            $dbman->add_field($table, $gradefield);
        }

        $rubricfield = new xmldb_field('rubricjson', XMLDB_TYPE_TEXT, null, null, null, null, 'grade');
        if (!$dbman->field_exists($table, $rubricfield)) {
            $dbman->add_field($table, $rubricfield);
        }

        $rubrictable = new xmldb_table('local_learnohub_rubricscores');
        if (!$dbman->table_exists($rubrictable)) {
            $rubrictable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $rubrictable->add_field('assignmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_field('criterion', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_field('maxpoints', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_field('pointsawarded', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $rubrictable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $rubrictable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $rubrictable->add_index('assignment_user_idx', XMLDB_INDEX_NOTUNIQUE, ['assignmentid', 'userid']);
            $dbman->create_table($rubrictable);
        }

        upgrade_plugin_savepoint(true, 2025071500, 'local', 'learnohub');
    }

    // --- NEW UPGRADE STEP ---
    if ($oldversion < 2025071600) {
        $table = new xmldb_table('local_learnohub_assignments');

        // Add plagiarism_score
        $plagiarismScoreField = new xmldb_field('plagiarism_score', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, 0, 'rubricjson');
        if (!$dbman->field_exists($table, $plagiarismScoreField)) {
            $dbman->add_field($table, $plagiarismScoreField);
        }

        // Add plagiarism_report_url
        $plagiarismReportField = new xmldb_field('plagiarism_report_url', XMLDB_TYPE_TEXT, null, null, null, null, null, 'plagiarism_score');
        if (!$dbman->field_exists($table, $plagiarismReportField)) {
            $dbman->add_field($table, $plagiarismReportField);
        }

        upgrade_plugin_savepoint(true, 2025071600, 'local', 'learnohub');
    }

    return true;
}
