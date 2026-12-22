<?php
declare(strict_types=1);

namespace SendHQ;

final class Client
{
    use Operations;

    private const MAX_RESPONSE_BYTES = 4 * 1024 * 1024;
    private readonly string $baseUrl;
    private readonly ?string $apiKey;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, private readonly int $timeout = 15)
    {
        $origin = rtrim($baseUrl ?? (getenv('SENDHQ_BASE_URL') ?: 'https://app.sendhq.app'), '/');
        $parts = parse_url($origin);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])
            || preg_match('/[\x00-\x20\x7f\\\\]/', $origin)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['path'])
            || isset($parts['query']) || isset($parts['fragment'])
            || ($parts['scheme'] !== 'https' && !($parts['scheme'] === 'http'
                && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)))) {
            throw new \InvalidArgumentException('baseUrl must be an HTTPS origin or a local HTTP origin');
        }
        if ($this->timeout <= 0 || $this->timeout > 120) {
            throw new \InvalidArgumentException('timeout must be in (0, 120] seconds');
        }
        $key = $apiKey ?? (getenv('SENDHQ_API_KEY') ?: null);
        if ($key !== null && preg_match('/[^\x21-\x7e]/', $key)) {
            throw new \InvalidArgumentException('Invalid API key');
        }
        $this->baseUrl = $origin;
        $this->apiKey = $key;
    }

    private function request(
        string $method,
        string $path,
        bool $authenticated,
        array $pathParams,
        ?array $body = null,
        array $query = [],
        array $queryNames = [],
        ?string $idempotencyKey = null,
    ): Response {
        foreach ($pathParams as $name => $value) {
            if ($value === '' || $value === '.' || $value === '..' || strpbrk($value, "/\\") !== false) {
                throw new \InvalidArgumentException('Invalid path parameter: ' . $name);
            }
            $path = str_replace('{' . $name . '}', rawurlencode($value), $path);
        }
        $encodedQuery = [];
        foreach ($query as $name => $value) {
            if (!in_array($name, $queryNames, true) || (!is_scalar($value) && $value !== null)) {
                throw new \InvalidArgumentException('Invalid query parameter: ' . $name);
            }
            if ($value !== null) {
                $encodedQuery[$name] = is_bool($value) ? ($value ? 'true' : 'false') : $value;
            }
        }
        $url = $this->baseUrl . $path;
        if ($encodedQuery !== []) {
            $url .= '?' . http_build_query($encodedQuery, '', '&', PHP_QUERY_RFC3986);
        }
        $headers = ['Accept: application/json'];
        if ($authenticated) {
            if ($this->apiKey === null || $this->apiKey === '') {
                throw new \InvalidArgumentException('An API key is required for this operation');
            }
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }
        if ($idempotencyKey !== null) {
            if ($idempotencyKey === '' || strlen($idempotencyKey) > 255
                || str_contains($idempotencyKey, ',') || preg_match('/[^\x21-\x7e]/', $idempotencyKey)) {
                throw new \InvalidArgumentException('Invalid Idempotency-Key');
            }
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }
        $payload = null;
        if ($body !== null) {
            $payload = json_encode((object) $body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
        }
        return $this->execute($method, $url, $headers, $payload);
    }

    private function execute(string $method, string $url, array $headers, ?string $payload): Response
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new TransportException('Unable to initialize the SendHQ request');
        }
        $received = '';
        $responseHeaders = [];
        $tooLarge = false;
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $responseHeaders = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower($name)] = trim($value);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$received, &$tooLarge): int {
                if (strlen($received) + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                    $tooLarge = true;
                    return 0;
                }
                $received .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($payload !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $payload);
        }
        try {
            if (curl_exec($handle) === false) {
                throw new TransportException($tooLarge ? 'SendHQ response exceeds the size limit' : 'SendHQ request failed');
            }
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        } finally {
            curl_close($handle);
        }
        $data = $received === '' ? null : json_decode($received, true);
        if ($received !== '' && json_last_error() !== JSON_ERROR_NONE) {
            if ($status >= 200 && $status < 300) {
                throw new TransportException('SendHQ returned an invalid JSON response');
            }
            $data = null;
        }
        $response = new Response($status, $responseHeaders, $data);
        if ($status < 200 || $status >= 300) {
            throw new SendHQException($response);
        }
        return $response;
    }
}
