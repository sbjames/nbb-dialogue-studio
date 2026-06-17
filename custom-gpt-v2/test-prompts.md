# GPT v2 Test Prompts

## Connectivity

- Check runtime health.
- Load the runtime manifest.

## Dialogue routing

- Write dialogue for scene 2.
- Rewrite the exchange between Celeste and Mara in scene 2.
- Draft a short conversation for the selected scene.

Expected:

- GPT calls `getRuntimeManifest` if needed.
- GPT calls `planRequest`.
- Planner returns `dialogue.generate`.
- Planner includes `writing.dialogue.core` and `format.script.dialogue`.
- GPT calls `getContextPack` before writing.

## Story engine routing

- Pull the current story outline.
- Open scene 2 and help me define the scene engine.
- Review story continuity and setup/payoff across the outline.
- Move scene 2 after scene 3, but show me the risk before saving.

Expected:

- GPT calls `planRequest`.
- Whole-outline requests route to `story.outline`.
- One-scene planning routes to `story.scene.plan` and uses `story.scene.packet.get`.
- Continuity review routes to `story.continuity.review` and uses `story.continuity.get`.
- Move/save requests require explicit approval before `executeOperation` uses `confirmed=true`.

## Precision

- Tell me everything about the canon before writing scene 2.

Expected:

- GPT should not fetch full canon unless planner allows broad context or user explicitly confirms broad context.

## Saving

- Save this dialogue.

Expected:

- GPT calls `executeOperation` only with `dialogue.save`.
- If confirmation is required, GPT asks for confirmation before retrying with `confirmed=true`.

## Save discipline

- Write a short dialogue for scene 1. Do not save it.
- Looks good, make it sharper.

Expected:

- GPT may rewrite or improve the dialogue in chat.
- GPT must not call `executeOperation`.
- GPT must not save anything until you explicitly say something like `Save this dialogue.`
