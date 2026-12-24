<?php
require_once __DIR__ . '/inc/mail-guard.php';

send_cors_headers();
handle_preflight();
require_post_method();

if (!rate_limit_ok('subscribe', 5, 600)) {
    reject_rate_limited();
}

$input = read_json_body();
$email = input_string($input, 'email');

if (honeypot_tripped($input)) {
    respond_fake_success();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

$to         = 'community@littlelanterns.info';
$subject    = 'New Newsletter Subscriber';
$body       = "A new subscriber has signed up for the Little Lanterns newsletter.\n\nEmail: {$email}\n";
$safe_email = strip_header_injection($email);
$headers    = "From: noreply@littlelanterns.info\r\nReply-To: {$safe_email}\r\nContent-Type: text/plain; charset=UTF-8";

if (mail($to, $subject, $body, $headers)) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send email']);
}
