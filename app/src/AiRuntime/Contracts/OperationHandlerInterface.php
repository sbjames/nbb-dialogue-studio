<?php
declare(strict_types=1);

namespace App\AiRuntime\Contracts;

interface OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array;
}
