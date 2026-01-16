<?php
require('../../../config.php');
require_login();
require_sesskey();

$assignmentid = required_param('assignmentid', PARAM_INT);
$userid = required_param('userid', PARAM_INT);

// ✅ Safely extract rubric array manually
if (!isset($_POST['rubric']) || !is_array($_POST['rubric'])) {
    print_error('Missing or invalid rubric data');
}
$rubricdata = $_POST['rubric'];
$timecreated = time();

global $DB;

// ✅ Delete existing rubric scores (optional, if you want to overwrite)
$DB->delete_records('local_learnohub_rubricscores', [
    'assignmentid' => $assignmentid,
    'userid' => $userid
]);

// ✅ Insert new rubric scores
foreach ($rubricdata as $key => $entry) {
    if (!isset($entry['criterion'], $entry['max'], $entry['points'], $entry['notes'])) {
        continue;
    }

    $record = new stdClass();
    $record->assignmentid = $assignmentid;
    $record->userid = $userid;
    $record->criterion = clean_param($entry['criterion'], PARAM_TEXT);
    $record->maxpoints = (int)$entry['max'];
    $record->pointsawarded = (int)$entry['points'];
    $record->notes = clean_param($entry['notes'], PARAM_TEXT);
    $record->timecreated = $timecreated;

    $DB->insert_record('local_learnohub_rubricscores', $record);
}

// ✅ Compute and store grade
$total_points = 0;
$max_total = 0;
foreach ($rubricdata as $entry) {
    $total_points += (int)$entry['points'];
    $max_total += (int)$entry['max'];
}

$grade = ($max_total > 0) ? round(($total_points / $max_total) * 5, 2) : 0.0;

// ✅ Update assignment record
$DB->set_field('local_learnohub_assignments', 'grade', $grade, [
    'id' => $assignmentid,
    'userid' => $userid
]);

// ✅ Save rubric as JSON
$DB->set_field('local_learnohub_assignments', 'rubricjson', json_encode($rubricdata), [
    'id' => $assignmentid,
    'userid' => $userid
]);

// ✅ Redirect back to teacher dashboard
redirect(new moodle_url('/local/learnohub/pages/teacher_dashboard.php', [
    'student' => $userid,
    'assignment' => $assignmentid
]), 'Rubric saved successfully.', 2);
