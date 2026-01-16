<?php
require('../../../config.php');
require_login();
require_sesskey();

$eventtype = required_param('eventtype', PARAM_TEXT);
$description = optional_param('description', '', PARAM_TEXT);

require_once($CFG->dirroot . '/local/learnohub/classes/tracker.php');
\local_learnohub\tracker::log_event($USER->id, $eventtype, $description);

header('Content-Type: application/json');
echo json_encode(['status' => 'ok']);
