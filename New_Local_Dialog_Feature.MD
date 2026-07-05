Goal: build a new additive Dialogue Generator feature in sbjames/nbb-dialogue-studio for generating full dialogue with a local LLM, using A/B/C/D speakers, searchable stackable context, saved context templates, exchange-plan adaptation, prompt management, and lockable generated lines.

Handoff Packet: Local LLM Dialogue Generator Feature

1. Repo Inspection Summary

Repository:

sbjames/nbb-dialogue-studio

Repo facts:

* Private repo.
* Default branch: codex/help.
* The project is a PHP/MySQL control panel for a Custom GPT-powered musical writing workflow.
* The app stores scenes, characters, recipes, rules, dialogue, locks, and GPT workflow data.
* Existing repo structure includes app/, app/sql/, gpt/, docs/, cursor/, scripts/, tests/, and cloudflare/.
* Local development already exists and runs a PHP app plus project-local MySQL.
* Local dev starts with scripts/local_start.sh, app URL http://127.0.0.1:47071, and local login admin / admin123.
* Local database is nbb_dialogue_local on 127.0.0.1:47072.

Important inspection limitation:

* GitHub code search is not indexed for this repo.
* Use direct file inspection only.
* Do not broadly crawl the repo.
* No code should be written yet.

⸻

2. Relevant Repo Tree, Kept Small

Only inspect this small tree first:

nbb-dialogue-studio/
├── README.md
├── app/
│   ├── index.php                         # likely route/front controller if present
│   ├── api/                              # likely API handlers if present
│   ├── includes/                         # likely shared DB/auth/helpers if present
│   ├── pages/                            # likely page views if present
│   ├── assets/                           # likely JS/CSS if present
│   └── sql/                              # schema and migrations
├── docs/
│   └── 09_LOCAL_DEV.md
└── gpt/
    └── ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml

If these exact paths differ, find the equivalent files only. Do not inspect unrelated folders.

⸻

3. What Should Change

Add a new feature/page:

Dialogue Generator

Suggested route/name:

/dialogue-generator.php

or the app’s existing route convention.

This feature must be additive. Do not break the existing dialogue workflow.

The page must allow the user to generate full dialogue through a local LLM using:

* selected project/script/scene
* up to four speaker slots: A, B, C, D
* selected exchange recipe
* free-text exchange plan
* dynamic searchable context stack
* saved context templates
* editable prompt templates
* single-exchange generation
* multi-exchange generation
* lockable line cards
* regeneration that preserves locked lines
* save/accept final dialogue

⸻

4. Feature Scope

4.1 Main Page

Create a new page for local LLM dialogue generation.

The page should have these sections:

1. Scene / Script
2. Characters
3. Exchange Recipe
4. Prompt Template
5. Dynamic Context Builder
6. Exchange Plan
7. Generation Mode
8. Generated Dialogue
9. Local LLM Settings / Connection
10. Prompt Templates
11. Context Templates
12. Generation History

⸻

5. Section Requirements

5.1 Scene / Script Selector

User must select the working target:

* Project
* Script
* Act
* Scene
* Optional beat / moment

Use existing tables if available.

Do not invent a parallel scene system unless the existing one cannot support this.

⸻

5.2 Characters: A/B/C/D Speaker Slots

Replace any simple two-character selector with speaker slots.

Required:

Speaker A
Speaker B
Speaker C
Speaker D

Rules:

* Speaker A required.
* Speaker B required.
* Speaker C optional.
* Speaker D optional.
* Each slot maps to one character.
* Each slot should allow a role/function note.
* Each slot should have include/exclude toggle.
* Each slot should have voice/context preview.
* Prevent duplicate character selection unless explicitly allowed.

Example:

Speaker A: Victor
Role: pressure / offer / charm
Speaker B: Rex
Role: resistance / refusal / embarrassment
Speaker C: Maya
Role: witness / social pressure
Speaker D: Trent
Role: comic interruption / evidence source

