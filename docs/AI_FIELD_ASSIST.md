# AI Field Assist

AI Field Assist is an authenticated internal authoring tool. It does not change the legacy Custom GPT Action contracts.

## Architecture

- Field behavior is code-owned in `app/src/AiAssist/FieldRegistry.php`.
- Context variables are registered PHP resolvers in `app/src/AiAssist/ContextRegistry.php`.
- Prompt/version/preset/provider/run storage is created by `app/src/AiAssist/Database.php` and mirrored in `app/sql/schema.sql`.
- Prompt compilation is single-pass in `PromptCompiler.php`; context values containing `{{placeholder}}` remain literal.
- Provider execution goes through `Providers/ProviderInterface.php` with mock and OpenAI-compatible adapters.
- The main UI renders one modal and uses `app/assets/js/app.js` to bootstrap, compile, generate, apply-to-DOM, and record decisions.
- Main Studio authoring forms also expose `AI Generate section` controls when a character, scene, exchange, recipe, or dialogue section contains multiple registered fields.
- The sister-site UI reuses the same single-field modal, adds section-level batch controls in `app/sister-site/assets/js/sister-site.js`, and keeps script-page AI controls hidden in existing line/exchange toolbars until hover or focus.
- Prompt template editing is exposed from the modal toolbar as a reusable editor, backed by `app/api/ai-assist/manage-prompt.php`.
- Management readback is at `app/admin/ai-assist.php`.

## Registering A Field

Add a definition to `FieldRegistry::definitions()` with a stable `field_key`, label, entity type, supported output modes, allowed context keys, default context preset, and max output length. Then add a visible `ai_assist_button()` beside the authoring input/textarea and include safe entity/parent metadata.

## Adding Context

Add the variable key to `ContextRegistry::keys()`, implement a resolver branch in `resolve()`, and add it to allowed field definitions and any seeded preset items. Resolver options must be clamped server-side.

## Prompts And Versions

Seed prompts live in `Database::seedPrompts()`. UI edits can be saved as a new immutable prompt version from the AI Assist modal. The previous version remains selectable and stored runs keep compiled-message snapshots.

The prompt-template editor can:

- create a prompt linked to the active field,
- edit prompt name, description, and output mode,
- save a new immutable version,
- choose which version is active for that prompt,
- mark a prompt as the field default,
- delete prompts or versions by archiving them.

Deletes are soft deletes. Prompt rows, versions, compiled run snapshots, and run history remain available for audit and foreign-key integrity; archived prompts/versions are hidden from normal selectors.

## Providers

Provider profiles store endpoint, model, execution mode, and `secret_ref`, never raw secrets.

Server-side OpenAI-compatible profiles read secrets from environment/config by `secret_ref`, such as `AI_ASSIST_OPENAI_API_KEY`.

The modal has a per-run model selector next to the provider selector. It defaults to the provider profile model, discovers `/models` for loopback LM Studio profiles when CORS is enabled, and stores the selected model in the run request snapshot without mutating the saved provider profile.

The modal also has a context-variable checklist. It defaults from the chosen preset, but a run may include or exclude individual code-registered variables. The browser sends only variable keys; PHP validates them against the field definition and resolves the values server-side.

Generated result cards show the current field snapshot beside the candidate result, then expose replace, append, prepend, copy, reject, and regenerate actions. Applying a result changes only the DOM field; the surrounding form remains responsible for persistence.

Section-level controls such as `AI Generate section` group registered fields inside main Studio forms and sister-site scene setup sections/character cards. On the sister-site script page, line-level AI lives in the hidden line action strip next to the speaker selector, and exchange-level section AI lives in the exchange control row rather than the script body. A batch run still generates one auditable AI Assist run per field, records the replace decision, applies text only to the DOM, and relies on the existing page save/reload flow for persistence.

Browser-local LM Studio defaults to:

```text
http://127.0.0.1:1234/v1
qwen3.5-9b-uncensored-hauhaucs-aggressive
```

For LM Studio smoke testing, start the local server, load that model, enable CORS, then use the browser-local provider in the modal. Deterministic tests use a CORS stub instead of requiring a real model.

## Test Commands

```bash
bash scripts/test_ai_assist.sh
bash scripts/test_all.sh
npm run test:playwright -- --grep "AI Assist"
```

## Troubleshooting

- `Authentication required`: log into the app first.
- `Invalid CSRF token`: reload the page and retry.
- `Required context is missing`: select a context preset compatible with the field and entity.
- `LM Studio unavailable or CORS blocked`: start LM Studio server, load the configured model, and enable CORS.
- `Provider HTTP 401/403`: check the server-side `secret_ref` environment variable.
- `Expected exactly 3 alternatives`: the alternatives prompt/provider response did not meet the output contract.

## Privacy And Retention

Run history stores field snapshots, compiled messages, context snapshots, normalized provider metadata, and result text. Provider secrets, Authorization headers, cookies, and tokens are scrubbed and are not sent to JavaScript for server-side providers. Retention is managed by database history cleanup; deleting run rows does not delete prompt versions.
