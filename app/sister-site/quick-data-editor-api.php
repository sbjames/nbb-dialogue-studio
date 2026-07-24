<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';

use App\AiAssist\EditableContextTree;

sister_site_require_admin();
dgen_ensure_schema();
header('Content-Type: application/json; charset=utf-8');

function quick_data_editor_response(array $data, int $status = 200): never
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
        quick_data_editor_response(['ok' => false, 'error' => 'Invalid CSRF token.'], 403);
    }

    $service = new EditableContextTree();
    $action = (string)($payload['action'] ?? 'bootstrap');
    $sceneId = (int)($payload['scene_id'] ?? 0);
    $focusedDraftId = (int)($payload['focused_draft_id'] ?? 0) ?: null;
    $includeArchived = !empty($payload['include_archived']);
    $data = match ($action) {
        'bootstrap' => $service->bootstrap($sceneId > 0 ? $sceneId : null),
        'tree' => $service->tree($sceneId, $focusedDraftId, $includeArchived),
        'save' => $service->save(
            $sceneId,
            (string)($payload['path'] ?? ''),
            $payload['value'] ?? '',
            (string)($payload['expected_value'] ?? ''),
            $focusedDraftId,
            'user:' . (string)($_SESSION['user_id'] ?? 0),
            $includeArchived
        ),
        'create_canon' => $service->createCanon(
            $sceneId,
            is_array($payload['canon'] ?? null) ? $payload['canon'] : [],
            $focusedDraftId,
            'user:' . (string)($_SESSION['user_id'] ?? 0),
            $includeArchived
        ),
        'archive_canon' => $service->archiveCanon(
            $sceneId,
            (int)($payload['canon_item_id'] ?? 0),
            (string)($payload['expected_status'] ?? ''),
            $focusedDraftId,
            'user:' . (string)($_SESSION['user_id'] ?? 0),
            $includeArchived
        ),
        default => throw new RuntimeException('Unknown Quick Data Editor action.'),
    };
    quick_data_editor_response(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    quick_data_editor_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
