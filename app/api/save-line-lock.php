<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$data = read_json_body();
$lineId = (int)($data['line_id'] ?? 0);
if ($lineId <= 0) { json_response(['ok' => false, 'error' => 'line_id is required'], 422); }
$isLocked = !empty($data['locked']) ? 1 : 0;
execute_sql('UPDATE dialogue_lines SET is_locked = ? WHERE id = ?', [$isLocked, $lineId]);
json_response(['ok' => true, 'line_id' => $lineId, 'locked' => (bool)$isLocked]);
