<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$user = $_SESSION['user'];
header('Cache-Control: private, no-store');

switch ($user['role']) {
    case 'candidate':
        $statement = getPDO()->prepare(
            'SELECT cv_pdf_path FROM candidate_profiles WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $user['id']]);
        break;

    case 'company':
        $applicationId = filter_input(INPUT_GET, 'application', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (!$applicationId) {
            http_response_code(404);
            exit;
        }

        $statement = getPDO()->prepare(
            'SELECT a.cv_pdf_path
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             JOIN companies c ON c.id = j.company_id
             WHERE a.id = :application_id AND c.owner_user_id = :user_id'
        );
        $statement->execute(['application_id' => $applicationId, 'user_id' => $user['id']]);
        break;

    default:
        http_response_code(403);
        exit;
}

$storedPath = $statement->fetchColumn();
if (!is_string($storedPath) || !preg_match('~\Auploads/cvs/[a-zA-Z0-9_-]+\.pdf\z~', $storedPath)) {
    http_response_code(404);
    exit;
}

$directory = realpath(__DIR__ . '/uploads/cvs');
$file = realpath(__DIR__ . '/' . $storedPath);
if ($directory === false || $file === false || dirname($file) !== $directory || !is_file($file)) {
    http_response_code(404);
    exit;
}

$stream = @fopen($file, 'rb');
if ($stream === false) {
    http_response_code(404);
    exit;
}

session_write_close();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="cv.pdf"');
header('X-Content-Type-Options: nosniff');
fpassthru($stream);
fclose($stream);
