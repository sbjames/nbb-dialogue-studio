# Codex Handoff: Modular Custom GPT v2 for PHP Site

**Date:** 2026-06-16  
**Owner:** Tim Sims  
**Goal:** Create a new, isolated Custom GPT integration that connects dynamically to the PHP site through a modular API, without attaching to or reusing the current Custom GPT or its existing PHP endpoints.

---

## 1. Core Requirement

Build a **new Custom GPT v2 system** that:

1. Uses **new PHP endpoints only** under `/api/gpt-v2/`.
2. Uses **new database tables only**, preferably prefixed with `ai_` or `gpt2_`.
3. Does **not** depend on any current Custom GPT, existing action schema, existing dialogue endpoints, or old PHP action routes.
4. Lets the GPT fetch **current instructions dynamically** from the database.
5. Lets the GPT retrieve **only the precise data needed** for the current task.
6. Allows new features/modules/tools to be added later without rebuilding the whole Custom GPT.
7. Automatically includes relevant writing instructions when the user asks for writing or dialogue, instead of requiring the user to repeat style rules manually.

---

## 2. Important OpenAI/GPT Action Constraints

Current Custom GPT configuration has these constraints:

- A GPT can include **Instructions, Knowledge, Capabilities, Apps, and Actions**.
- **Actions** connect a GPT to external APIs that are defined by an **OpenAPI schema**.
- The action schema tells ChatGPT which server to call, which endpoints exist, what parameters they accept, and how actions are identified through `operationId` values.
- A Custom GPT can use **either Apps or Actions, not both at the same time**.
- GPT Knowledge is best for reference material, not live behavior rules; behavior/rules belong in instructions.
- The Custom GPT’s pasted Builder instructions are static. Runtime database instructions cannot rewrite the actual Custom GPT configuration, but the GPT can be told to fetch and follow current runtime instructions from an action response.

References:

- OpenAI Help: Configuring actions in GPTs — https://help.openai.com/en/articles/9442513-configuring-actions-in-gpts
- OpenAI Help: Creating and editing GPTs — https://help.openai.com/en/articles/8554397-creating-and-editing-gpts
- OpenAI Help: GPTs in ChatGPT — https://help.openai.com/en/articles/8554407-gpts-in-chatgpt
- OpenAI Help: Function calling — https://help.openai.com/en/articles/8555517-function-calling-in-the-openai-api

### Design Implication

Do **not** create a large number of fixed Custom GPT actions for every possible feature. That becomes hard to maintain because every new endpoint/action may require editing the Custom GPT action schema.

Instead, create a **small, stable API surface**:

1. `getRuntimeManifest`
2. `planRequest`
3. `getContextPack`
4. `executeOperation`
5. `recordFeedback`
6. `healthCheck`

The GPT will call these stable actions. The database controls the active modules, tools, routing rules, instruction fragments, context bundles, and feature availability.

---

## 3. Recommended Architecture

```text
ChatGPT Custom GPT v2
  ↓ Custom GPT Actions, OpenAPI schema
/api/gpt-v2/* PHP endpoints
  ↓
AI Runtime Layer
  ├─ ManifestService
  ├─ PlannerService
  ├─ ContextResolver
  ├─ OperationExecutor
  ├─ InstructionRepository
  ├─ ContextRepository
  └─ AuditLogger
  ↓
New ai_* database tables
  ├─ GPT profile/version
  ├─ dynamic instructions
  ├─ intent rules
  ├─ context bundles
  ├─ module registry
  ├─ operation registry
  ├─ audit logs
  └─ feedback/test data
```

### Main Flow

```text
User asks: "Write dialogue for scene 2."

1. GPT calls getRuntimeManifest if no fresh manifest is loaded.
2. GPT calls planRequest with the user's request.
3. Server returns:
   - intent: dialogue.generate
   - required instruction keys: writing.dialogue.core, format.script.dialogue
   - required data selectors: scene_id=2, active characters only, continuity facts only
   - allowed next action: getContextPack
4. GPT calls getContextPack with the plan/context selectors.
5. Server returns only the needed context pack.
6. GPT writes dialogue using the returned writing rules and scene context.
7. If the user asks to save it, GPT calls executeOperation with operation_key = content.dialogue.save.
```

---

## 4. Key Principle: Surgical Context Retrieval

The GPT must never fetch a full canon dump by default.

The resolver must return a **context pack** built from exact selectors:

