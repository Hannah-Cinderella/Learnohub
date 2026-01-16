<?php
require('../../../config.php');
require_login();

$context = context_system::instance();
$userid = $USER->id;
$PAGE->requires->js_init_code("M.cfg.sesskey = '" . sesskey() . "';");
$PAGE->requires->js(new moodle_url('/local/learnohub/js/askhintwidget.js'));
$PAGE->set_url(new moodle_url('/local/learnohub/pages/assignment.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('assignments', 'local_learnohub'));
$PAGE->set_heading('Do your best work. All the best!');

require_once($CFG->dirroot . '/local/learnohub/classes/tracker.php');
require_once($CFG->dirroot . '/local/learnohub/classes/form/assignment_editor_form.php');

global $DB;

// Load latest question
$question = $DB->get_records('local_learnohub_questions', [], 'timemodified DESC', '*', 0, 1);
$question = $question ? reset($question) : null;

// Load student’s latest answer
$existing = $DB->get_records('local_learnohub_assignments', ['userid' => $userid], 'timemodified DESC', '*', 0, 1);
$existing = $existing ? reset($existing) : null;

// Deadline for JS
if ($question && !empty($question->deadline)) {
    $PAGE->requires->js_init_code("window.learnohub_deadline = {$question->deadline};");
    $PAGE->requires->js_init_code("window.learnohub_now = " . time() . ";");
}

// Inject tracker only if not submitted
if (!$existing || empty($existing->submitted)) {
    $PAGE->requires->js_init_code("window.learnohub_sesskey = '".sesskey()."';");
    $PAGE->requires->js(new moodle_url('/local/learnohub/js/aitracker.js'));
}

// Prepare form defaults
$defaultdata = new stdClass();
$defaultdata->id = $existing ? $existing->id : 0;
$defaultdata->assignmenttext = [
    'text' => $existing ? $existing->assignmenttext : '',
    'format' => FORMAT_HTML
];
$defaultdata->submitted = $existing && !empty($existing->submitted) ? 1 : 0;

$mform = new \local_learnohub\form\assignment_editor_form(null, []);
$mform->set_data($defaultdata);

// Handle form submission
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/learnohub/pages/assignment.php'));

} elseif ($data = $mform->get_data()) {
    require_sesskey();

    if ($question && !empty($question->deadline) && time() > $question->deadline) {
        throw new moodle_exception('Sorry, the deadline for this assignment has passed.');
    }

    $is_submit = optional_param('submitbutton', '', PARAM_TEXT) === get_string('submitassignment', 'local_learnohub');

    $record = new stdClass();
    $record->userid = $userid;
    $record->assignmenttext = $data->assignmenttext['text'];
    $record->timemodified = time();
    $record->submitted = $is_submit ? 1 : ($existing ? $existing->submitted : 0);

    if ($data->id) {
        $record->id = $data->id;
        $DB->update_record('local_learnohub_assignments', $record);
    } else {
        $record->timecreated = time();
        $record->id = $DB->insert_record('local_learnohub_assignments', $record);
    }

    if ($is_submit) {
        \local_learnohub\tracker::log_event($userid, 'submitted_assignment', 'Student submitted assignment.');
        $msg = get_string('assignmentsubmitted', 'local_learnohub');

        // Trigger Copyleaks async scan
        require_once($CFG->dirroot . '/local/learnohub/classes/plagiarism_copyleaks.php');
        $text = strip_tags($record->assignmenttext);
        $submissionid = (int)$record->id;
        $custom_id = "{$record->id}_{$userid}"; // Unique mapping for webhook

        \local_learnohub\plagiarism_copyleaks::submit_scan($text, $custom_id, $userid, $submissionid);

    } else {
        \local_learnohub\tracker::log_event($userid, 'saved_assignment', 'Student saved draft.');
        $msg = get_string('changessaved');
    }

    redirect(new moodle_url('/local/learnohub/pages/assignment.php'), $msg);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('writeassignment', 'local_learnohub'));

if ($question) {
    echo $OUTPUT->box_start('generalbox');
    echo html_writer::tag('h4', get_string('assignmentquestion', 'local_learnohub'));
    echo format_text($question->questiontext, FORMAT_HTML);
    if (!empty($question->deadline)) {
        echo html_writer::tag('div', '🕒 Deadline: ' . userdate($question->deadline), [
            'style' => 'margin-top:10px;font-weight:bold;color:#d9534f;'
        ]);
    }
    echo $OUTPUT->box_end();
}

if ($existing && !empty($existing->submitted)) {
    echo $OUTPUT->notification(get_string('submittednotice', 'local_learnohub'), 'notifysuccess');
} else {
    $mform->display();
}

echo $OUTPUT->footer();
