<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/error-logging.php';

ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function jsonResponse(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.',
    ]);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 1. CSRF check
$csrfSubmitted = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession   = (string) ($_SESSION['bca_csrf_token'] ?? '');
if ($csrfSubmitted === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfSubmitted)) {
    jsonResponse(403, [
        'success' => false,
        'message' => 'Security verification failed. Please refresh the page and try again.',
    ]);
}

// 2. Honeypot & timing spam protection
$honeypot = trim((string) ($_POST['website'] ?? ''));
if ($honeypot !== '') {
    jsonResponse(400, [
        'success' => false,
        'message' => 'Invalid submission detected.',
    ]);
}

$formTs = (int) ($_POST['form_ts'] ?? 0);
$now    = time();
if ($formTs <= 0 || ($now - $formTs) < 2 || ($now - $formTs) > 86400) {
    jsonResponse(400, [
        'success' => false,
        'message' => 'Please wait a moment and submit the enquiry form again.',
    ]);
}

// 3. Lightweight session rate limit (max 5 enquiries per 10 minutes)
$windowStart = $now - 600;
$history = array_values(array_filter(
    is_array($_SESSION['bca_enquiry_times'] ?? null) ? $_SESSION['bca_enquiry_times'] : [],
    static fn($t): bool => is_int($t) && $t >= $windowStart
));
if (count($history) >= 5) {
    jsonResponse(429, [
        'success' => false,
        'message' => 'Too many enquiries submitted recently. Please wait a few minutes or message on WhatsApp.',
    ]);
}

// 4. Read & sanitize inputs
$studentName      = trim(preg_replace('/\s+/', ' ', (string) ($_POST['student_name'] ?? '')));
$whatsappRaw      = trim((string) ($_POST['whatsapp_number'] ?? ''));
$email            = trim((string) ($_POST['email'] ?? ''));
$collegeName      = trim(preg_replace('/\s+/', ' ', (string) ($_POST['college_name'] ?? '')));
$currentSemester  = trim((string) ($_POST['current_semester'] ?? ''));
$interestedCourse = trim((string) ($_POST['interested_course'] ?? ''));
$message          = trim((string) ($_POST['message'] ?? ''));

$errors = [];

if (mb_strlen($studentName) < 2 || mb_strlen($studentName) > 120) {
    $errors['student_name'] = 'Please enter a valid student name (2–120 characters).';
}

$digits = preg_replace('/[^\d]/', '', $whatsappRaw);
$digits = preg_replace('/^0+/', '', $digits);
if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
    $digits = substr($digits, 2);
}
if (!preg_match('/^[6-9]\d{9}$/', $digits)) {
    $errors['whatsapp_number'] = 'Please enter a valid 10-digit Indian WhatsApp mobile number.';
}

if ($email !== '' && (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
    $errors['email'] = 'Please enter a valid email address or leave it blank.';
}

if (mb_strlen($collegeName) < 2 || mb_strlen($collegeName) > 180) {
    $errors['college_name'] = 'Please enter your college or university name.';
}

$allowedSemesters = [
    'Semester 1',
    'Semester 2',
    'Semester 3',
    'Semester 4',
    'Semester 5',
    'Semester 6 (Final)',
    'Not sure / Other',
];
if (!in_array($currentSemester, $allowedSemesters, true)) {
    $errors['current_semester'] = 'Please select a valid BCA semester.';
}

$allowedCourses = [
    'Full Semester BCA Tuition',
    'C Programming for BCA',
    'C++ / OOP for BCA',
    'Java Programming for BCA',
    'Python Programming for BCA',
    'Data Structures for BCA',
    'DBMS / SQL / Web Technologies',
    'BCA Practical & Lab Preparation',
    'Semester Exam / Backlog Preparation',
    'BCA Project Mentoring',
    'Single Subject / Other',
];
if (!in_array($interestedCourse, $allowedCourses, true)) {
    $errors['interested_course'] = 'Please select a valid course or support area.';
}

if (mb_strlen($message) > 1500) {
    $errors['message'] = 'Message must be 1500 characters or fewer.';
}

if ($errors !== []) {
    jsonResponse(422, [
        'success' => false,
        'message' => 'Please fix the highlighted fields.',
        'errors'  => $errors,
    ]);
}

// 5. Persist safely via PDO
require_once __DIR__ . '/../config/database.php';

$pdo = getPdoConnection();
if (!$pdo instanceof PDO) {
    jsonResponse(503, [
        'success' => false,
        'message' => 'Database enquiry service is not configured yet.',
    ]);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO bca_enquiries
            (student_name, whatsapp_number, email, college_name, current_semester, interested_course, message, ip_hash, user_agent)
         VALUES
            (:student_name, :whatsapp_number, :email, :college_name, :current_semester, :interested_course, :message, :ip_hash, :user_agent)'
    );

    $ipRaw     = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $ipHash    = $ipRaw !== '' ? hash('sha256', $ipRaw) : null;
    $userAgent = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $stmt->execute([
        ':student_name'      => $studentName,
        ':whatsapp_number'   => '+91' . $digits,
        ':email'             => $email !== '' ? $email : null,
        ':college_name'      => $collegeName,
        ':current_semester'  => $currentSemester,
        ':interested_course' => $interestedCourse,
        ':message'           => $message !== '' ? $message : null,
        ':ip_hash'           => $ipHash,
        ':user_agent'        => $userAgent !== '' ? $userAgent : null,
    ]);

    // Rotate CSRF token and update rate limit window
    $history[] = $now;
    $_SESSION['bca_enquiry_times'] = $history;
    $_SESSION['bca_csrf_token']    = bin2hex(random_bytes(32));

    jsonResponse(200, [
        'success' => true,
        'message' => 'Thank you! Your enquiry has been received. We will contact you shortly.',
    ]);
} catch (PDOException $e) {
    error_log('Enquiry insert failed: ' . $e->getMessage());
    jsonResponse(500, [
        'success' => false,
        'message' => 'Unable to save your enquiry right now. Please try WhatsApp or phone.',
    ]);
}