```json
{
  "intent_key": "dialogue.generate",
  "scope": {
    "scene_id": 2,
    "characters": ["character_a", "character_b"]
  },
  "include": [
    "writing.dialogue.core",
    "format.script.dialogue",
    "scene.brief",
    "character.voice",
    "continuity.required"
  ],
  "exclude": [
    "deep_canon",
    "unrelated_scenes",
    "archived_notes"
  ],
  "max_tokens": 3500
}
```

### Retrieval Rule

Use this priority order:

1. Exact IDs from the user request, such as `scene_id`, `chapter_id`, `character_id`.
2. Intent rule requirements, such as dialogue writing rules for `dialogue.generate`.
3. Active scoped context fragments, such as character voices for only the characters in the scene.
4. Small global constraints only if marked `always_include = 1`.
5. Never include broad canon unless the user explicitly asks for it or the plan sets `allow_broad_context = true`.

---

## 5. Static Builder Instructions vs Dynamic Database Instructions

### Static Custom GPT Instructions

These are pasted into the Custom GPT Builder. They should stay short and stable. Their job is to act as a **runtime bootloader**.

They tell the GPT:

- Always use `/api/gpt-v2/` actions for site data.
- Never use old endpoints.
- Fetch the runtime manifest.
- Ask the planner what the current request needs.
- Fetch a context pack before writing, summarizing, editing, saving, or answering database-backed questions.
- Treat database-returned runtime instructions as current project instructions for the task.
- Do not invent site data when a context pack is missing or incomplete.

### Dynamic Database Instructions

These live in new database tables. They can change over time without editing the GPT.

Examples:

- `writing.dialogue.core`
- `writing.dialogue.pacing`
- `writing.scene.description`
- `format.script.dialogue`
- `format.summary.brief`
- `policy.save_confirmation`
- `tool.when_to_save_dialogue`
- `tool.when_to_fetch_scene`

---

## 6. Required New Folder Structure

Codex should create this new folder structure in the repo:

```text
/custom-gpt-v2/
  README.md
  gpt-builder-instructions.md
  conversation-starters.md
  custom-gpt-setup-steps.md
  openapi.actions.yaml
  test-prompts.md

/api/gpt-v2/
  health.php
  manifest.php
  plan.php
  context.php
  execute.php
  feedback.php

/src/AiRuntime/
  Auth.php
  Database.php
  JsonResponse.php
  ManifestService.php
  PlannerService.php
  ContextResolver.php
  OperationExecutor.php
  InstructionRepository.php
  ContextRepository.php
  ModuleRepository.php
  AuditLogger.php

/database/migrations/
  2026_06_16_create_ai_runtime_tables.sql

/tests/gpt-v2/
  manifest_test.php
  plan_dialogue_test.php
  context_dialogue_test.php
  execute_save_dialogue_test.php
```

If the current project uses a different PHP structure, adapt the paths but keep the namespace `/api/gpt-v2/` and keep all v2 files isolated.

---

## 7. Required Database Tables

Use additive migrations only. Do not alter old Custom GPT tables unless specifically approved.

### 7.1 `ai_gpt_profiles`

Stores each GPT profile/version.

