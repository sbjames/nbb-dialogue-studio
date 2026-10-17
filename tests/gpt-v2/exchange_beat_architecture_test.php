<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$schema = read_repo_file('app/sql/schema.sql');
$repo = read_repo_file('app/src/Repository.php');
$script = read_repo_file('app/sister-site/script.php');
$generator = read_repo_file('app/sister-site/dialogue-generator.php');
$generatorJs = read_repo_file('app/sister-site/assets/js/dialogue-generator.js');
$draftApi = read_repo_file('app/sister-site/dialogue-generator-drafts-api.php');
$draftService = read_repo_file('app/src/DialogueDraftService.php');
$generatorApi = read_repo_file('app/sister-site/dialogue-generator-api.php');
$beatApi = read_repo_file('app/sister-site/exchange-beats-api.php');
$appJs = read_repo_file('app/assets/js/app.js');

assert_contains($schema, 'CREATE TABLE IF NOT EXISTS scene_exchange_beats', 'Schema stores canonical exchange beats');
assert_contains($schema, 'exchange_beat_id INT NULL', 'Dialogue rows can reference canonical beats');
assert_contains($schema, 'uniq_exchange_dialogue_line_beat', 'One dialogue version cannot duplicate a beat');
assert_contains($schema, 'CREATE TABLE IF NOT EXISTS dgen_prompt_versions', 'Dialogue prompts keep immutable versions');
assert_contains($schema, 'CREATE TABLE IF NOT EXISTS dgen_exchange_draft_beat_field_versions', 'Draft structural and adapted beats keep navigable field versions');
assert_contains($schema, 'original_beat_locked TINYINT(1)', 'Draft structural beats support independent field locking');
assert_contains($schema, 'adapted_beat_locked TINYINT(1)', 'Draft adapted beats support independent field locking');

assert_contains($repo, 'public static function exchangeBeats', 'Repository loads ordered exchange beats');
assert_contains($repo, 'public static function saveExchangeBeats', 'Repository saves exchange beats transactionally');
assert_contains($repo, 'syncExchangeRecipeBeats', 'Legacy recipe saves synchronize beat rows');
assert_contains($repo, 'mirrorExchangeTailoredBeats', 'Beat edits project into legacy tailored beats');
assert_contains($repo, 'backfillExchangeBeats', 'Existing exchange data is backfilled idempotently');
assert_contains($repo, "\$line['beat_key']", 'Legacy dialogue saves resolve stable beat keys when supplied');

assert_contains($script, 'script-beat-chip', 'Script speaker cells show their attached beat');
assert_contains($script, 'data-line-beat-adapted', 'Alternate modal exposes the adapted beat');
assert_contains($script, 'data-ai-rewrite-exchange-beats', 'Script exchanges expose whole-plan AI rewriting');
assert_contains($appJs, "beatApi('save_beats'", 'Script beat edits save through the protected internal endpoint');

assert_contains($generator, 'data-dgen-draft', 'Dialogue Generator selects persistent drafts');
assert_contains($generator, 'data-dgen-beats', 'Dialogue Generator renders linked draft beat rows');
assert_contains($generator, 'data-dgen-stack', 'Dialogue Generator renders a scene exchange stack');
assert_contains($generator, 'data-dgen-dialogue', 'Dialogue Generator groups dialogue by exchange');
assert_contains($generatorJs, "api('save_beats'", 'Dialogue Generator autosaves draft beats');
assert_contains($generatorJs, "api('promote'", 'Dialogue Generator explicitly projects drafts to canonical exchanges');
assert_contains($draftService, 'Repository::saveExchangeDialogue', 'Draft promotion uses the existing canonical dialogue save method');
assert_contains($draftService, 'workflow_status="synced"', 'Drafts record canonical synchronization');
assert_contains($draftApi, "'save_row_field_version'", 'Draft API stores individual generated field versions');
assert_contains($draftApi, "'select_row_field_version'", 'Draft API selects current field versions');
assert_contains($draftApi, "'apply_row_field_versions'", 'Draft API applies generated field versions in bulk');
assert_contains($draftApi, "'set_row_lock'", 'Draft API persists exchange row locks');
assert_contains($draftApi, "'set_row_field_lock'", 'Draft API persists exchange row field locks');
assert_not_contains($draftApi, 'X-GPT-V2-Key', 'Internal draft endpoint does not alter GPT v2 authentication');
assert_contains($generatorApi, 'dgen_bind_lines_to_beats', 'Generator validates one line per beat key');
assert_contains($generatorApi, 'Repository::saveExchangeDialogue', 'Accept All persists an exchange dialogue version');

assert_contains($beatApi, "if (\$action === 'load')", 'Beat endpoint loads an exchange workspace');
assert_contains($beatApi, "if (\$action === 'save_beats'", 'Beat endpoint saves manual beat changes');
assert_contains($beatApi, "if (\$action === 'preview_ai_beats')", 'Beat endpoint previews AI changes without writing');
assert_not_contains($beatApi, 'X-GPT-V2-Key', 'Internal beat endpoint does not alter GPT v2 authentication');

pass('exchange beat architecture');
