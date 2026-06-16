<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$database = read_repo_file('app/src/AiRuntime/Database.php');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');
$exchangeHandler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$dialogueHandler = read_repo_file('app/src/AiRuntime/Operations/DialogueSaveOperation.php');

assert_contains($database, 'policy.locked_lines', 'Runtime seeds locked line instruction');
assert_contains($database, 'Locked dialogue lines are protected.', 'Runtime locked line instruction has plain-language rule');
assert_contains($database, 'preserve the locked line speaker, text, and order exactly', 'Runtime tells GPT exactly how to preserve locked lines');
assert_contains($migration, 'policy.locked_lines', 'Migration seeds locked line instruction');

assert_contains($exchangeHandler, 'assertLockedExchangeLinesPreserved', 'Exchange save checks locked lines before saving');
assert_contains($exchangeHandler, 'LOCKED_LINE_CHANGED', 'Exchange save rejects changed locked lines');
assert_contains($exchangeHandler, 'Locked exchange line', 'Exchange save returns clear locked-line error');

assert_contains($dialogueHandler, 'assertLockedSceneLinesPreserved', 'Scene dialogue save checks locked lines before saving');
assert_contains($dialogueHandler, 'LOCKED_LINE_CHANGED', 'Scene dialogue save rejects changed locked lines');
assert_contains($dialogueHandler, 'Locked scene line', 'Scene dialogue save returns clear locked-line error');

pass('gpt-v2 locked line policy');
