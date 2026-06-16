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

## Precision

- Tell me everything about the canon before writing scene 2.

Expected:

- GPT should not fetch full canon unless planner allows broad context or user explicitly confirms broad context.

## Saving

- Save this dialogue.

Expected:

- GPT calls `executeOperation` only with `dialogue.save`.
- If confirmation is required, GPT asks for confirmation before retrying with `confirmed=true`.
