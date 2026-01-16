<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_learnohub', 'Learnohub Settings');

    // Copyleaks API Email field
    $settings->add(new admin_setting_configtext(
        'local_learnohub/copyleaks_email',
        'Copyleaks API Email',
        'Enter your Copyleaks API account email address.',
        '',
        PARAM_TEXT
    ));

    // Copyleaks API Key field
    $settings->add(new admin_setting_configtext(
        'local_learnohub/copyleaks_key',
        'Copyleaks API Key',
        'Enter your Copyleaks API key from the Copyleaks dashboard.',
        '',
        PARAM_TEXT
    ));

    $ADMIN->add('localplugins', $settings);
}
