<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$executor = read_repo_file('app/src/AiRuntime/OperationExecutor.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/DialogueSaveOperation.php');
$database = read_repo_file('app/src/AiRuntime/Database.php');

assert_contains($executor, "ALLOWED_HANDLERS", 'Executor uses a hardcoded handler allowlist');
assert_contains($executor, "CONFIRMATION_REQUIRED", 'Executor requires confirmation for writes');
assert_contains($executor, "validatePayload", 'Executor validates operation payloads');
assert_contains($executor, "DESTRUCTIVE_OPERATION_DISABLED", 'Executor blocks destructive operations');

assert_contains($handler, "parseDialogueText", 'Dialogue save handler parses dialogue text');
assert_contains($handler, "saveDialogueVersion", 'Dialogue save handler saves through repository method');
assert_contains($handler, "gpt-v2", 'Dialogue save handler marks saved content as GPT v2');

assert_contains($database, "before_write", 'dialogue.save is seeded with before_write confirmation policy');
assert_contains($database, "scene_id", 'dialogue.save requires scene_id');
assert_contains($database, "dialogue_text", 'dialogue.save requires dialogue_text');

pass('gpt-v2 execute dialogue save contract');
