<?php
declare(strict_types=1);

namespace App\AiRuntime\Operations;

use App\AiRuntime\Contracts\OperationHandlerInterface;
use App\AiRuntime\ContextRepository;

final class CharacterVoiceLookupOperation implements OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array
    {
        $sceneId = isset($payload['scene_id']) ? (int)$payload['scene_id'] : 0;
        $characters = isset($payload['characters']) && is_array($payload['characters'])
            ? array_values(array_filter(array_map('strval', $payload['characters'])))
            : [];
        if ($sceneId > 0) {
            return [
                'characters' => (new ContextRepository())->sceneCharacters($sceneId, $characters),
                'scope' => ['scene_id' => $sceneId],
            ];
        }

        $matched = [];
        foreach (\Repository::getAllCharacters() as $character) {
            if ($characters && !in_array((string)$character['name'], $characters, true)) {
                continue;
            }
            $matched[] = [
                'id' => (int)$character['id'],
                'slug' => $character['slug'],
                'name' => $character['name'],
                'core_identity' => \compact_text($character['core_identity'], 450),
                'current_want' => \compact_text($character['current_want'], 350),
                'current_state' => \compact_text($character['current_state'], 350),
                'voice' => \compact_text($character['voice_notes'], 450),
                'do_not_write' => \compact_text($character['do_not_write'], 350),
                'status' => $character['status'],
            ];
        }
        return [
            'characters' => $matched,
            'scope' => ['characters' => $characters],
        ];
    }
}
