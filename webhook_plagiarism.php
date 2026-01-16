<?php
require('../../../config.php');
global $DB;

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data) {
    http_response_code(400);
    exit('Invalid payload');
}

$custom_id = $data['customId'] ?? '';
$score     = $data['results']['score'] ?? null;

if (!$custom_id || $score === null) {
    http_response_code(400);
    exit('Missing fields');
}

// Extract submissionid and userid from custom_id
list($submissionid, $userid) = explode('_', $custom_id);

// Update plagiarism_percent in rubricscores (or assignments table if you prefer)
$DB->execute("
    UPDATE {local_learnohub_rubricscores}
    SET plagiarism_percent = ?
    WHERE assignmentid = ? AND userid = ?
", [$score, $submissionid, $userid]);

// Optional: Auto-grade based on plagiarism percent
$maxpoints = 10; // Example max rubric points
$pointsawarded = ($score < 10) ? $maxpoints :
                 (($score < 30) ? $maxpoints * 0.7 : $maxpoints * 0.4);

$DB->execute("
    UPDATE {local_learnohub_rubricscores}
    SET pointsawarded = ?
    WHERE assignmentid = ? AND userid = ? AND criterion = 'Plagiarism'
", [$pointsawarded, $submissionid, $userid]);

http_response_code(200);
echo "OK";