The LLM request must include both:

Speaker A = Victor
Speaker B = Rex
Speaker C = Maya
Speaker D = Trent

and the selected characters’ available voice/context notes.

⸻

5.3 Exchange Recipe Selector

User must select a saved exchange recipe.

Required UI:

* recipe dropdown
* recipe preview
* recipe beat chips
* adaptation notes field
* button: Adapt Recipe To Scene
* button: Use This Recipe
* button: Generate From Recipe

Example recipe:

Pressure → Resistance → Evidence → Escalation → Button

The recipe must be structural guidance, not just context.

⸻

5.4 Prompt Template Manager

Add or extend prompt-template management.

User must be able to:

* create prompt template
* edit prompt template
* delete prompt template
* duplicate prompt template
* set current/default template
* mark prompt type

Prompt types:

system
context_builder
single_exchange
multi_exchange
line_regeneration
exchange_regeneration
recipe_adaptation
plan_adaptation
rewrite
critic

Prompt placeholders:

{{PROJECT_CONTEXT}}
{{SCENE_CONTEXT}}
{{CHARACTER_CONTEXT}}
{{SPEAKER_MAP}}
{{RECIPE}}
{{RAW_EXCHANGE_PLAN}}
{{ADAPTED_EXCHANGE_PLAN}}
{{CONTEXT_STACK}}
{{LOCKED_LINES}}
{{CURRENT_LINES}}
{{USER_NOTES}}
{{OUTPUT_FORMAT}}

⸻

5.5 Dynamic Context Builder

This is a major feature.

The dynamic context panel must be:

* searchable
* filterable
* stackable
* reorderable
* previewable
* saveable as a template

Required search field:

Search context...

Searchable context sources:

* project bible
* world rules
* scene summary
* scene goal
* previous scene summary
* next scene summary
* active characters
* character voice rules
* character relationships
* comedy rules
* taboo/pressure rules
* selected exchange recipe
* existing dialogue lines
* locked dialogue lines only
* recent accepted dialogue
* user notes
* prompt fragments
* forbidden patterns

Active stack UI:

Active Context Stack

Each stacked context item needs:

* title
* context type
* approximate token count
* include/exclude toggle
* preview button
* remove button
* drag handle / reorder control

Example stack:

[World Rule] Clockwork intimacy rules — 412 tokens
[Character Voice] Victor — 690 tokens
[Relationship] Victor / Rex — 301 tokens
[Comedy Rule] Pressure through evidence — 188 tokens
[Scene Goal] Rex resists public appointment — 144 tokens

Add button:

Save Context Template

Saved template fields:

* name
* description
* config JSON / selected blocks
* stack order
* current/default flag

Also add:

Load Context Template
Manage Context Templates
Preview Full Context

Loaded templates must remain editable before generation.

⸻

5.6 Exchange Plan View

Add a new panel/view:

Exchange Plan

This view has a large textarea for a plain-text exchange structure.

Example user input:

A offers B a favor
B refuses too quickly
A requests evidence
B embarrasses A with overwhelming evidence

Required buttons:

Adapt This Plan To Characters
Generate From This Plan
Save As Exchange Recipe
Clear Plan

Adaptation behavior:

When the user clicks Adapt This Plan To Characters, send this to the local LLM:

* raw exchange plan
* selected A/B/C/D speaker map
* selected scene
* active context stack
* current recipe if selected
* user notes

Return an adapted plan.

Example adapted plan:

Victor offers Rex a public favor that sounds generous but traps him.
Rex refuses too quickly, making it clear he is hiding something.
Victor politely asks Rex to prove he is not afraid.
Rex embarrasses Victor by revealing evidence that Victor staged the entire offer.

Rules:

* Raw plan remains editable.
* Adapted plan remains editable.
* If adapted plan exists, generation uses adapted plan.
* If adapted plan is empty, generation uses raw plan.
* User can save either plan as an exchange recipe.

