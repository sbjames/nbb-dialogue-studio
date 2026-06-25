<?php
declare(strict_types=1);

namespace App\AiAssist\Providers;

interface ProviderInterface
{
    /** @param array<string,mixed> $profile @param array<string,mixed> $request */
    public function generate(array $profile, array $request): ProviderResult;

    /** @param array<string,mixed> $profile */
    public function test(array $profile): ProviderResult;
}
