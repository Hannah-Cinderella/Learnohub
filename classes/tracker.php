<?php
namespace local_learnohub;

defined('MOODLE_INTERNAL') || die();

class tracker {

    public static function log_event($userid, $eventtype, $description = '') {
        global $DB;

        $record = new \stdClass();
        $record->userid = $userid;
        $record->eventtype = $eventtype;
        $record->description = $description;
        $record->timecreated = time();

        return $DB->insert_record('local_learnohub_logs', $record);
    }

    public static function get_all_logs() {
        global $DB;
        return $DB->get_records('local_learnohub_logs', [], 'timecreated DESC');
    }

    public static function get_logs_by_user($userid) {
        global $DB;
        return $DB->get_records('local_learnohub_logs', ['userid' => $userid], 'timecreated DESC');
    }
}
