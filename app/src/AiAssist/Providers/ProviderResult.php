<?php
declare(strict_types=1);

namespace App\AiAssist\Providers;

final class ProviderResult
{
    /** @param array<int,string> $candidates @param array<string,mixed> $metadata */
    public function __construct(
        public bool $success,
        public array $candidates = [],
        public array $metadata = [],
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public ?int $durationMs = null,
    ) {}
}