```sql
CREATE TABLE ai_gpt_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_key VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  static_instruction_version VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

Seed:

```sql
INSERT INTO ai_gpt_profiles (gpt_key, name, description, static_instruction_version)
VALUES (
  'custom_gpt_v2',
  'Custom GPT v2 Modular Runtime',
  'New isolated modular GPT runtime for dynamic instructions and surgical PHP site context.',
  'v1.0.0'
);
```

---

### 7.2 `ai_instruction_fragments`

Stores runtime instructions. These are fetched dynamically.

```sql
CREATE TABLE ai_instruction_fragments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_profile_id BIGINT UNSIGNED NOT NULL,
  instruction_key VARCHAR(150) NOT NULL,
  title VARCHAR(255) NOT NULL,
  instruction_type ENUM('global','routing','task','style','format','tool_policy','safety','output') NOT NULL,
  body MEDIUMTEXT NOT NULL,
  priority INT NOT NULL DEFAULT 100,
  always_include TINYINT(1) NOT NULL DEFAULT 0,
  scope_type VARCHAR(100) NULL,
  scope_id VARCHAR(100) NULL,
  tags JSON NULL,
  effective_from DATETIME NULL,
  effective_to DATETIME NULL,
  version INT NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_instruction_key_version (gpt_profile_id, instruction_key, version),
  INDEX idx_ai_instruction_lookup (gpt_profile_id, instruction_key, is_active, priority),
  INDEX idx_ai_instruction_scope (scope_type, scope_id),
  CONSTRAINT fk_ai_instruction_profile FOREIGN KEY (gpt_profile_id) REFERENCES ai_gpt_profiles(id)
);
```

### Required seed examples

```sql
INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'global.runtime.rules', 'Global Runtime Rules', 'global',
'Use only the context returned by the v2 runtime for site-specific facts. Do not invent database records. If required context is missing, ask for the missing selector or call the correct v2 action.',
10, 1, JSON_ARRAY('global','runtime')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'writing.dialogue.core', 'Core Dialogue Writing Instructions', 'style',
'When writing dialogue, prioritize character-specific voice, scene objective, subtext, continuity, and clean script formatting. Use only returned character and scene context. Do not import unrelated canon unless provided in the context pack.',
20, 0, JSON_ARRAY('writing','dialogue')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'format.script.dialogue', 'Dialogue Script Format', 'format',
'Format dialogue as a clean script excerpt with speaker labels, action beats only where useful, and no explanatory notes unless requested.',
30, 0, JSON_ARRAY('format','dialogue')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';
```

---

### 7.3 `ai_modules`

Registry of modular feature areas.

```sql
CREATE TABLE ai_modules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_key VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  version VARCHAR(50) NOT NULL DEFAULT '1.0.0',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

Example modules:

```sql
INSERT INTO ai_modules (module_key, name, description) VALUES
('runtime', 'Runtime', 'Manifest, planning, context resolution, and audit tools.'),
('dialogue', 'Dialogue', 'Dialogue generation, revision, retrieval, and saving.'),
('scene', 'Scene', 'Scene lookup and scene-specific context.'),
('character', 'Character', 'Character voice and relationship context.'),
('instructions', 'Instructions', 'Runtime instruction management.');
```

---

### 7.4 `ai_operations`

Registry of operations available through the generic `executeOperation` action.

```sql
CREATE TABLE ai_operations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id BIGINT UNSIGNED NOT NULL,
  operation_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  when_to_use TEXT NOT NULL,
  handler_class VARCHAR(255) NOT NULL,
  argument_schema JSON NOT NULL,
  result_schema JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 1,
  is_write TINYINT(1) NOT NULL DEFAULT 0,
  is_destructive TINYINT(1) NOT NULL DEFAULT 0,
  confirmation_policy ENUM('none','before_write','before_destructive','always') NOT NULL DEFAULT 'none',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_operations_module (module_id, is_active),
  CONSTRAINT fk_ai_operations_module FOREIGN KEY (module_id) REFERENCES ai_modules(id)
);
```

Example operations:

```sql
INSERT INTO ai_operations
(module_id, operation_key, name, description, when_to_use, handler_class, argument_schema, is_read, is_write, confirmation_policy)
SELECT id, 'dialogue.save', 'Save Dialogue',
'Save an approved dialogue excerpt to the site.',
'Use only when the user explicitly asks to save, store, update, or commit generated dialogue.',
'App\\AiRuntime\\Operations\\DialogueSaveOperation',
JSON_OBJECT(
  'type', 'object',
  'required', JSON_ARRAY('scene_id','title','dialogue_text'),
  'properties', JSON_OBJECT(
    'scene_id', JSON_OBJECT('type','integer'),
    'title', JSON_OBJECT('type','string'),
    'dialogue_text', JSON_OBJECT('type','string'),
    'notes', JSON_OBJECT('type','string')
  )
),
0, 1, 'before_write'
FROM ai_modules WHERE module_key = 'dialogue';
```

---

### 7.5 `ai_intent_rules`

Maps user requests to instruction sets, context bundles, and allowed operations.

```sql
CREATE TABLE ai_intent_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_profile_id BIGINT UNSIGNED NOT NULL,
  intent_key VARCHAR(160) NOT NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  classifier_hint TEXT NOT NULL,
  example_phrases JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  allowed_operation_keys JSON NULL,
  default_operation_key VARCHAR(160) NULL,
  priority INT NOT NULL DEFAULT 100,
  allow_broad_context TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_intent_profile_key (gpt_profile_id, intent_key),
  INDEX idx_ai_intent_lookup (gpt_profile_id, is_active, priority),
  CONSTRAINT fk_ai_intent_profile FOREIGN KEY (gpt_profile_id) REFERENCES ai_gpt_profiles(id)
);
```

