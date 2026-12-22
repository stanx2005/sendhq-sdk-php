<?php
declare(strict_types=1);

namespace SendHQ;

final class SendHQException extends \RuntimeException
{
    public function __construct(public readonly Response $response)
    {
        parent::__construct('SendHQ returned HTTP ' . $response->status, $response->status);
    }
}
