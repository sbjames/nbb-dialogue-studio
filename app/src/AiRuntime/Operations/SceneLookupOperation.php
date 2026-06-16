<?php
declare(strict_types=1);

namespace App\AiRuntime\Operations;

use App\AiRuntime\Contracts\OperationHandlerInterface;
use App\AiRuntime\ContextRepository;
use App\AiRuntime\RuntimeError;

final class SceneLookupOperation implements OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array
    {
        $scene = (new ContextRepository())->sceneBrief((int)$payload['scene_id']);
        if (!$scene) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }
        return [
            'scene' => $scene,
        ];
    }
}