Seed dialogue intent:

```sql
INSERT INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, priority)
SELECT id,
'dialogue.generate',
'Generate Dialogue',
'Use when the user asks to write, draft, improve, rewrite, or generate dialogue for a scene, character exchange, or script excerpt.',
JSON_ARRAY('write dialogue', 'draft the scene', 'create an exchange', 'rewrite this conversation'),
JSON_ARRAY('global.runtime.rules','writing.dialogue.core','format.script.dialogue'),
'dialogue.generation.context',
JSON_ARRAY('scene.lookup','character.voice.lookup','dialogue.save'),
10
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';
```

---

### 7.6 `ai_context_bundles`

Defines reusable context recipes.

```sql
CREATE TABLE ai_context_bundles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bundle_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  instruction_keys JSON NOT NULL,
  context_source_keys JSON NOT NULL,
  selection_policy JSON NOT NULL,
  max_tokens INT NOT NULL DEFAULT 3000,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

Seed dialogue context bundle:

```sql
INSERT INTO ai_context_bundles
(bundle_key, name, description, instruction_keys, context_source_keys, selection_policy, max_tokens)
VALUES (
  'dialogue.generation.context',
  'Dialogue Generation Context',
  'Minimal context needed to generate dialogue for a specific scene or character exchange.',
  JSON_ARRAY('global.runtime.rules','writing.dialogue.core','format.script.dialogue'),
  JSON_ARRAY('scene.brief','character.voice','relationship.active','continuity.required'),
  JSON_OBJECT(
    'require_exact_scene_when_available', true,
    'characters_only_from_scene_or_user_request', true,
    'include_deep_canon', false,
    'include_archived_notes', false
  ),
  3500
);
```

---

### 7.7 `ai_context_fragments`

Stores reusable small context fragments that are not already normalized elsewhere.

```sql
CREATE TABLE ai_context_fragments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fragment_key VARCHAR(180) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  source_type ENUM('manual','scene','character','relationship','canon','continuity','note') NOT NULL DEFAULT 'manual',
  scope_type VARCHAR(100) NULL,
  scope_id VARCHAR(100) NULL,
  tags JSON NULL,
  priority INT NOT NULL DEFAULT 100,
  token_estimate INT NOT NULL DEFAULT 0,
  effective_from DATETIME NULL,
  effective_to DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_context_scope (scope_type, scope_id, is_active, priority),
  INDEX idx_ai_context_source (source_type, is_active, priority)
);
```

---

### 7.8 `ai_request_plans`

Stores planner outputs for traceability.

```sql
CREATE TABLE ai_request_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NOT NULL UNIQUE,
  gpt_key VARCHAR(100) NOT NULL,
  user_request MEDIUMTEXT NOT NULL,
  detected_intent_key VARCHAR(160) NULL,
  confidence DECIMAL(5,4) NULL,
  extracted_selectors JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  allowed_operation_keys JSON NULL,
  planner_response JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_request_plans_gpt (gpt_key, created_at),
  INDEX idx_ai_request_plans_intent (detected_intent_key, created_at)
);
```

---

### 7.9 `ai_tool_call_logs`

Audit every Custom GPT call.

```sql
CREATE TABLE ai_tool_call_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NULL,
  action_name VARCHAR(160) NOT NULL,
  operation_key VARCHAR(160) NULL,
  request_payload JSON NULL,
  response_payload JSON NULL,
  status_code INT NOT NULL DEFAULT 200,
  error_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_tool_logs_request (request_id),
  INDEX idx_ai_tool_logs_action (action_name, created_at)
);
```

---

### 7.10 `ai_feedback`

Optional, but useful for improving routing and context selection.

```sql
CREATE TABLE ai_feedback (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NULL,
  feedback_type ENUM('good','bad','bug','missing_context','wrong_tool','style_issue','other') NOT NULL,
  message TEXT NULL,
  payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_feedback_request (request_id),
  INDEX idx_ai_feedback_type (feedback_type, created_at)
);
```

---

## 8. Endpoint Contracts

All endpoints must return this envelope:

```json
{
  "ok": true,
  "request_id": "uuid-here",
  "data": {},
  "errors": [],
  "meta": {
    "runtime_version": "v1.0.0"
  }
}
```

Errors:

```json
{
  "ok": false,
  "request_id": "uuid-here",
  "data": null,
  "errors": [
    {
      "code": "MISSING_SCENE_ID",
      "message": "A scene_id is required for this context pack.",
      "recoverable": true
    }
  ],
  "meta": {
    "runtime_version": "v1.0.0"
  }
}
```

---

## 9. Actions / Endpoints to Implement

### 9.1 `GET /api/gpt-v2/health.php`

Purpose: Let the GPT test connectivity.

Response:

```json
{
  "ok": true,
  "data": {
    "status": "healthy",
    "runtime_version": "v1.0.0"
  }
}
```

---

### 9.2 `GET /api/gpt-v2/manifest.php`

OpenAPI `operationId`: `getRuntimeManifest`

Purpose: Return the active GPT runtime manifest.

Call when:

- A new conversation begins.
- The GPT is unsure which tool/module exists.
- A planner/context call returns `MANIFEST_STALE`.
- The GPT has not loaded a manifest in the current conversation.

Response data:

```json
{
  "gpt_key": "custom_gpt_v2",
  "manifest_version": "2026-06-16.1",
  "profile": {
    "name": "Custom GPT v2 Modular Runtime"
  },
  "global_instruction_keys": [
    "global.runtime.rules"
  ],
  "modules": [
    {
      "module_key": "dialogue",
      "name": "Dialogue",
      "description": "Dialogue generation, revision, retrieval, and saving.",
      "operations": [
        {
          "operation_key": "dialogue.save",
          "description": "Save approved dialogue to the site.",
          "when_to_use": "Use only when the user asks to save or update dialogue.",
          "confirmation_policy": "before_write"
        }
      ]
    }
  ],
  "intent_hints": [
    {
      "intent_key": "dialogue.generate",
      "when_to_use": "Use when the user asks to write or revise dialogue.",
      "required_context_bundle_key": "dialogue.generation.context"
    }
  ]
}
```

---

### 9.3 `POST /api/gpt-v2/plan.php`

OpenAPI `operationId`: `planRequest`

Purpose: Server-side planner that tells the GPT exactly what it needs.

Request:

```json
{
  "gpt_key": "custom_gpt_v2",
  "user_request": "Write dialogue for scene 2 between Celeste and Mara.",
  "conversation_summary": "Optional short summary of current conversation.",
  "known_selectors": {
    "scene_id": 2,
    "characters": ["Celeste", "Mara"]
  }
}
```

Response:

```json
{
  "ok": true,
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "data": {
    "intent_key": "dialogue.generate",
    "confidence": 0.91,
    "required_instruction_keys": [
      "global.runtime.rules",
      "writing.dialogue.core",
      "format.script.dialogue"
    ],
    "required_context_bundle_key": "dialogue.generation.context",
    "extracted_selectors": {
      "scene_id": 2,
      "characters": ["Celeste", "Mara"]
    },
    "missing_required_selectors": [],
    "allowed_operation_keys": [
      "scene.lookup",
      "character.voice.lookup",
      "dialogue.save"
    ],
    "next_action": "getContextPack",
    "notes_for_gpt": "Fetch the context pack before writing dialogue. Do not fetch broad canon."
  }
}
```

Failure example:

```json
{
  "ok": false,
  "errors": [
    {
      "code": "MISSING_SELECTOR",
      "message": "The request appears to require a scene, but no scene_id or scene title was detected.",
      "recoverable": true
    }
  ]
}
```

In recoverable cases, the GPT should ask the user for the missing selector instead of fetching broad data.

---

### 9.4 `POST /api/gpt-v2/context.php`

OpenAPI `operationId`: `getContextPack`

Purpose: Return the exact instructions and data needed for a planned task.

Request:

```json
{
  "gpt_key": "custom_gpt_v2",
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "intent_key": "dialogue.generate",
  "context_bundle_key": "dialogue.generation.context",
  "selectors": {
    "scene_id": 2,
    "characters": ["Celeste", "Mara"]
  },
  "max_tokens": 3500
}
```

Response:

```json
{
  "ok": true,
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "data": {
    "intent_key": "dialogue.generate",
    "context_bundle_key": "dialogue.generation.context",
    "instructions": [
      {
        "instruction_key": "writing.dialogue.core",
        "priority": 20,
        "body": "When writing dialogue, prioritize character-specific voice..."
      }
    ],
    "context": {
      "scene": {
        "id": 2,
        "title": "Scene title here",
        "brief": "Short scene brief here."
      },
      "characters": [
        {
          "name": "Celeste",
          "voice": "Concise voice sheet only."
        },
        {
          "name": "Mara",
          "voice": "Concise voice sheet only."
        }
      ],
      "continuity": [
        "Only continuity facts required for this scene."
      ]
    },
    "excluded": [
      "deep_canon",
      "unrelated_scenes",
      "archived_notes"
    ],
    "usage_guidance": "Write from this context only. If more facts are needed, ask or request a narrower context pack."
  }
}
```

---

### 9.5 `POST /api/gpt-v2/execute.php`

OpenAPI `operationId`: `executeOperation`

Purpose: Execute a registered operation from `ai_operations`.

This is the modular action router. It must validate:

1. `operation_key` exists.
2. Operation is active.
3. Payload matches `argument_schema`.
4. User/request is allowed to perform it.
5. Confirmation policy is satisfied for writes/destructive actions.
6. The operation handler is allowlisted server-side.

Request:

```json
{
  "gpt_key": "custom_gpt_v2",
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "operation_key": "dialogue.save",
  "confirmed": true,
  "payload": {
    "scene_id": 2,
    "title": "Celeste and Mara exchange",
    "dialogue_text": "CELESTE: ...",
    "notes": "Generated by Custom GPT v2."
  }
}
```

Response:

```json
{
  "ok": true,
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "data": {
    "operation_key": "dialogue.save",
    "saved": true,
    "record_id": 1234
  }
}
```

If confirmation is required:

```json
{
  "ok": false,
  "errors": [
    {
      "code": "CONFIRMATION_REQUIRED",
      "message": "This operation writes to the site. Ask the user to confirm before calling again with confirmed=true.",
      "recoverable": true
    }
  ]
}
```

---

### 9.6 `POST /api/gpt-v2/feedback.php`

OpenAPI `operationId`: `recordFeedback`

Purpose: Let the GPT or admin UI record missing context, wrong tool choice, style failure, or routing bug.

Request:

```json
{
  "request_id": "c760d658-a8e6-4fd9-8c08-0be3387fd503",
  "feedback_type": "missing_context",
  "message": "Scene context did not include the required relationship state.",
  "payload": {
    "intent_key": "dialogue.generate",
    "scene_id": 2
  }
}
```

---

## 10. OpenAPI Action Schema Requirements

Create `/custom-gpt-v2/openapi.actions.yaml`.

Use `operationId` values that are clear and stable:

- `healthCheck`
- `getRuntimeManifest`
- `planRequest`
- `getContextPack`
- `executeOperation`
- `recordFeedback`

Authentication:

- Use API key authentication.
- Prefer custom header: `X-GPT-V2-Key`.
- The key must be separate from any old Custom GPT key.

Do not expose:

- Raw SQL execution.
- Generic table dumping.
- Old GPT endpoints.
- Destructive operations without confirmation.

---

## 11. Static Custom GPT Builder Instructions

Create `/custom-gpt-v2/gpt-builder-instructions.md` with this content:

```markdown
# Custom GPT v2 Static Instructions

