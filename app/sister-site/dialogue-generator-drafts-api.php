<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';
require_once __DIR__ . '/includes/scene-actions.php';
require_once __DIR__ . '/../src/DialogueDraftService.php';

sister_site_require_admin();
dgen_ensure_schema();
header('Content-Type: application/json; charset=utf-8');

function dgen_draft_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function dgen_save_scene_meta(array $payload): array
{
    $sceneId = (int)($payload['scene_id'] ?? 0);
    $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
    $characterRows = is_array($payload['characters'] ?? null) ? $payload['characters'] : null;
    $existing = $sceneId > 0 ? Repository::findScene($sceneId) : null;
    if (!$existing) {
        throw new RuntimeException('Scene not found.');
    }

    $merged = [
        'title' => (string)($data['title'] ?? $existing['title'] ?? ''),
        'slug' => (string)($data['slug'] ?? $existing['slug'] ?? ''),
        'act_number' => $data['act_number'] ?? $existing['act_number'] ?? '',
        'scene_number' => $data['scene_number'] ?? $existing['scene_number'] ?? '',
        'location' => (string)($data['location'] ?? $existing['location'] ?? ''),
        'summary' => (string)($data['summary'] ?? $existing['summary'] ?? ''),
        'pressure' => (string)($data['pressure'] ?? $existing['pressure'] ?? ''),
        'emotional_core' => (string)($data['emotional_core'] ?? $existing['emotional_core'] ?? ''),
        'public_witnesses' => (string)($data['public_witnesses'] ?? $existing['public_witnesses'] ?? ''),
        'evidence_object' => (string)($data['evidence_object'] ?? $existing['evidence_object'] ?? ''),
        'deadline' => (string)($data['deadline'] ?? $existing['deadline'] ?? ''),
        'exit_state' => (string)($data['exit_state'] ?? $existing['exit_state'] ?? ''),
        'song_trigger' => (string)($data['song_trigger'] ?? $existing['song_trigger'] ?? ''),
        'status' => (string)($data['status'] ?? $existing['status'] ?? 'active'),
    ];

    Repository::ensureRevisionTables();
    Repository::ensureSceneOrderColumn();

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $savedId = sister_scene_save($sceneId, $merged);
        if ($characterRows !== null) {
            sister_scene_save_characters($savedId, $characterRows);
        }
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $scene = Repository::findScene($savedId);
    if (!$scene) {
        throw new RuntimeException('Scene save failed.');
    }
    return ['scene' => $scene, 'characters' => Repository::sceneCharacters($savedId)];
}

try {
    $payload = json_decode((string)file_get_contents('php://input'), true);
    $payload = is_array($payload) ? $payload : $_POST;
    $csrf = (string)($payload['csrf_token'] ?? '');
    if ($csrf === '' || !hash_equals(csrf_token(), $csrf)) {
        throw new RuntimeException('Invalid CSRF token.');
    }
    $service = new DialogueDraftService();
    $action = (string)($payload['action'] ?? 'list');
    $draftId = (int)($payload['draft_id'] ?? 0);

    $data = match ($action) {
        'list' => $service->listForScene((int)($payload['scene_id'] ?? 0)),
        'create' => $service->create(
            (int)($payload['scene_id'] ?? 0),
            (string)($payload['source_kind'] ?? 'none'),
            (int)($payload['source_id'] ?? 0),
            (string)($payload['title'] ?? ''),
            is_array($payload['meta'] ?? null) ? $payload['meta'] : []
        ),
        'load' => $service->load($draftId),
        'save_meta' => $service->saveMeta($draftId, is_array($payload['data'] ?? null) ? $payload['data'] : []),
        'save_beats' => $service->saveBeats(
            $draftId,
            is_array($payload['beats'] ?? null) ? $payload['beats'] : [],
            !array_key_exists('archive_missing', $payload) || !empty($payload['archive_missing']),
            !empty($payload['confirm_locked'])
        ),
        'save_lines' => $service->saveLines(
            $draftId,
            is_array($payload['lines'] ?? null) ? $payload['lines'] : [],
            !empty($payload['require_complete']),
            (int)($payload['generation_id'] ?? 0) ?: null,
            (string)($payload['source_type'] ?? 'generated')
        ),
        'save_stack_lines' => $service->saveStackLines(is_array($payload['groups'] ?? null) ? $payload['groups'] : []),
        'save_scene_meta' => dgen_save_scene_meta($payload),
        'select_line_version' => $service->selectLineVersion($draftId, (int)($payload['line_id'] ?? 0), (int)($payload['version_id'] ?? 0)),
        'save_row_field_version' => $service->saveRowFieldVersion(
            $draftId,
            (string)($payload['beat_key'] ?? ''),
            (string)($payload['field_key'] ?? ''),
            (string)($payload['value'] ?? ''),
            (string)($payload['source_type'] ?? 'manual'),
            !empty($payload['make_current']),
            (string)($payload['speaker_slot'] ?? '')
        ),
        'set_row_lock' => $service->setRowLock(
            $draftId,
            (string)($payload['beat_key'] ?? ''),
            !empty($payload['locked'])
        ),
        'set_row_field_lock' => $service->setRowFieldLock(
            $draftId,
            (string)($payload['beat_key'] ?? ''),
            (string)($payload['field_key'] ?? ''),
            !empty($payload['locked'])
        ),
        'select_row_field_version' => $service->selectRowFieldVersion(
            $draftId,
            (string)($payload['beat_key'] ?? ''),
            (string)($payload['field_key'] ?? ''),
            (int)($payload['version_id'] ?? 0)
        ),
        'apply_row_field_versions' => $service->applyRowFieldVersions(
            $draftId,
            is_array($payload['changes'] ?? null) ? $payload['changes'] : []
        ),
        'promote' => $service->promote($draftId),
        'save_scene_version' => $service->saveSceneVersion((int)($payload['scene_id'] ?? 0)),
        'reorder_stack' => $service->reorderStack((int)($payload['scene_id'] ?? 0), is_array($payload['draft_ids'] ?? null) ? $payload['draft_ids'] : []),
        'archive' => $service->archive($draftId),
        'save_generalized_recipe' => $service->saveGeneralizedRecipe(
            (string)($payload['title'] ?? ''),
            is_array($payload['beats'] ?? null) ? $payload['beats'] : [],
            (string)($payload['use_for'] ?? '')
        ),
        default => throw new RuntimeException('Unknown draft action.'),
    };
    dgen_draft_response(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    dgen_draft_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
