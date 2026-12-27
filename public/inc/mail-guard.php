<?php
// Shared request guards for the site's mail-sending endpoints
// (subscribe.php, contact.php, waitlist.php).

// Never show PHP errors (which include file paths) to visitors.
ini_set('display_errors', '0');

const MAX_BODY_BYTES    = 65536;
const MAX_NAME_BYTES    = 200;
const MAX_MESSAGE_BYTES = 10000;

// The only sites whose pages may use these forms. Browsers always send the
// Origin header with a POST, so other websites are refused. Scripts can fake
// or omit it, so this is paired with rate limiting below. Update this list if
// the production domain changes.
const ALLOWED_ORIGINS = [
    'https://littlelanterns.info',
    'https://www.littlelanterns.info',
];

function send_cors_headers(): void
{
    header('Content-Type: application/json');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, ALLOWED_ORIGINS, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    } elseif ($origin !== '') {
        http_response_code(403);
        echo json_encode(['error' => 'Not allowed']);
        exit;
    }
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

function handle_preflight(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

function require_post_method(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        exit;
    }
}

// Simple sliding-window rate limit per client IP, backed by a file in
// the system temp dir. Fails open (allows the request) if the temp
// dir isn't writable, so storage problems never block legitimate mail.
function rate_limit_ok(string $bucket, int $maxRequests, int $windowSeconds): bool
{
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $dir = sys_get_temp_dir() . '/little-lanterns-ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = $dir . '/' . $bucket . '_' . md5($ip) . '.json';

    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return true;
    }

    flock($fh, LOCK_EX);
    $raw  = stream_get_contents($fh);
    $data = $raw !== '' ? json_decode((string) $raw, true) : null;
    $now  = time();

    if (!is_array($data) || ($now - ($data['start'] ?? 0)) > $windowSeconds) {
        $data = ['start' => $now, 'count' => 0];
    }
    $data['count']++;
    $ok = $data['count'] <= $maxRequests;

    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return $ok;
}

function reject_rate_limited(): void
{
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests. Please try again later.']);
    exit;
}

// Strips characters that could be used for SMTP header injection if
// slipped into a header value (Reply-To, From, etc). Email addresses
// are also validated separately with FILTER_VALIDATE_EMAIL, which
// already rejects control characters — this is defense in depth.
function strip_header_injection(string $value): string
{
    return trim(preg_replace('/[\r\n\x00-\x1F]+/', '', $value));
}

function read_json_body(): array
{
    // Read one byte past the limit so oversized bodies can be detected
    // without loading them in full.
    $raw = (string) file_get_contents('php://input', false, null, 0, MAX_BODY_BYTES + 1);
    if (strlen($raw) > MAX_BODY_BYTES) {
        reject_too_long();
    }
    $input = json_decode($raw, true);
    return is_array($input) ? $input : [];
}

// Returns a trimmed string field, or '' if it is missing or not a string.
function input_string(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function reject_too_long(): void
{
    http_response_code(413);
    echo json_encode(['error' => 'Your message is too long. Please shorten it and try again.']);
    exit;
}

// Honeypot field: bots that fill in this hidden field get a fake
// success response so they don't learn they were caught.
function honeypot_tripped(array $input): bool
{
    $value = $input['website'] ?? '';
    return !is_string($value) || trim($value) !== '';
}

function respond_fake_success(): void
{
    echo json_encode(['success' => true]);
    exit;
}