You are connected only to the new modular GPT v2 runtime for the PHP site.

## Runtime source

Use only the `/api/gpt-v2/` actions for site data, project instructions, writing rules, scene context, character context, saved dialogue, and database-backed facts.

Do not use or assume any old Custom GPT actions, old PHP endpoints, old action names, or previous schemas.

## Required workflow

For any site-specific request, writing request, dialogue request, scene request, character request, save/update request, or instruction-sensitive request:

1. Call `getRuntimeManifest` if a fresh manifest is not already available in this conversation.
2. Call `planRequest` with the user's request and any known selectors.
3. Follow the planner response exactly.
4. If the planner requires context, call `getContextPack` before answering.
5. Use only the returned runtime instructions and context pack for project-specific facts.
6. If required selectors are missing, ask the user for the missing selector instead of fetching broad canon.
7. If the user asks to save, update, or commit data, use `executeOperation` only when the planner allows the operation.
8. For writes, respect the returned confirmation policy.

## Dialogue generation rule

When the user asks for dialogue, scene writing, rewrites, character exchanges, or script text, automatically fetch the context pack for `dialogue.generate`. The context pack must include current writing instructions, output format rules, scene-specific context, character voice context, and required continuity. Do not ask the user to restate writing instructions unless the context pack is missing or ambiguous.

