<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thrown to stop the request with an HTTP error page (404, 403, ...).
 * Caught in public/index.php, which renders app/Views/errors/error.php.
 */
class HttpException extends \RuntimeException
{
    public int $statusCode;

    public function __construct(int $statusCode, string $message)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
    }
}
