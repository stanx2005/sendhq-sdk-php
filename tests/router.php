<?php
declare(strict_types=1);

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

if ($method === 'GET' && $path === '/api/health' && $authorization === null) {
    echo '{"ok":true}';
    return;
}

if ($authorization !== 'Bearer fixture-key') {
    http_response_code(401);
    echo '{"error":{"type":"unauthorized"}}';
    return;
}

if ($method === 'POST' && $path === '/api/emails') {
    $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $expected = ['from' => 'sender@example.com', 'to' => 'reader@example.net', 'subject' => 'Example', 'text' => 'Hello'];
    if (($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '') === 'receipt-1' && $body === $expected) {
        http_response_code(202);
        echo '{"id":"accepted","object":"email"}';
        return;
    }
}

if ($method === 'GET' && $path === '/api/emails/example-id') {
    http_response_code(429);
    header('Retry-After: 10');
    echo '{"error":{"type":"rate_limited"}}';
    return;
}

http_response_code(400);
echo '{"error":{"type":"unexpected_fixture_request"}}';