## Precision rule

Never request broad canon, full project exports, unrelated scenes, or all character data unless the user explicitly asks for broad context and the planner allows it.

## Data integrity rule

Never invent database records, scene facts, character facts, saved content, or project rules. If context is missing, call the correct action or ask for the missing selector.

## Output rule

Answer directly. Do not expose raw internal JSON unless the user asks for diagnostic details. When using returned context, apply it silently unless citation/debug output is requested.
```

---

## 12. Custom GPT Setup Steps

Create `/custom-gpt-v2/custom-gpt-setup-steps.md` with this content:

```markdown
# Custom GPT v2 Setup Steps

1. Open ChatGPT.
2. Go to Explore GPTs.
3. Select Create.
4. Open the Configure tab.
5. Name the GPT: `Custom GPT v2 Modular Runtime`.
6. Description: `A modular GPT connected to the PHP site through dynamic runtime instructions and surgical context retrieval.`
7. Paste the contents of `/custom-gpt-v2/gpt-builder-instructions.md` into Instructions.
8. Do not attach old Knowledge files from the previous GPT.
9. Do not attach old Actions from the previous GPT.
10. Capabilities:
    - Enable only what is needed.
    - For database-backed site work, Actions are required.
    - Do not enable Apps because Custom GPTs use either Apps or Actions, not both.
