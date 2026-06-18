<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$admin = read_repo_file('app/admin/ai-runtime/instructions.php');
$repo = read_repo_file('app/src/AiRuntime/InstructionRepository.php');
$database = read_repo_file('app/src/AiRuntime/Database.php');
$css = read_repo_file('app/assets/css/app.css');

assert_contains($admin, 'ai_runtime_attachment_targets', 'Admin page defines attachment targets');
assert_contains($admin, 'dialogue_writing', 'Admin page exposes Dialogue writing attachment');
assert_contains($admin, 'dialogue.generation.context', 'Dialogue writing attachment targets dialogue generation context');
assert_contains($admin, 'dialogue.rules.context', 'Dialogue writing attachment targets rules context');
assert_contains($admin, 'attach_targets[]', 'Admin page posts selected attachment targets');
assert_contains($admin, 'syncInstructionAttachments', 'Admin page syncs attachments after saving a rule');
assert_contains($admin, 'detachInstructionFromBundles', 'Admin page removes old key from bundles after a rename');
assert_contains($admin, 'Rule starter', 'Admin page includes beginner starter templates');
assert_contains($admin, 'data-attach-preset="dialogue"', 'Admin page includes a dialogue defaults shortcut');
assert_contains($admin, 'data-attach-preset="story"', 'Admin page includes a story planning shortcut');
assert_contains($admin, 'brainstorming_sessions', 'Admin page exposes Brainstorming attachment');
assert_contains($admin, 'brainstorming.session.context', 'Brainstorming attachment targets brainstorming context');
assert_contains($admin, 'brainstorming.session.manage', 'Brainstorming attachment targets brainstorming intent');
assert_contains($admin, 'brainstorming_format', 'Admin page includes a brainstorming format starter template');
assert_contains($admin, 'data-attach-preset="brainstorming"', 'Admin page includes a brainstorming attachment shortcut');
assert_contains($admin, 'instruction-filter', 'Admin page includes searchable instruction list');
assert_contains($admin, 'info-dot', 'Admin page includes explanatory info icons');
assert_contains($admin, 'runtime-disclosure', 'Admin page uses collapsible sections');

assert_contains($repo, 'syncInstructionAttachments', 'Instruction repository can sync rule attachments');
assert_contains($repo, 'syncBundleInstructionKeys', 'Instruction repository updates context bundle instruction keys');
assert_contains($repo, 'syncIntentInstructionKeys', 'Instruction repository updates intent instruction keys');
assert_contains($repo, 'attachmentState', 'Instruction repository reports attachment state');

assert_contains($database, 'mergeJsonStringList($instructionKeys', 'Runtime seeding preserves admin-added context bundle instructions');
assert_contains($database, 'mergeJsonStringList($instructions', 'Runtime seeding preserves admin-added intent instructions');

assert_contains($css, '.attachment-grid', 'CSS styles attachment grid');
assert_contains($css, '.info-dot', 'CSS styles info icons');
assert_contains($css, '.runtime-disclosure', 'CSS styles collapsible runtime sections');
assert_contains($css, '.mini-chip', 'CSS styles attachment chips');

pass('gpt-v2 admin runtime ui automation');
