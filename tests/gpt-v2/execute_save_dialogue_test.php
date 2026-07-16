<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$executor = read_repo_file('app/src/AiRuntime/OperationExecutor.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/DialogueSaveOperation.php');
$repositoryHandler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$database = read_repo_file('app/src/AiRuntime/Database.php');

assert_contains($executor, "ALLOWED_HANDLERS", 'Executor uses a hardcoded handler allowlist');
assert_contains($executor, "CONFIRMATION_REQUIRED", 'Executor requires confirmation for writes');
assert_contains($executor, "validatePayload", 'Executor validates operation payloads');
assert_contains($executor, "operationPayload", 'Executor normalizes operation-specific payload arguments');
assert_contains($executor, "'arguments'", 'Executor accepts arguments as a payload alias');
assert_contains($executor, "array_diff_key", 'Executor tolerates operation args accidentally sent at top level');
assert_contains($executor, "normalizeJsonFallbacks", 'Executor normalizes JSON-string fallback arrays');
assert_contains($executor, "'exchanges_json' => 'exchanges'", 'Executor accepts exchanges_json as a fallback array');
assert_contains($executor, "'lines_json' => 'lines'", 'Executor accepts lines_json as a fallback array');
assert_contains($executor, "'recipes_json' => 'recipes'", 'Executor accepts recipes_json as a fallback array');
assert_contains($executor, "DESTRUCTIVE_OPERATION_DISABLED", 'Executor blocks destructive operations');

assert_contains($handler, "parseDialogueText", 'Dialogue save handler parses dialogue text');
assert_contains($handler, "saveDialogueVersion", 'Dialogue save handler saves through repository method');
assert_contains($handler, "gpt-v2", 'Dialogue save handler marks saved content as GPT v2');
assert_contains($repositoryHandler, 'normalizeExchangeDialogueLines', 'Exchange dialogue save normalizes GPT line aliases before persistence');
assert_contains($repositoryHandler, "\$line['text']", 'Exchange dialogue save accepts text as a body alias');
assert_contains($repositoryHandler, "\$line['beat']", 'Exchange dialogue save accepts beat as a beat_label alias');
assert_contains($repositoryHandler, 'DIALOGUE_SAVE_INCOMPLETE', 'Exchange dialogue save cannot report success for dropped lines');
assert_contains($repositoryHandler, "'original_structural_beats'", 'Exchange recipe save accepts the natural original structural beats alias');
assert_contains($repositoryHandler, "\$recipe['beats']", 'Exchange recipe aliases normalize to canonical source beats');
assert_contains(read_repo_file('app/src/Repository.php'), "preg_match('/^([A-Z][A-Z0-9 .\\'\\-]{1,60})\\s*:\\s*(.+)$/iu'", 'Dialogue parser accepts mixed-case speaker labels such as Stage Directions');

assert_contains($database, "before_write", 'dialogue.save is seeded with before_write confirmation policy');
assert_contains($database, "scene_id", 'dialogue.save requires scene_id');
assert_contains($database, "dialogue_text", 'dialogue.save requires dialogue_text');

pass('gpt-v2 execute dialogue save contract');
