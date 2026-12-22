<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use SendHQ\Client;
use SendHQ\SendHQException;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$client = new Client('fixture-key', $argv[1], timeout: 5);
$health = $client->getHealth();
check($health->status === 200 && $health->data === ['ok' => true], 'Public health failed');

$receipt = $client->sendEmail(
    ['from' => 'sender@example.com', 'to' => 'reader@example.net', 'subject' => 'Example', 'text' => 'Hello'],
    'receipt-1',
);
check($receipt->status === 202 && $receipt->data === ['id' => 'accepted', 'object' => 'email'], 'Send receipt failed');

try {
    $client->getEmail('example-id');
    throw new RuntimeException('Expected an SDK error for HTTP 429');
} catch (SendHQException $error) {
    check($error->response->status === 429, 'HTTP error status was lost');
    check($error->response->headers['retry-after'] === '10', 'Retry-After header was lost');
    check($error->response->data === ['error' => ['type' => 'rate_limited']], 'HTTP error payload was lost');
}

echo "PHP SDK tests passed\n";
