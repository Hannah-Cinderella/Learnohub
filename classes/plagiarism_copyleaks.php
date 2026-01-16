<?php
namespace local_learnohub;

defined('MOODLE_INTERNAL') || die();

class plagiarism_copyleaks {

    /**
     * Get authentication token from Copyleaks API
     */
    private static function get_auth_token() {
        // ✅ Correctly fetch from plugin settings
        $email = get_config('local_learnohub', 'copyleaks_email');
        $key   = get_config('local_learnohub', 'copyleaks_key');

        // ✅ Fallback for testing if not set in Moodle UI
        if (empty($email)) {
            $email = 'hannahcinderellal@gmail.com';
        }
        if (empty($key)) {
            $key = '7abe50a6-f4d8-48ea-ac8b-8e5c03f3ee01';
        }

        $ch = curl_init('https://id.copyleaks.com/v3/account/login/api');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'email' => $email,
                'key'   => $key
            ])
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            if (debugging('', DEBUG_DEVELOPER)) {
                debugging('cURL Error (auth): ' . curl_error($ch), DEBUG_DEVELOPER);
            }
            curl_close($ch);
            return null;
        }
        curl_close($ch);

        $json = json_decode($response, true);
        if (isset($json['access_token'])) {
            return $json['access_token'];
        }

        if (debugging('', DEBUG_DEVELOPER)) {
            debugging('Copyleaks auth failed: ' . $response, DEBUG_DEVELOPER);
        }
        return null;
    }

    /**
     * Submit a text scan to Copyleaks
     *
     * @param string $text - The raw text to scan
     * @param string $custom_id - Unique scan ID
     * @param int $userid - Moodle user ID
     * @param int $submissionid - Moodle submission ID
     * @return array
     */
    public static function submit_scan($text, $custom_id, $userid, $submissionid) {
        $token = self::get_auth_token();
        if (!$token) {
            return ['status' => 'error', 'message' => 'Authentication failed'];
        }

        $webhook_url = (new \moodle_url('/local/learnohub/webhook_plagiarism.php'))->out(false);

        $payload = [
            'base64' => base64_encode($text),
            'properties' => [
                'webhooks' => [
                    'status' => $webhook_url
                ],
                'sandbox' => true // Change to false in production
            ]
        ];

        $scan_endpoint = "https://api.copyleaks.com/v3/scans/submit/text/{$custom_id}";

        $ch = curl_init($scan_endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$token}",
                'Content-Type: application/json'
            ],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload)
        ]);
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            if (debugging('', DEBUG_DEVELOPER)) {
                debugging('cURL Error (scan): ' . curl_error($ch), DEBUG_DEVELOPER);
            }
            curl_close($ch);
            return ['status' => 'error', 'message' => 'cURL request failed'];
        }
        curl_close($ch);

        if (debugging('', DEBUG_DEVELOPER)) {
            debugging('Copyleaks scan response (HTTP ' . $httpcode . '): ' . $response, DEBUG_DEVELOPER);
        }

        $json = json_decode($response, true);
        if ($httpcode >= 200 && $httpcode < 300) {
            return ['status' => 'success', 'scan_id' => $custom_id, 'response' => $json];
        }

        return ['status' => 'error', 'message' => $json['error'] ?? 'Unknown error'];
    }
}
