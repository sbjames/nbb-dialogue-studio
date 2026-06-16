# Adding GPT v2 Instructions And Tools

This is the exact procedure Codex must follow when adding a new dynamic instruction, module, or tool to the GPT v2 runtime.

The goal is to extend the system through the database-backed runtime without rebuilding the Custom GPT action schema or bloating the GPT Builder instructions.

## Non-Negotiables

1. Do not change the six GPT v2 Action endpoints unless the user explicitly asks for a GPT Action contract change.
2. Do not use old `/api/*.php` endpoints from GPT v2.
3. Do not expose raw SQL.
4. Do not add broad table dump tools.
5. Do not let write tools run without confirmation.
6. Do not save automatically. Generate in chat first.
7. Keep `custom-gpt-v2/gpt-builder-instructions.md` as a short bootloader. Detailed workflow, save, style, and tool-routing instructions belong in the database runtime.
8. Do not point GPT Builder directly at Hostinger. Use the Cloudflare Worker:

   ```text
   https://nbb-gpt-proxy.stevieboyjames.workers.dev
   ```

9. Run the full suite before calling the work complete:

   ```bash
   bash scripts/test_all.sh
   ```

## Existing Stable GPT v2 Actions

These stay stable:

```text
healthCheck
getRuntimeManifest
planRequest
getContextPack
executeOperation
recordFeedback
```

New tools should usually be added as database rows in `ai_operations`, then called through:

```text
executeOperation
```

## Add A New Runtime Instruction

Use this process for new writing rules, style rules, formatting rules, save policies, routing rules, or output rules.

### Step 1: Choose The Instruction Key

Use a dotted key.

Examples:

```text
writing.dialogue.subtext
writing.song.transition
format.recipe_lens.brief
policy.save_confirmation
tool.when_to_fetch_exchange
```

The key must be stable. Do not rename it later unless there is a migration plan.

### Step 2: Decide The Instruction Type

Use one of:

```text
global
routing
task
style
format
tool_policy
safety
output
```

### Step 3: Add Or Update The Seed

Edit:

```text
app/src/AiRuntime/Database.php
```

Add a `seedInstruction(...)` call inside `seedRuntime()`.

Important: when changing the default text for an existing seeded instruction, bump the final version number. The runtime preserves previous versions instead of overwriting them.

Example:

```php
self::seedInstruction(
    $profileId,
    'writing.dialogue.subtext',
    'Dialogue Subtext Rule',
    'style',
    'Every exchange should have a surface meaning and a pressure meaning. Do not explain the subtext unless asked.',
    25,
    false,
    ['writing', 'dialogue', 'subtext'],
    3
);
```

### Step 4: Add It To The SQL Migration If It Is A Default Instruction

Edit:

```text
database/migrations/2026_06_16_create_ai_runtime_tables.sql
```

Add a matching `INSERT IGNORE INTO ai_instruction_fragments ...` block.

### Step 5: Attach It To An Intent Or Bundle

If the instruction should be returned for a task, add the key to one of:

```text
ai_intent_rules.required_instruction_keys
ai_context_bundles.instruction_keys
```

In code, this usually means updating a `seedIntent(...)` or the context bundle seed in:

```text
app/src/AiRuntime/Database.php
```

### Step 6: Usually Do Not Update Static GPT Instructions

Edit:

```text
custom-gpt-v2/gpt-builder-instructions.md
```

The normal answer is: leave this file alone.

Only change this file when the GPT must know something before it can call the runtime at all, such as a new stable Action name or a changed bootloader sequence. Do not add task-specific save maps, writing rules, Recipe Lens rules, exchange workflow rules, or operation maps here.

### Step 7: Add A Test

Add or update a test in:

```text
tests/gpt-v2/
```

The test should confirm:

1. The instruction key appears in the seed.
2. The right context bundle or intent includes the instruction key.
3. Static GPT instructions remain under 8000 characters.
4. Static GPT instructions do not duplicate the detailed runtime rule.

### Step 8: Run Tests

```bash
bash scripts/test_all.sh
```

### Step 9: Deploy

```bash
bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env
```

### Step 10: Force Runtime Seeding On The Server

Call a live v2 endpoint through Cloudflare.

Example:

```bash
KEY="$(bash scripts/fetch_remote_secrets.sh deploy/hostinger.env | awk -F': ' '/GPT v2 Action key:/ {token=$2} END {print token}')"
curl -H "X-GPT-V2-Key: $KEY" https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/gpt-v2/manifest.php
```

### Step 11: If Static Instructions Changed, Update GPT Builder

Copy the updated instructions:

```text
custom-gpt-v2/gpt-builder-instructions.md
```

Paste them into GPT Builder Instructions.

## Add A New Tool

Use this process for a new operation the GPT can call through `executeOperation`.

### Step 1: Define The User Job

Write one sentence:

```text
The GPT needs to [read/write] [specific thing] when the user asks [specific phrase].
```

Example:

```text
The GPT needs to save an approved song cue when the user asks to store a song trigger.
```

### Step 2: Pick The Operation Key

Use dotted names:

```text
module.action
module.noun.action
```

Examples:

```text
song.cue.save
scene.lookup
recipe.previews.save
exchange.packet.get
```

### Step 3: Decide Read Or Write

Set:

```text
is_read = 1, is_write = 0
```

for read-only tools.

Set:

```text
is_read = 0, is_write = 1, confirmation_policy = before_write
```

for any write.

Destructive tools stay disabled unless the user explicitly approves that feature.

### Step 4: Add Or Reuse A Module

If the module does not exist, add it to the module seed in:

```text
app/src/AiRuntime/Database.php
```

Example:

```php
['song', 'Song', 'Song cue, lyric pressure, and musical transition tools.'],
```

