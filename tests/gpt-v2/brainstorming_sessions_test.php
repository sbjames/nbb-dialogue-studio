<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

function brainstorming_assert_matches(string $haystack, string $pattern, string $message): void
{
    if (!preg_match($pattern, $haystack)) {
        fwrite(STDERR, "Assertion failed: {$message}\nMissing pattern: {$pattern}\n");
        exit(1);
    }
}

$schema = read_repo_file('app/sql/schema.sql');
$repository = read_repo_file('app/src/Repository.php');
$database = read_repo_file('app/src/AiRuntime/Database.php');
$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$openapi = read_repo_file('custom-gpt-v2/openapi.actions.yaml');
$nav = read_repo_file('app/sister-site/includes/bootstrap.php');
$page = read_repo_file('app/sister-site/brainstorming.php');

foreach ([
    'story_brainstorm_sessions',
    'story_brainstorm_versions',
    'raw_capture LONGTEXT',
    'organized_notes LONGTEXT NOT NULL',
    'UNIQUE KEY uq_story_brainstorm_versions_session_number',
    'CONSTRAINT fk_story_brainstorm_versions_session',
] as $needle) {
    assert_contains($schema, $needle, "Schema includes {$needle}");
    assert_contains($repository, $needle, "Repository bootstrap includes {$needle}");
}

foreach ([
    'storyBrainstormSessions',
    'findStoryBrainstormSession',
    'saveStoryBrainstormSession',
    'archiveStoryBrainstormSession',
    'storyBrainstormVersions',
    'normalizeBrainstormIntentType',
    'normalizeBrainstormDecisions',
] as $method) {
    assert_contains($repository, $method, "Repository exposes {$method}");
}

foreach ([
    'brainstorming',
    'workflow.brainstorming_sessions',
    'format.brainstorming_snapshot',
    'brainstorming.session.context',
    'brainstorming.session.manage',
    'brainstorming.sessions.list',
    'brainstorming.session.get',
    'brainstorming.session.save',
    'brainstorming.session.archive',
    'story.outline.get',
] as $runtimeKey) {
    assert_contains($database, $runtimeKey, "Runtime seeds {$runtimeKey}");
}

foreach ([
    'brainstorming.sessions.list',
    'brainstorming.session.get',
    'brainstorming.session.save',
    'brainstorming.session.archive',
] as $operationKey) {
    assert_contains($handler, $operationKey, "Repository operation handles {$operationKey}");
}

brainstorming_assert_matches($database, '/brainstorming\.session\.save[\s\S]{0,9000}false, true, \'before_write\'\)/', 'Brainstorming save requires confirmation');
brainstorming_assert_matches($database, '/brainstorming\.session\.archive[\s\S]{0,7000}false, true, \'before_write\'\)/', 'Brainstorming archive requires confirmation');
assert_contains($database, 'Do not create or update story cards, characters, canon, scenes, songs, dialogue, exchange plans, or living-bible text blobs from a brainstorming prompt.', 'Runtime keeps brainstorming sandboxed');
assert_contains($database, 'Every save is a new complete snapshot version.', 'Runtime instructs versioned snapshots');
assert_contains($database, 'return and use only the latest/current_version unless the user explicitly asks for version history', 'Runtime tells GPT brainstorming readback is latest-only by default');
assert_contains($database, 'pull only the latest saved brainstorming session version', 'Brainstorming intent describes latest-only session pull');
assert_contains($database, 'Raw Capture, Organized Notes, Summary, Open Questions, Decisions, Tags, Intent Type, Source Prompt', 'Runtime defines the brainstorming snapshot format');
assert_contains($database, "'workflow.brainstorming_sessions', 'format.brainstorming_snapshot'", 'Brainstorming context includes the format instruction');
assert_contains($handler, '$includeVersions = !empty($payload[\'include_versions\']);', 'Brainstorming session get defaults to latest-only');
assert_contains($handler, 'This packet is latest-only: use session.current_version as the source of truth.', 'Brainstorming handler tells GPT to use latest current_version');
foreach ([
    'payload:',
    'session_id:',
    'intent_type:',
    'raw_capture:',
    'organized_notes:',
    'open_questions:',
    'decisions:',
    'decisions_json:',
    'include_versions:',
    'Default is false so the action returns only the latest/current_version',
    'include_archived:',
    'search:',
    'limit:',
] as $schemaNeedle) {
    assert_contains($openapi, $schemaNeedle, "OpenAPI executeOperation exposes {$schemaNeedle}");
}

foreach ([
    'brainstorming.session.manage',
    'save my ramble',
    'creative blast',
    'brainstorming\\.session\\.save',
    'omit include_versions so only the latest/current_version is returned',
    'story.outline.get only if the user asks to brainstorm against story structure',
] as $plannerNeedle) {
    assert_contains($planner, $plannerNeedle, "Planner supports brainstorming routing: {$plannerNeedle}");
}
assert_not_contains($planner, "in_array(\$selected['intent_key'], ['brainstorming.session.manage'", 'Brainstorming does not require the scene selector branch');

assert_contains($nav, "'key' => 'brainstorming'", 'Sister-site nav links the page key');
assert_contains($nav, "'href' => 'brainstorming.php'", 'Sister-site nav links the page href');
foreach ([
    'sister_site_require_admin();',
    'verify_csrf();',
    'Repository::saveStoryBrainstormSession',
    'Repository::archiveStoryBrainstormSession',
    'Save Version',
    'Version Timeline',
] as $pageNeedle) {
    assert_contains($page, $pageNeedle, "Brainstorming page includes {$pageNeedle}");
}
assert_not_contains($page, 'style=', 'Brainstorming page does not use inline styles');

pass('gpt-v2 brainstorming sessions contract');
