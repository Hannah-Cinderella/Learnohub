<?php
require('../../../config.php');
require_login();

$context = context_system::instance();

$PAGE->set_url(new moodle_url('/local/learnohub/pages/dashboard.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_learnohub'));
$PAGE->set_heading(get_string('pluginname', 'local_learnohub'));

echo $OUTPUT->header();

echo html_writer::tag('p', 'Welcome to LearnoHub – your smart assistant for writing and reviewing assignments on Moodle. Designed to help students stay focused and help teachers grade smarter.');

echo html_writer::start_div('learnohub-buttons',['style' => 'margin-top: 20px;']);
echo html_writer::tag('h3', get_string('availabletools', 'local_learnohub'));

echo html_writer::tag('a','AITracker & Assistant',
[
        'href' => new moodle_url('/local/learnohub/pages/assignment.php'),
        'class' => 'btn btn-primary',
        'style' => 'margin-right: 10px;'
    ]
);
    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

if (has_capability('moodle/site:config', $context)) {

    echo html_writer::link(
        new moodle_url('/local/learnohub/pages/teacher_dashboard.php'),
        get_string('teacher_dashboard', 'local_learnohub')
    );
    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');
    
    echo html_writer::link(
         new moodle_url('/local/learnohub/pages/set_question.php'),
         get_string('set_question','local_learnohub')
    );
}

echo html_writer::end_div();

echo $OUTPUT->footer();
