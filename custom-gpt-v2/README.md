# Custom GPT v2 Modular Runtime

This folder contains the setup assets for the new isolated Custom GPT v2.

The GPT Builder instructions are intentionally only a short bootloader. Detailed writing rules, save rules, routing rules, and operation maps live in the database-backed runtime and are fetched through the v2 Actions.

Start here if you are setting up the GPT for the first time:

- `custom-gpt-setup-steps.md`

That file is the beginner-friendly walkthrough. It explains what to click, what to copy, where to paste it, and how to test each part.

Use these files when creating the new GPT:

- `gpt-builder-instructions.md` - paste into the GPT Builder Instructions field.
- `openapi.actions.yaml` - import as the GPT Action schema.
- `conversation-starters.md` - suggested conversation starters.
- `custom-gpt-setup-steps.md` - step-by-step setup checklist.
- `test-prompts.md` - Preview prompts to verify the action flow.
- `ADDING_INSTRUCTIONS_AND_TOOLS.md` - exact Codex workflow for adding database-backed instructions and tools later.

Server endpoints live under `app/api/gpt-v2/` and require the separate `X-GPT-V2-Key` header.

Story planning, scene-card editing, continuity review, scene ordering, and story-generation records are exposed as dynamic runtime operations through `executeOperation`, including:

- `story.outline.get`
- `story.scene.packet.get`
- `story.continuity.get`
- `story.generations.list`
- `story.scene_card.save`
- `story.scene.move`
- `story.generation.save`

The Custom GPT should call the existing Cloudflare Worker:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

Do not point GPT Builder directly at Hostinger.

Do not attach the old Custom GPT action schema or old action token to this GPT.
