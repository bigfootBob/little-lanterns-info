<?php
require_once __DIR__ . '/inc/mail-guard.php';

send_cors_headers();
handle_preflight();
require_post_method();

if (!rate_limit_ok('waitlist', 5, 600)) {
    reject_rate_limited();
}

$input = read_json_body();
$name  = input_string($input, 'name');
$email = input_string($input, 'email');
$role  = input_string($input, 'role');

if (honeypot_tripped($input)) {
    respond_fake_success();
}

$allowed_roles = ['parent', 'caregiver', 'educator', 'therapist', 'other'];
if ($name === '' || !in_array($role, $allowed_roles, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Name and role are required']);
    exit;
}

if (strlen($name) > MAX_NAME_BYTES) {
    reject_too_long();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

$to         = 'community@littlelanterns.info';
$subject    = 'New Early Access Request';
$safe_name  = strip_header_injection($name);
$safe_role  = strip_header_injection($role);
$body       = "New early access request for Little Lanterns.\n\n"
            . "Name: {$safe_name}\n"
            . "Email: {$email}\n"
            . "Role: {$safe_role}\n";
$safe_email = strip_header_injection($email);
$headers    = "From: noreply@littlelanterns.info\r\nReply-To: {$safe_email}\r\nContent-Type: text/plain; charset=UTF-8";

if (mail($to, $subject, $body, $headers)) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send request']);
}