⸻

5.7 Generation Mode

The page must support three planning modes:

1. Generate From Saved Recipe
2. Generate From Exchange Plan
3. Generate From Existing / Locked Lines

Generation modes:

Single Exchange
Multiple Exchanges

Multi-exchange settings:

* number of exchanges
* target length per exchange
* escalate pressure each exchange
* keep same recipe
* allow tactic to shift
* continue from current lines

Switching modes must not erase unsaved work.

⸻

5.8 Generated Dialogue Output

Generated dialogue appears as editable line cards or rows.

Each line needs:

* speaker slot
* speaker name
* optional character avatar if existing app supports it
* beat label
* dialogue text
* optional action/stage direction field
* lock toggle
* edit button
* regenerate line button
* delete button
* move up/down buttons
* status label

Statuses:

generated
edited
locked
accepted

Example:

[A] Victor — Pressure / Offer
You don’t have to be brave. You only have to be public.
Status: locked
[B] Rex — Resistance
That is exactly the part I object to.
Status: generated

Locked line rules:

* Locked lines must remain exact.
* Regenerating an exchange must preserve locked lines.
* Regenerating one line must include surrounding lines and locked lines.
* If the LLM violates locked lines, the app should detect this and warn.

⸻

6. Local LLM Integration

Use a local OpenAI-compatible chat endpoint.

Default LM Studio endpoint:

http://127.0.0.1:1234/v1/chat/completions

Configurable settings:

* API base URL
* model name
* temperature
* max tokens
* top_p
* presence penalty
* frequency penalty
* timeout
* streaming on/off

Do not require an OpenAI API key.

Must work with LM Studio running locally.

Add button:

Test LLM Connection

Failure states:

* endpoint unreachable
* model missing
* timeout
* invalid response
* JSON parse failure

⸻

7. Required LLM JSON Output

The LLM must return valid JSON.

Expected format:

{
  "title": "Generated exchange title",
  "mode": "single_exchange",
  "source_mode": "exchange_plan",
  "recipe_id": 1,
  "scene_id": 1,
  "speaker_map": {
    "A": "Victor",
    "B": "Rex",
    "C": "Maya",
    "D": "Trent"
  },
  "lines": [
    {
      "speaker_slot": "A",
      "speaker": "Victor",
      "beat": "offer",
      "text": "Line text here.",
      "action": "",
      "locked": false
    }
  ],
  "notes": "Brief explanation of what changed."
}

App behavior:

* validate JSON
* show parse errors
* show raw response if invalid
* allow retry
* allow manual correction/paste
* do not silently discard failed generations

⸻

8. Prompt Construction Order

Build final LLM prompt in this order:

1. System prompt
2. Current prompt template
3. Project/script rules
4. Speaker map A/B/C/D
5. Dynamic context stack
6. Selected exchange recipe
7. Raw exchange plan
8. Adapted exchange plan
9. Current lines
10. Locked lines
11. User notes
12. Output JSON contract
13. Specific generation instruction

Required generation rule text:

The user may provide an exchange plan written with speaker slots A, B, C, and D.
Resolve each speaker slot into the selected character.
Adapt the plan to the current scene, character tactics, relationship pressure, and selected context.
Preserve the user’s intended beat order unless explicitly told to change it.
Generate dialogue that follows the adapted plan.
Every line must change pressure, status, evidence, tactic, or decision.
Preserve locked lines exactly.

⸻

9. Default NBB Writing Rules

Default prompt templates should include:

- Write playable stage dialogue.
- Every line must change pressure, status, evidence, tactic, or decision.
- Avoid clever filler.
- Avoid polite banter.
- Do not personify inanimate objects.
- Dirty lines are allowed only when earned by pressure, embarrassment, status, or evidence.
- Keep lines short enough for stage rhythm.
- Characters should use different tactics.
- The scene must move forward.
- Avoid generic therapy language.
- Avoid sitcom-style one-liners unless they increase pressure.
- Keep the tone sex-positive, adult, theatrical, comic, and specific.

