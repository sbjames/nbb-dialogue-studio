<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';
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
        'select_line_version' => $service->selectLineVersion($draftId, (int)($payload['line_id'] ?? 0), (int)($payload['version_id'] ?? 0)),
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
