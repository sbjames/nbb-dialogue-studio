<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$instructions = read_repo_file('custom-gpt-v2/gpt-builder-instructions.md');
$database = read_repo_file('app/src/AiRuntime/Database.php');

$instructionLength = strlen($instructions);
if ($instructionLength >= 8000) {
    fwrite(STDERR, "Assertion failed: Static GPT instructions must stay under 8000 characters. Found {$instructionLength}.\n");
    exit(1);
}

assert_contains($instructions, 'Bootloader Instructions', 'Static v2 instructions are a short bootloader');
assert_contains($instructions, 'The database controls the detailed save policy.', 'Static v2 instructions delegate detailed save policy to runtime');
assert_contains($instructions, 'Fetch and obey the runtime save instructions before any write.', 'Static v2 instructions require runtime save fetch');
assert_contains($instructions, 'Never save, store, update, commit, lock, canonise, compile, or otherwise write to the site unless the user explicitly asks', 'Static v2 instructions keep the write invariant');
assert_contains($instructions, 'Never send `confirmed=true` unless the user has clearly asked to save/write', 'Static v2 instructions guard confirmed writes');
assert_contains($instructions, 'X-GPT-V2-Key', 'Static v2 instructions explain the hidden v2 auth header on action failure');
assert_contains($instructions, 'no `Bearer` prefix', 'Static v2 instructions avoid old Bearer auth setup');
assert_not_contains($instructions, '## Save map', 'Static v2 instructions must not contain the old bloated Save Map');
assert_not_contains($instructions, 'Recipe Lens or every-recipe preview:', 'Static v2 instructions must not contain runtime routing details');

assert_contains($database, 'policy.save_confirmation', 'Runtime seeds save confirmation policy instruction');
assert_contains($database, 'Generate in chat first.', 'Runtime save policy requires generation before saving');
assert_contains($database, 'Only save, update, store, commit, lock, canonise, canonize, compile, or otherwise write to the site after the user explicitly asks', 'Runtime save policy requires explicit write request');
assert_contains($database, 'Praise, approval of direction, or requests to continue are not save permission.', 'Runtime save policy rejects implicit save approval');
assert_contains($database, 'send confirmed=true only when the user has explicitly asked to save/write', 'Runtime save policy guards confirmed writes');
assert_contains($database, 'This implies: [specific implication]. Save as active, experimental, arc_future, deprecated, locked, or ignore?', 'Runtime save policy preserves implication status prompt');
assert_contains($database, "'policy.save_confirmation'", 'Runtime bundles include save confirmation instruction key');
assert_contains($database, 'policy.locked_lines', 'Runtime seeds locked line protection policy');
assert_contains($database, 'Do not rewrite, remove, reorder, paraphrase, unlock, or overwrite any line returned with locked=true', 'Runtime locked line policy protects locked lines');
assert_contains($database, "'policy.locked_lines'", 'Runtime bundles include locked line protection instruction key');

pass('gpt-v2 save policy instructions');
