# AI Cluster Assist Integration Map

Prepared: 2026-07-17

## Reused Application Systems

- Dialogue writer: `app/sister-site/dialogue-writer.php` with `assets/js/dialogue-writer.js`.
- Shared assistant UI: `app/sister-site/assets/js/sister-site.js` and the single sister-site stylesheet.
- Internal route convention: authenticated JSON under `app/api/ai-assist/`, with admin session and JSON CSRF validation from `_bootstrap.php`.
- Prompt/provider pipeline: `App\AiAssist\Database`, `PromptRepository`, `PromptCompiler`, `ContextRegistry`, and existing provider profiles.
- Browser-local execution: the existing OpenAI-compatible loopback profile, `/models` discovery, and `/chat/completions` request.
- Scene save: dialogue writer `save_scene_meta`; Cluster Assist only dispatches the normal control events.
- Exchange save: the existing `scheduleMeta`/`save_meta` path reacts to the same input events.

## Field Ownership

| Cluster | Entity | Real fields | Existing persistence |
|---|---|---|---|
| `scene.setup` | selected scene ID | `summary`, `pressure`, `emotional_core`, `public_witnesses`, `evidence_object`, `deadline`, `exit_state`, `song_trigger` | `Save scene fields` -> existing `save_scene_meta` action |
| `exchange.setup` | `dgen_exchange_drafts.id` | `title`, `instructions`, `object_context`, `intent`, `pressure`, `entry_state`, `exit_state`, `stakes`, `outcome` | existing exchange metadata autosave |
| `character.setup` | selected canonical character ID plus parent scene ID | `role_label`, `scene_want`, `tactic`, `leverage_notes`, `risk_notes`, `current_state` | `Save scene fields` -> existing scene-character save path |

The conceptual handoff field `brief` maps to the real scene `summary` control. No new domain column was invented.

Every group is isolated by a nearest `data-ai-cluster-scope`; the same semantic exchange keys on another exchange card cannot be selected accidentally.

## Canonical Context

- Scene: saved scene record and scene characters through `Repository`.
- Exchange draft: the authenticated draft row, scene ownership, speaker map, recipe snapshot, and selected context snapshot.
- Character: canonical character record plus parent-scene character context.
- Current unsaved controls are the target draft and take precedence over saved values in the compiled request.

## Safety Boundary

- `app/config/ai-clusters.php` owns entity types, field allowlists, responsibilities, formats, and limits.
- The request validator rejects unknown/missing fields, invalid modes/entities, overlong values/history, invalid quick-edit targets, and unknown locks.
- The response validator rejects unknown/duplicate/wrong-target proposals, filters locked proposals, removes no-ops, and attaches trusted base values.
- Apply re-reads the real control, requires exact base-value equality, dispatches one `input` and one `change`, and reports `Applied to draft`, never `Saved`.
- No Custom GPT v2 route, public Action schema, authentication behavior, or writing-packet endpoint is part of this feature.
