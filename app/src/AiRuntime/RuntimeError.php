<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class RuntimeError extends \RuntimeException
{
    public function __construct(
        private string $errorCode,
        string $message,
        private bool $recoverable = false,
        private int $statusCode = 400
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function recoverable(): bool
    {
        return $this->recoverable;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
