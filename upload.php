<?php
require('../../config.php');
require_login();

$context = context_system::instance();
if (!has_capability('moodle/course:update', $context)) {
    print_error('nopermission', 'error');
}

require_once(__DIR__ . '/vendor/autoload.php');
ini_set('max_execution_time', 600);

use Smalot\PdfParser\Parser;

$PAGE->set_url(new moodle_url('/local/learnohub/upload.php'));
$PAGE->set_context($context);
$PAGE->set_title('PDF to Video Converter');
$PAGE->set_heading('Upload PDF to get Video');

echo $OUTPUT->header();

$upload_dir = __DIR__ . '/uploads/';
$temp_dir = __DIR__ . '/temp/';
$output_dir = __DIR__ . '/outputs/';

foreach ([$upload_dir, $temp_dir, $output_dir] as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ➜ Utility function to split text into ~100-word chunks
function split_into_chunks($text, $wordsPerChunk = 100) {
    $words = preg_split('/\s+/', $text);
    $chunks = [];
    for ($i = 0; $i < count($words); $i += $wordsPerChunk) {
        $chunks[] = implode(' ', array_slice($words, $i, $wordsPerChunk));
    }
    return $chunks;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_FILES['pdffile']) && $_FILES['pdffile']['error'] === UPLOAD_ERR_OK) {
        $filename = basename($_FILES['pdffile']['name']);
        $file_tmp = $_FILES['pdffile']['tmp_name'];
        $filetype = mime_content_type($file_tmp);

        if ($filetype !== 'application/pdf') {
            echo "<p style='color:red;'>Only PDF files are allowed.</p>";
            echo html_writer::link(new moodle_url('/local/learnohub/upload.php'), 'Go back');
            echo $OUTPUT->footer();
            exit;
        }

        $target_file = $upload_dir . $filename;
        if (move_uploaded_file($file_tmp, $target_file)) {
            echo "<p style='color:green;'>✅ File uploaded: <strong>$filename</strong></p>";

            // ➜ Extract text
            $parser = new Parser();
            $pdf = $parser->parseFile($target_file);
            $text = $pdf->getText();

            echo "<h3><strong>For Reading/Writing Learners</strong></h3>";
            echo "<pre style='background:#f9f9f9; padding:10px; border:1px solid #ccc;'>" . htmlspecialchars($text) . "</pre>";

            file_put_contents($temp_dir . 'pdf_text.txt', $text);

            // ➜ Generate audio using local Python script
            $pythonPath = "C:\\Users\\hanna\\AppData\\Local\\Programs\\Python\\Python313\\python.exe";
            $audioScript = __DIR__ . "\\audio.py";
            $audioCmd = "\"$pythonPath\" \"$audioScript\" 2>&1";

            exec($audioCmd, $audioOutput, $audioReturn);

            echo "<h4>Audio Generation Debug:</h4><pre>";
            echo "Return Code: $audioReturn\n";
            print_r($audioOutput);
            echo "</pre>";

            $audioFile = $temp_dir . 'output.mp3';
            if ($audioReturn === 0 && file_exists($audioFile)) {
                echo "<h3><strong>For Auditory Learners</strong></h3>";
                echo "<audio controls><source src='temp/output.mp3' type='audio/mpeg'>Your browser does not support audio.</audio>";
            } else {
                echo "<p style='color:red;'>Audio generation failed.</p>";
            }

            // ➜ Split text into multiple prompts
            $chunks = split_into_chunks($text, 60);  

            $apiKey = 'sk-JpstzmyxkKAgMuFrR5eqGchjcpujNUHbNqrGoRGjpxA3ACob';  // 
            $endpoint = 'https://api.stability.ai/v2beta/stable-image/generate/core';

            $slideNumber = 1;
            foreach ($chunks as $chunk) {
                $prompt = "Educational slide illustration: " . $chunk;
                $boundary = uniqid();
                $eol = "\r\n";
                $body  = "--$boundary$eol";
                $body .= "Content-Disposition: form-data; name=\"prompt\"$eol$eol";
                $body .= $prompt . $eol;
                $body .= "--$boundary--$eol";

                $headers = [
                    "Authorization: Bearer $apiKey",
                    "Content-Type: multipart/form-data; boundary=$boundary",
                    "Accept: image/*"
                ];

                $ch = curl_init($endpoint);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                $response = curl_exec($ch);
                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpcode == 200 && !empty($response)) {
                    $imagePath = $output_dir . "slide_$slideNumber.png";
                    file_put_contents($imagePath, $response);
                    echo "<p>✅ Slide $slideNumber generated.</p>";
                    $slideNumber++;
                } else {
                    echo "<p style='color:red;'>Failed to generate slide $slideNumber. HTTP Code: $httpcode</p>";
                }
            }

            // ➜ Combine slides into video with audio using FFmpeg
            $videoFile = $output_dir . 'final_video.mp4';

            // Images named slide_1.png, slide_2.png, ...
            $ffmpegCmd = "ffmpeg -y -framerate 0.2 -i \"{$output_dir}slide_%d.png\" -i \"$audioFile\" -c:v libx264 -c:a aac -shortest -vf scale=1280:720 \"$videoFile\" 2>&1";
            exec($ffmpegCmd, $ffmpegOutput, $ffmpegReturn);

            echo "<h4>Video Generation Debug:</h4><pre>";
            echo "Return Code: $ffmpegReturn\n";
            print_r($ffmpegOutput);
            echo "</pre>";

            if ($ffmpegReturn === 0 && file_exists($videoFile)) {
                echo "<h3><strong>For Visual+Auditory Learners</strong></h3>";
                echo "<video controls style='max-width:100%; height:auto;'><source src='outputs/final_video.mp4' type='video/mp4'>Your browser does not support video.</video>";
                $videoUrl = new moodle_url("/local/learnohub/outputs/final_video.mp4");
                echo "<p><strong>Share this link with students:</strong><br>";
                echo html_writer::link($videoUrl, $videoUrl) . "</p>";
            } else {
                echo "<p style='color:red;'>Video generation failed.</p>";
            }

            echo "<br><a href='upload.php'>Upload another file</a>";

        } else {
            echo "<p style='color:red;'>File could not be saved.</p>";
            echo html_writer::link(new moodle_url('/local/learnohub/upload.php'), 'Go back');
        }

    } else {
        echo "<p style='color:red;'>No file uploaded or upload error.</p>";
        echo html_writer::link(new moodle_url('/local/learnohub/upload.php'), 'Try again');
    }

} else {
    echo "<h2>PDF2Vid Converter</h2>";

    if (has_capability('moodle/course:update', $context)) {
        echo "<form method='POST' enctype='multipart/form-data'>";
        echo "<label>Select PDF file:</label><br>";
        echo "<input type='file' name='pdffile' accept='application/pdf' required><br><br>";
        echo "<label>Submit PDF file:</label><br>";
        echo "<button type='submit'>Upload</button>";
        echo "</form>";
    } else {
        echo "<p>You do not have permission to upload PDFs. Please contact your teacher.</p>";
    }
}

echo $OUTPUT->footer();
