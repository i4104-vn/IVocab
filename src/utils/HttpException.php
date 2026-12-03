<?php
declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(private int $statusCode, string $message)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->statusCode;
    }
}
