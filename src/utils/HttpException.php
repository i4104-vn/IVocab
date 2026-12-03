<?php
declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

final class HttpException extends RuntimeException
{
    /**
     * Create an HTTP exception carrying a status code and message.
     *
     * @param int $statusCode HTTP status code for the error.
     * @param string $message Human-readable error message.
     */
    public function __construct(private int $statusCode, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Get the HTTP status code associated with this error.
     *
     * @return int HTTP status code.
     */
    public function status(): int
    {
        return $this->statusCode;
    }
}