### Step 5: Create Or Extend A Handler

Preferred simple path:

1. If it is a repository-backed operation, add a new `match` case to:

   ```text
   app/src/AiRuntime/Operations/RepositoryOperation.php
   ```

2. Add a private method that does the work.

3. Use PDO prepared statements for SQL.

4. Validate required selectors and throw `RuntimeError` with clear codes.

For complex tools, create a new handler class in:

```text
app/src/AiRuntime/Operations/
```

The class must implement:

```php
App\AiRuntime\Contracts\OperationHandlerInterface
```

### Step 6: Add The Handler To The Allowlist

Edit:

```text
app/src/AiRuntime/OperationExecutor.php
```

Add the handler class to `ALLOWED_HANDLERS`.

Do not skip this. It prevents arbitrary handler execution.

### Step 7: Seed The Operation

Edit:

```text
app/src/AiRuntime/Database.php
```

Add a `seedOperation(...)` call.

Example read operation:

```php
self::seedOperation('scene', 'scene.lookup', 'Scene Lookup',
    'Look up one selected scene by id.',
    'Use when the GPT needs one selected scene record.',
    'App\\AiRuntime\\Operations\\SceneLookupOperation',
    [
        'type' => 'object',
        'required' => ['scene_id'],
        'properties' => [
            'scene_id' => ['type' => 'integer'],
        ],
    ],
    true,
    false,
    'none'
);
```

Example write operation:

```php
self::seedOperation('song', 'song.cue.save', 'Save Song Cue',
    'Save an approved song cue for a scene.',
    'Use only after the user explicitly asks to save the song cue.',
    'App\\AiRuntime\\Operations\\RepositoryOperation',
    [
        'type' => 'object',
        'required' => ['scene_id', 'title', 'body'],
        'properties' => [
            'scene_id' => ['type' => 'integer'],
            'title' => ['type' => 'string'],
            'body' => ['type' => 'string'],
        ],
    ],
    false,
    true,
    'before_write'
);
```

### Step 8: Add A Migration Seed If It Is A Default Tool

Update:

```text
database/migrations/2026_06_16_create_ai_runtime_tables.sql
```

This keeps fresh installs aligned with the runtime code.

### Step 9: Add Or Update An Intent Rule

If the planner should route user requests to the tool, add or update a `seedIntent(...)` call in:

```text
app/src/AiRuntime/Database.php
```

Include:

```text
required_instruction_keys
allowed_operation_keys
default_operation_key
example_phrases
```

### Step 10: Update Planner Heuristics If Needed

If example phrases are not enough, update:

```text
app/src/AiRuntime/PlannerService.php
```

Add deterministic keyword matching. Do not add AI/vector routing until deterministic routing fails in practice.

### Step 11: Attach The Tool To Runtime Instructions

Most new tools need a database instruction update, not a GPT Builder instruction update.

Edit:

```text
app/src/AiRuntime/Database.php
```

Update one or both of these seeded instruction fragments:

```text
workflow.action_routing
workflow.operation_map
```

Then attach those instruction keys to the relevant intent or context bundle.

Only update `custom-gpt-v2/gpt-builder-instructions.md` if the stable bootloader itself changes. Do not add an operation-specific Save Map or Action Routing section to the static GPT text.

### Step 12: Add Tests

Add or update tests in:

```text
tests/gpt-v2/
```

Minimum checks:

1. Operation key is seeded.
2. Operation key is handled.
3. Write operation has `before_write`.
4. Runtime instructions mention the new workflow if needed.
5. Old GPT contract is not changed.
6. Static GPT instructions remain under 8000 characters and do not duplicate detailed runtime workflow.

### Step 13: Run Tests

```bash
bash scripts/test_all.sh
```

### Step 14: Deploy The PHP App

```bash
bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env
```

### Step 15: Deploy Cloudflare Worker Only If Worker Code Changed

The Worker only needs redeploying if:

- allowed headers changed
- allowed paths changed
- origin changed
- proxy behavior changed

If Cloudflare deploy credentials are available:

```bash
CLOUDFLARE_API_TOKEN=... npx wrangler deploy cloudflare/nbb-gpt-proxy-worker.js --name nbb-gpt-proxy
```

If credentials are not available, clearly tell the user the Worker source is updated locally but not deployed.

### Step 16: Verify Live Through Cloudflare

Use the Worker URL:

```bash
KEY="$(bash scripts/fetch_remote_secrets.sh deploy/hostinger.env | awk -F': ' '/GPT v2 Action key:/ {token=$2} END {print token}')"
curl -H "X-GPT-V2-Key: $KEY" https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/gpt-v2/manifest.php
```

Confirm the new operation appears in the manifest.

### Step 17: Update GPT Builder Only If Static Instructions Or Schema Changed

Most new database tools do not require a schema change.

If static instructions changed:

1. Copy `custom-gpt-v2/gpt-builder-instructions.md`.
2. Paste into GPT Builder Instructions.
3. Confirm the pasted instructions are still under 8000 characters.

If the OpenAPI schema changed:

1. Copy `custom-gpt-v2/openapi.actions.yaml`.
2. Paste into GPT Builder Actions.

Schema changes should be rare.

## Final Review Checklist

Before saying the work is complete, confirm:

- No old `/api/*.php` endpoint was added to the v2 OpenAPI schema.
- No raw SQL endpoint exists.
- The operation handler is allowlisted.
- Write operations require `before_write`.
- Save behavior still says generate in chat first.
- The manifest exposes the new operation.
- The planner routes the intended user prompt.
- The database runtime instructions tell the GPT when to use the tool.
- The static GPT Builder instructions are still a short bootloader under 8000 characters.
- The Cloudflare Worker remains the GPT Action server.
- `bash scripts/test_all.sh` passes.
