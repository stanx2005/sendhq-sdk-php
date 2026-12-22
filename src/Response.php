<?php
declare(strict_types=1);

namespace SendHQ;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly mixed $data,
    ) {}
}
