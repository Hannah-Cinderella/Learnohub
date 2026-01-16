<?php
defined('MOODLE_INTERNAL') || die();

function local_learnohub_extend_settings_navigation($settingsnav, $context) {
    global $PAGE;

    if (!has_capability('moodle/site:config', context_system::instance())) {
        return;
    }

    $adminnode = $settingsnav->find('root', navigation_node::TYPE_SITE_ADMIN);
    if (!$adminnode) {
        return;
    }

    $learnohubnode = $adminnode->add(
        get_string('pluginname', 'local_learnohub'),
        new moodle_url('/local/learnohub/index.php'),
        navigation_node::TYPE_SETTING,
        null,
        'local_learnohub',
        new pix_icon('i/report', '')
    );

    $learnohubnode->add(
        get_string('teacher_dashboard', 'local_learnohub'),
        new moodle_url('/local/learnohub/pages/teacher_dashboard.php'),
        navigation_node::TYPE_SETTING,
        null,
        'local_learnohub_teacher_dashboard',
        new pix_icon('i/report', '')
    );
}
