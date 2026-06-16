<?php
declare(strict_types=1);

namespace App\AiRuntime\Operations;

use App\AiRuntime\Contracts\OperationHandlerInterface;
use App\AiRuntime\RuntimeError;

final class DialogueSaveOperation implements OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array
    {
        $sceneId = (int)$payload['scene_id'];
        if (!\Repository::findScene($sceneId)) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }

        $lines = \Repository::parseDialogueText((string)$payload['dialogue_text']);
        if (!$lines) {
            throw new RuntimeError('NO_DIALOGUE_LINES', 'dialogue_text did not contain any saveable dialogue lines.', true, 422);
        }
        $this->assertLockedSceneLinesPreserved($sceneId, $lines);

        $versionId = \Repository::saveDialogueVersion(
            $sceneId,
            null,
            (string)$payload['title'],
            $lines,
            'gpt-v2',
            isset($payload['notes']) ? (string)$payload['notes'] : null,
            true,
            'Saved through Custom GPT v2 request ' . (string)($context['request_id'] ?? '')
        );

        return [
            'saved' => true,
            'record_id' => $versionId,
            'dialogue_version_id' => $versionId,
            'line_count' => count($lines),
        ];
    }

    private function assertLockedSceneLinesPreserved(int $sceneId, array $proposedLines): void
    {
        $current = \Repository::latestDialogueLines($sceneId, 300);
        $locked = array_values(array_filter(
            is_array($current['lines'] ?? null) ? $current['lines'] : [],
            fn(array $line) => !empty($line['is_locked'])
        ));
        if (!$locked) {
            return;
        }
        $proposedByOrder = $this->indexProposedLinesByOrder($proposedLines);
        foreach ($locked as $line) {
            $order = (int)$line['line_order'];
            $proposed = $proposedByOrder[$order] ?? null;
            if (!$proposed || !$this->sameSpeakerAndBody($line, $proposed)) {
                throw new RuntimeError(
                    'LOCKED_LINE_CHANGED',
                    'Locked scene line ' . $order . ' must be preserved exactly. Ask the user to unlock or explicitly change that locked line before saving.',
                    true,
                    409
                );
            }
        }
    }

    private function indexProposedLinesByOrder(array $lines): array
    {
        $indexed = [];
        $fallbackOrder = 1;
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $order = (int)($line['order'] ?? $fallbackOrder);
            $indexed[$order] = $line;
            $fallbackOrder++;
        }
        return $indexed;
    }

    private function sameSpeakerAndBody(array $currentLine, array $proposedLine): bool
    {
        $currentSpeaker = strtolower(trim((string)$currentLine['speaker']));
        $proposedSpeaker = strtolower(trim((string)($proposedLine['speaker'] ?? '')));
        $currentBody = trim((string)$currentLine['body']);
        $proposedBody = trim((string)($proposedLine['line'] ?? $proposedLine['body'] ?? ''));
        return $currentSpeaker === $proposedSpeaker && $currentBody === $proposedBody;
    }
}