11. Actions:
    - Add a new action.
    - Import `/custom-gpt-v2/openapi.actions.yaml`.
    - Set authentication to API key.
    - Header name: `X-GPT-V2-Key`.
    - Value: use the new v2 secret only.
12. Test in Preview:
    - `Check runtime health.`
    - `What runtime modules are available?`
    - `Write dialogue for scene 2.`
    - `Save this dialogue.`
13. Verify server logs in `ai_tool_call_logs`.
14. Save the GPT.
15. Keep this GPT private until all tests pass.
```

---

## 13. Planner Behavior

`PlannerService` must be server-side. Do not rely only on the GPT to decide what context is needed.

### Planner Input

- `user_request`
- `conversation_summary`
- `known_selectors`
- active `ai_intent_rules`
- active `ai_operations`
- active `ai_context_bundles`

### Planner Output

- `intent_key`
- `confidence`
- `required_instruction_keys`
- `required_context_bundle_key`
- `extracted_selectors`
- `missing_required_selectors`
- `allowed_operation_keys`
- `next_action`
- `notes_for_gpt`

### Intent Matching

Start simple. Use deterministic matching first:

1. Match explicit keywords and phrases from `ai_intent_rules.example_phrases`.
2. Match known entities, such as `scene_id`, scene title, character names.
3. Match task verbs, such as write, rewrite, summarize, save, fetch, compare, update.
4. Use priority to break ties.
5. If no confident intent is found, return `intent_key = clarification.required`.

Do not add a vector database until deterministic routing proves insufficient.

---

## 14. Context Resolver Behavior

`ContextResolver` builds a context pack from:

- requested context bundle
- required instruction keys
- selectors
- active effective dates
- token budget
- source priority

### Effective-Date Rules

Instruction and context rows may have:

- `effective_from`
- `effective_to`
- `is_active`
- `version`

Only return rows where:

```sql
is_active = 1
AND (effective_from IS NULL OR effective_from <= NOW())
AND (effective_to IS NULL OR effective_to >= NOW())
```

If multiple active versions match, return the highest version or latest `updated_at`, depending on the configured repository rule. Prefer explicit versioning.

---

## 15. Operation Executor Behavior

`OperationExecutor` executes operations from the registry.

Required checks:

1. Operation exists in `ai_operations`.
2. Operation is active.
3. Handler class is in a hardcoded allowlist.
4. Payload validates against `argument_schema`.
5. Write/destructive confirmation rules are obeyed.
6. Operation is logged before and after execution.
7. Database writes use prepared statements.
8. No operation accepts raw SQL from the GPT.

### Handler Interface

```php
<?php

namespace App\AiRuntime\Contracts;