⸻

10. Likely Files That Matter

Because code search is unavailable, confirm exact names before editing.

Most likely relevant files:

app/index.php
app/api/*
app/includes/*
app/pages/*
app/assets/*
app/sql/*
docs/09_LOCAL_DEV.md
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml

Prioritize finding these equivalents:

route/front-controller file
DB connection helper
auth/session helper
existing dialogue page/view
existing recipes page/view
existing prompts page/view
existing API handler pattern
existing SQL schema/seed file
existing JS file for dynamic UI
existing CSS/theme file

⸻

11. Most Likely Files To Change

Likely changes should be limited to:

app/pages/dialogue-generator.php
app/api/dialogue_generate.php
app/api/dialogue_regenerate_line.php
app/api/dialogue_regenerate_exchange.php
app/api/prompt_templates.php
app/api/context_preview.php
app/api/context_templates.php
app/includes/llm_client.php
app/includes/context_builder.php
app/includes/prompt_builder.php
app/sql/schema.sql
app/assets/dialogue-generator.js
app/assets/dialogue-generator.css

If the app uses different naming, map these to existing conventions.

Do not create a new framework.

Do not add Composer packages unless absolutely necessary.

The README states this project intentionally uses no external PHP packages. Keep that constraint.

⸻

12. Functions / Modules To Look For

Known exact function names are not available from current repo inspection.

The model should look for existing equivalents of:

get_db()
db()
require_login()
current_user()
json_response()
read_json_body()
csrf_check()
get_scene()
get_character()
get_recipe()
save_dialogue_line()

New helper functions likely needed:

build_context_stack()
estimate_tokens()
build_prompt_from_template()
render_prompt_template()
call_local_llm()
validate_generation_json()
preserve_locked_lines()
save_generation()
save_generation_lines()

Do not assume these names exist.

Use existing project naming style.

⸻

13. Database Changes

Add tables only if existing tables do not already cover these concepts.

Likely needed tables:

prompt_templates
generation_context_templates
dialogue_generations
dialogue_generation_lines

Suggested table responsibilities:

prompt_templates

Stores reusable editable prompt templates.

Fields:

id
name
type
body
is_current
is_active
created_at
updated_at

generation_context_templates

Stores saved context stacks.

Fields:

id
name
description
config_json
is_current
created_at
updated_at

dialogue_generations

Stores each LLM request/response.

Fields:

id
scene_id
recipe_id
prompt_template_id
mode
source_mode
request_json
response_json
raw_response
status
created_at

dialogue_generation_lines

Stores generated/editable lines.

Fields:

id
generation_id
line_order
speaker_slot
speaker
beat
text
action
is_locked
is_accepted
created_at
updated_at

⸻

14. What Not To Inspect

To preserve minimal context, do not inspect these unless a direct dependency appears:

cloudflare/
tests/
cursor/
docs/img/
deployment scripts unrelated to local dev
old screenshots/mockups
full GPT OpenAPI schema
all docs files
unrelated pages not connected to dialogue, prompts, recipes, scenes, characters, or DB

Do not inspect media/assets unless the page directly imports them.

Do not inspect every API handler. Inspect one or two representative handlers to copy project conventions.

⸻

15. What Not To Change

Do not change:

existing Custom GPT production flow
Cloudflare Worker proxy
Hostinger deploy scripts
existing dialogue save behavior
existing auth/session model
existing database credentials
existing local dev ports
existing project structure

This feature is local-LLM additive.

It must not require external APIs.

⸻

16. Pitfalls To Avoid

Repo / architecture pitfalls

* Do not introduce a new framework.
* Do not add Composer/npm dependencies unless unavoidable.
* Do not bypass existing auth.
* Do not create a second DB connection pattern.
* Do not hardcode project/scene IDs.
* Do not break existing GPT Actions flow.
* Do not alter Cloudflare Worker behavior.

LLM pitfalls

* Do not assume the local LLM returns valid JSON.
* Do not silently fail on malformed JSON.
* Do not lose raw responses.
* Do not let regeneration overwrite locked lines.
* Do not trust the LLM to preserve locked text; validate after response.
* Do not send huge context blindly.
* Do not hide token/context size from the user.

UI pitfalls

* Do not make context only checkbox-based; it must be searchable and stackable.
* Do not limit characters to only A/B.
* Do not erase raw exchange plan when adapting it.
* Do not erase adapted plan when switching modes.
* Do not make saved context templates destructive.
* Do not make prompt editing require code changes.

Data pitfalls

* Do not overwrite accepted dialogue without explicit action.
* Do not save failed generations as accepted.
* Do not store only final output; store request JSON, response JSON, and raw response.
* Do not create duplicate current prompt templates without handling current/default uniqueness.

⸻

17. Implementation Phases

Phase 1: Minimal working page

Build:

Dialogue Generator page
local LLM settings
A/B/C/D speaker selector
prompt template dropdown
single exchange generation
editable generated line cards
lock toggles
raw response / JSON validation

Phase 2: Context and regeneration

Build:

searchable context builder
active context stack
save/load context templates
regenerate line
regenerate exchange
preserve locked lines validation

Phase 3: Exchange plan and multi-generation

Build:

exchange plan textarea
adapt plan to characters
generate from adapted plan
save plan as recipe
multi-exchange generation
generation history

⸻

18. Acceptance Criteria

Feature is complete when:

1. User can open the Dialogue Generator page.
2. User can select scene/script context.
3. User can assign Speaker A, B, C, and D.
4. Speaker A and B are required.
5. Speaker C and D are optional.
6. User can select a saved exchange recipe.
7. User can write a free-text exchange plan.
8. User can adapt the exchange plan to selected characters.
9. User can search context blocks.
10. User can stack context blocks.
11. User can reorder the active context stack.
12. User can save/load context templates.
13. User can manage prompt templates.
14. User can test local LLM connection.
15. User can generate one exchange.
16. User can generate multiple exchanges.
17. Generated lines appear as editable cards/rows.
18. User can lock lines.
19. Regeneration preserves locked lines exactly.
20. User can regenerate one line.
21. User can accept/save final dialogue.
22. Invalid JSON responses are recoverable.
23. Raw LLM responses are retained.
24. No external AI API is required.
25. Existing dialogue workflow still works.

⸻

19. Testing Instructions For The Editing Model

Before editing:

1. Start local dev with scripts/local_start.sh.
2. Open http://127.0.0.1:47071.
3. Login with local credentials from docs.
4. Identify existing route/page/API conventions.
5. Identify existing DB helper and auth helper.
6. Inspect only the files needed for dialogue, prompts, recipes, scenes, characters, and schema.

Manual tests after implementation:

1. LM Studio connection test succeeds.
2. Single exchange generation returns valid JSON.
3. Invalid JSON displays raw response and parse error.
4. A locked line remains unchanged after regeneration.
5. A/B/C/D speaker mapping appears correctly in generated lines.
6. Context search finds project/scene/character/rule blocks.
7. Context stack can be saved and loaded.
8. Exchange plan adapts to selected characters.
9. Dialogue can generate from adapted plan.
10. Final lines can be accepted/saved.

⸻

20. Final Instruction To Editing Model

Implement the feature with the smallest safe file set.

Do not broadly inspect the repo.

Do not rewrite existing systems.

Follow existing PHP/MySQL style.

Keep the feature additive.

Prefer direct, boring, maintainable PHP over clever abstraction.

No code generation yet until the relevant file set is confirmed.

