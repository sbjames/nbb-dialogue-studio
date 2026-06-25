# AI Field Assist Field Inventory

This inventory covers authoring text fields wired to the shared AI Field Assist modal. Technical fields are excluded: passwords, API keys, tokens, slugs, URLs, IDs, numeric/date/select/file inputs, hidden inputs, search/filter inputs, and setup/configuration values.

Sister-site scene setup sections and scene-character cards also expose grouped `AI Generate section` controls when a section contains two or more registered fields. These controls reuse the same field keys below and create separate run-history rows per generated field.

| Surface | Logical field key | Entity identity | Include? | Default prompt | Default context preset | Reason |
|---|---|---|---:|---|---|---|
| Active scene editor summary | `scene.summary` | `scenes.id` | yes | Universal Rewrite | Scene Aware | Creative scene prose. |
| Active scene editor pressure | `scene.pressure` | `scenes.id` | yes | Scene Pressure Refiner | Scene Aware | Core writing pressure text. |
| Active scene editor emotional core | `scene.emotional_core` | `scenes.id` | yes | Universal Rewrite | Scene Aware | Creative scene intent. |
| Active scene editor public witnesses | `scene.public_witnesses` | `scenes.id` | yes | Universal Rewrite | Scene Aware | Creative staging/context prose. |
| Active scene editor exit state | `scene.exit_state` | `scenes.id` | yes | Universal Rewrite | Scene Aware | Creative scene state prose. |
| Active scene editor song trigger | `scene.song_trigger` | `scenes.id` | yes | Universal Rewrite | Scene Aware | Musical/story prose. |
| Exchange plan outline | `exchange.plan_outline` | unsaved exchange shell | yes | Universal Rewrite | Scene Aware | Creative exchange planning prose. |
| Exchange plan notes | `scene.pressure` | active scene | yes | Scene Pressure Refiner | Scene Aware | Macro pressure notes. |
| Exchange fields summary | `exchange.summary` | `scene_exchanges.id` | yes | Universal Rewrite | Exchange Aware | Creative exchange prose. |
| Exchange fields local pressure | `exchange.pressure` | `scene_exchanges.id` | yes | Universal Rewrite | Exchange Aware | Exchange pressure prose. |
| Exchange fields emotional/entry/exit/public/song | `exchange.pressure` | `scene_exchanges.id` | yes | Universal Rewrite | Exchange Aware | Exchange state/pressure prose. |
| Exchange required pivot | `exchange.recipe` | `scene_exchanges.id` | yes | Universal Rewrite | Exchange Aware | Recipe-like pivot prose. |
| Exchange recipe text fields | `exchange.recipe` | `scene_exchanges.id` | yes | Universal Rewrite | Exchange Aware | Micro-recipe authoring prose. |
| Exchange variables value | `note.content` | `exchange_variables.id` or new | yes | Universal Rewrite | Canon Safe | Authoring note text. |
| Exchange dialogue lines | `dialogue.text` | dialogue row plus `exchange_id` | yes | Dialogue Alternatives | Dialogue Nearby | Dialogue line authoring. |
| Exchange recipe template prose | `recipe.content` | template/new | yes | Universal Rewrite | Minimal | Reusable recipe prose. |
| Dialogue paste field | `dialogue.text` | active scene | yes | Dialogue Alternatives | Dialogue Nearby | Draft dialogue text. |
| Dialogue version notes | `note.content` | active scene | yes | Universal Rewrite | Canon Safe | Authoring note text. |
| Scene dialogue line editor | `dialogue.text` | line row plus scene/exchange metadata | yes | Dialogue Alternatives | Dialogue Nearby | Dialogue line authoring. |
| New character core identity | `character.description` | new character | yes | Universal Rewrite | Character Aware | Character description prose. |
| New character current want | `character.want` | new character | yes | Character Want Refiner | Character Aware | Required want-refinement workflow. |
| New character current fear | `character.fear` | new character | yes | Universal Rewrite | Character Aware | Character motivation prose. |
| New character current state | `character.state` | new character | yes | Universal Rewrite | Character Aware | Character state prose. |
| New character arc notes | `character.description` | new character | yes | Universal Rewrite | Character Aware | Character planning prose. |
| New character voice notes | `character.voice` | new character | yes | Universal Rewrite | Canon Safe | Voice/style prose. |
| New character do-not-write | `character.boundaries` | new character | yes | Universal Rewrite | Canon Safe | Safety/continuity prose. |
| Existing character edit fields | matching `character.*` keys | `characters.id` | yes | Field-specific defaults | Character Aware / Canon Safe | Save/reload workflow for existing characters. |
| New scene authoring fields | matching `scene.*` keys | new scene | yes | Field-specific defaults | Scene Aware | Creative scene prose. |
| Scene-character assignment prose | `character.want`, `character.description`, `character.fear`, `character.state` | selected scene/character | yes | Field-specific defaults | Character Aware | Scene-specific character state. |
| Bible context body | `note.content` | `context_items.id` or new | yes | Universal Rewrite | Canon Safe | Living bible prose. |
| Canon value | `canon.content` | `canon_items.id` or new | yes | Universal Rewrite | Canon Safe | Canon prose. |
| Recipe summary/beats/fit/risk | `recipe.content` | `recipes.id` or new | yes | Universal Rewrite | Minimal | Recipe authoring prose. |
| Rule set rules | `rule.content` | `rule_sets.id` or new | yes | Universal Rewrite | Minimal | Writing rule prose. |
| Login username/password | none | login | no | none | none | Authentication/secret field. |
| Scene slug/title/location/evidence/deadline | none | scene | no | none | none | Identifier, short label, or technical/date-like field. |
| Character name/slug/archetype | none | character | no | none | none | Identifier/classification rather than prose body. |
| Base URL/site settings | none | settings | no | none | none | Configuration. |

Included registered logical field keys: 20. Included rendered authoring surfaces: 40+. Exclusions are intentionally not wired at runtime; the backend authorizes only code-registered field keys from `App\AiAssist\FieldRegistry`.