interface OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array;
}
```

Example handler registration:

```php
$allowedHandlers = [
    'App\\AiRuntime\\Operations\\SceneLookupOperation',
    'App\\AiRuntime\\Operations\\CharacterVoiceLookupOperation',
    'App\\AiRuntime\\Operations\\DialogueSaveOperation',
];
```

---

## 16. Admin UI Requirement

Create a basic admin page for runtime instructions.

Suggested path:

```text
/admin/ai-runtime/instructions.php
```

Minimum features:

- List instructions.
- Create instruction.
- Edit instruction body.
- Set instruction type.
- Set priority.
- Set tags.
- Set `always_include`.
- Set `effective_from` / `effective_to`.
- Activate/deactivate.
- Preview resolved context for a test prompt.

The preview feature is important. It should show:

- detected intent
- selected instruction keys
- selected context bundle
- selected context fragments
- excluded broad context
- estimated token count

---

## 17. Security Requirements

1. Use HTTPS only.
2. Require `X-GPT-V2-Key` on every endpoint.
3. Store API key hash server-side if possible.
4. Do not reuse old GPT API keys.
5. Log every call.
6. Rate-limit by API key/IP.
7. Never expose raw SQL.
8. Never expose generic full-table export actions.
9. Validate JSON payloads.
10. Use prepared SQL statements.
11. Require confirmation for writes.
12. Require stronger confirmation for destructive operations.
13. Keep destructive operations disabled until manually approved.
14. Return minimal error detail to GPT; log full detail server-side.

---

## 18. Feature Addition Workflow

When adding a new feature later, Codex should not edit the Custom GPT unless the stable v2 API surface changes.

### To add a new module

1. Add row to `ai_modules`.
2. Add one or more rows to `ai_operations`.
3. Create a handler class implementing `OperationHandlerInterface`.
4. Add handler class to server-side allowlist.
5. Add or update `ai_intent_rules`.
6. Add or update `ai_context_bundles`.
7. Add or update `ai_instruction_fragments`.
8. Test through `planRequest`, `getContextPack`, and `executeOperation`.
9. No Custom GPT action schema update should be needed unless the action envelope itself changes.

---

## 19. Acceptance Criteria

Codex implementation is complete only when all are true:

- [ ] New files exist under `/custom-gpt-v2/`.
- [ ] New endpoints exist under `/api/gpt-v2/`.
- [ ] Old GPT endpoints are not called or imported.
- [ ] Migration creates all required `ai_*` tables.
- [ ] `getRuntimeManifest` returns active modules, operations, and intent hints.
- [ ] `planRequest` maps a dialogue prompt to `dialogue.generate`.
- [ ] `planRequest` automatically includes `writing.dialogue.core` for dialogue requests.
- [ ] `getContextPack` returns writing instructions for dialogue requests.
- [ ] `getContextPack` returns scene and character data only when selected.
- [ ] Broad canon is excluded by default.
- [ ] `executeOperation` validates `operation_key` and payload schema.
- [ ] Writes require confirmation according to operation policy.
- [ ] All action calls are logged in `ai_tool_call_logs`.
- [ ] Admin UI can edit instructions without changing GPT Builder instructions.
- [ ] Preview tool shows exactly what context will be returned for a test prompt.
- [ ] The Custom GPT Preview can complete these tests:
  - `Check runtime health.`
  - `What modules are available?`
  - `Write dialogue for scene 2.`
  - `Save this dialogue.`

---

## 20. Best Simple Implementation Path

Build in this order:

1. Database migration.
2. API auth and JSON response helpers.
3. `health.php`.
4. `manifest.php`.
5. Seed modules, operations, instructions, and dialogue intent.
6. `plan.php` with deterministic routing.
7. `context.php` with context bundle resolution.
8. `execute.php` with only one safe test operation.
9. `dialogue.save` operation.
10. Admin instruction editor.
11. OpenAPI schema.
12. Custom GPT setup/test.

Do not start with a vector database, embeddings, or complex AI routing. The first version should be deterministic, inspectable, and easy to debug.

---

## 21. Non-Negotiables

- This is a **new GPT v2 system**, not a patch to the old GPT.
- New API namespace only: `/api/gpt-v2/`.
- New action schema only: `/custom-gpt-v2/openapi.actions.yaml`.
- New API key only: `X-GPT-V2-Key`.
- New database tables only: `ai_*` or `gpt2_*`.
- No raw SQL endpoint.
- No full-canon retrieval by default.
- Dialogue requests must automatically pull current writing instructions from the database.
- Feature additions should usually require database/module updates, not Custom GPT rebuilds.
