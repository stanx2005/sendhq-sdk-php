# SendHQ.app PHP SDK

The SendHQ.app REST API client for PHP 8.1 and newer with the cURL extension. It reads `SENDHQ_API_KEY` by default. This source is prepared for release tag `v0.2.0`.

For the quickstart, run `composer install` from the root of this checkout. To use this source from an existing application, configure the checkout as a [Composer path repository](https://getcomposer.org/doc/05-repositories.md#path). Set `SENDHQ_API_KEY` to a server-side key with the `send` scope. Save the example in this checkout using a sender on your verified domain and a recipient you control.

```php
<?php
require __DIR__ . '/vendor/autoload.php';

$client = new SendHQ\Client();
try {
    $result = $client->sendEmail([
        'from' => 'sender@verified.example',
        'to' => 'recipient@example.net',
        'subject' => 'Your receipt',
        'text' => 'Thanks for your order.',
    ], idempotencyKey: 'receipt-order-123');
    print_r($result->data);
} catch (SendHQ\SendHQException $error) {
    echo $error->response->status, PHP_EOL;
}
```

Methods come from the public OpenAPI document. Authenticated methods require a key with the scope specified in the API reference. Reuse the same idempotency key for retries of the same send. The client makes one HTTP attempt per call. `TransportException` identifies a failed request or invalid successful response. Response headers use lowercase keys.

The generated REST methods track the [public OpenAPI contract](https://app.sendhq.app/openapi.json).

## Pricing

[Pricing](https://sendhq.app/pricing/) · Trial $0 for 7 days, 2,000 emails/day, no card. Pro $7/month for 25,000 emails. Scale $20/month for 100,000. Metered overage $0.50 per started 1,000. Volume by quote.

## SendHQ repositories

[Website](https://sendhq.app/) · [API docs](https://sendhq.app/docs/) · [SendHQ product](https://github.com/stanx2005/sendhq) · [MCP connection examples](https://github.com/stanx2005/sendhq-mcp) · [Node.js SDK](https://github.com/stanx2005/sendhq-sdk-node) · [CLI](https://github.com/stanx2005/sendhq-cli) · [Python SDK](https://github.com/stanx2005/sendhq-sdk-python)

## License

[MIT](LICENSE).
