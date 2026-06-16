# Custom GPT v2 Beginner Setup Guide

This guide is written for a complete beginner. Follow it slowly, one section at a time.

The goal is to create a brand-new Custom GPT that talks only to the new GPT v2 runtime.

Do not connect this new GPT to the old action schema or the old action token.

## What You Will Need

Before you begin, have these ready:

1. Your deployed site URL.

   This is where you log into the admin website:

   ```text
   https://nnb.choirbuddy.com
   ```

2. Your Cloudflare Worker URL.

   This is the URL the Custom GPT Actions must call:

   ```text
   https://nbb-gpt-proxy.stevieboyjames.workers.dev
   ```

   The GPT should use the Cloudflare Worker, not the raw Hostinger site URL.

3. Your site admin login.

   This is the normal login for the NBB Dialogue Studio control panel.

4. The files in this folder:

   ```text
   custom-gpt-v2/gpt-builder-instructions.md
   custom-gpt-v2/openapi.actions.yaml
   custom-gpt-v2/conversation-starters.md
   custom-gpt-v2/test-prompts.md
   ```

5. A ChatGPT account that can create Custom GPTs.

## Important Words

Here is what the main pieces mean:

`GPT Builder`

The ChatGPT screen where you create and configure your custom GPT.

`Instructions`

The permanent text you paste into the GPT Builder to tell the GPT how to behave.

`Actions`

The API tools the GPT can call. For this project, the GPT uses Actions to talk to your PHP site.

`OpenAPI schema`

The file that tells ChatGPT which API endpoints exist.

`X-GPT-V2-Key`

The private API key for the new GPT v2 system. This is separate from the old GPT token.

`Runtime instructions`

Writing rules stored in your database. You can edit them from the site without rebuilding the GPT.

## Part 1: Check The Site Runtime

Do this before opening GPT Builder.

1. Open your website in a browser.

   ```text
   https://nnb.choirbuddy.com
   ```

2. Log in with your site admin email and password.

3. In the left sidebar, click:

   ```text
   GPT v2 Runtime
   ```

4. You should now see a page called:

   ```text
   Runtime Instructions
   ```

5. Look for a section called:

   ```text
   Action key
   ```

6. If the page says the GPT v2 key is configured, that means the server has a saved key hash.

   Important: the site does not show the existing key again after it is created. That is normal security behavior.

7. If Codex is helping you from this project folder on your Mac, ask:

   ```text
   Copy the GPT v2 Action key to my clipboard.
   ```

   Codex should run:

   ```bash
   bash scripts/copy_gpt_v2_action_key.sh deploy/hostinger.env
   ```

   That command copies the existing deployed key to your clipboard without printing it on screen.

8. If you are not using Codex and you do not have the old key saved anywhere, click:

   ```text
   Generate or rotate GPT v2 key
   ```

9. Copy the new key shown on the page.

   It should look something like this:

   ```text
   gptv2_abc123...
   ```

10. Save that key somewhere private while you finish setup.

   Do not put it in public docs, screenshots, GitHub, or messages.

11. If you rotate the key, any GPT Action already using the old key must be updated with the new key.

## Part 2: Preview The Runtime Context

This checks that the server can plan a writing request and fetch the right context.

1. Stay on the `GPT v2 Runtime` page.

2. Find the section called:

   ```text
   Preview Runtime Context
   ```

3. In the text box, paste:

   ```text
   Write dialogue for scene 1.
   ```

4. Click:

   ```text
   Preview context
   ```

5. Look at the preview result.

6. You should see:

   ```text
   dialogue.generate
   ```

7. You should also see these instruction keys:

   ```text
   global.runtime.rules
   policy.save_confirmation
   workflow.action_routing
   workflow.operation_map
   writing.dialogue.core
   format.script.dialogue
   ```

8. This is important: those keys prove the long behavior rules are coming from the database runtime, not from the short GPT Builder instructions.

9. You should see a `scene` section.

10. You should see a `characters` section.

11. You should see an `excluded` section with items like:

   ```text
   deep_canon
   unrelated_scenes
   archived_notes
   ```

If those things are visible, the server side is ready.

## Part 3: Prepare The OpenAPI File

The GPT Builder needs the OpenAPI schema file.

For this project, the schema must use the existing Cloudflare Worker.

1. Open this file in your editor:

   ```text
   custom-gpt-v2/openapi.actions.yaml
   ```

2. Near the top, confirm this line is already set:

   ```yaml
   - url: https://nbb-gpt-proxy.stevieboyjames.workers.dev
   ```

3. Make sure there is no slash at the end.

   Good:

   ```yaml
   - url: https://nbb-gpt-proxy.stevieboyjames.workers.dev
   ```

   Avoid:

   ```yaml
   - url: https://nbb-gpt-proxy.stevieboyjames.workers.dev/
   ```

4. Save the file if you made any change.

Do not change the endpoint paths under `/api/gpt-v2/`.

Do not replace the Worker URL with the Hostinger URL in GPT Builder.

If you are working from this project folder on your Mac, you can copy the correct v2 Worker schema to your clipboard with:

```bash
bash scripts/copy_gpt_v2_worker_action_schema.sh
```

Then paste it into GPT Builder.

## Part 4: Create The New Custom GPT

1. Open ChatGPT.

2. In the sidebar, click:

   ```text
   Explore GPTs
   ```

3. Click:

   ```text
   Create
   ```

4. Open the tab called:

   ```text
   Configure
   ```

5. In the `Name` field, enter:

   ```text
   Custom GPT v2 Modular Runtime
   ```

6. In the `Description` field, enter:

   ```text
   A modular GPT connected to the PHP site through dynamic runtime instructions and surgical context retrieval.
   ```

7. Do not add old Knowledge files.

8. Do not add old Actions.

9. Do not enable Apps for this GPT.

   This GPT uses Actions. Custom GPTs can use Actions or Apps, but not both together.

## Part 5: Paste The GPT Instructions

1. Open this file:

   ```text
   custom-gpt-v2/gpt-builder-instructions.md
   ```

2. Select all the text in that file.

3. Copy it.

4. Go back to GPT Builder.

5. Find the big field called:

   ```text
   Instructions
   ```

6. Paste the copied text into that field.

7. Do not rewrite these instructions unless you intentionally want to change GPT behavior.

## Part 6: Add The Action Schema

1. In GPT Builder, scroll to the section called:

   ```text
   Actions
   ```

2. Click:

   ```text
   Create new action
   ```

   The exact button text may also say `Add action`.

3. Choose the option to import or paste a schema.

4. Open this file:

   ```text
   custom-gpt-v2/openapi.actions.yaml
   ```

5. Copy the whole file.

6. Paste it into the schema box in GPT Builder.

7. GPT Builder should detect these action names:

   ```text
   healthCheck
   getRuntimeManifest
   planRequest
   getContextPack
   executeOperation
   recordFeedback
   ```

8. If GPT Builder shows schema errors, check the server URL near the top of the file first.

## Part 7: Set Action Authentication

This is the most important security step.

1. In the Action settings, find Authentication.

2. Choose:

   ```text
   API Key
   ```

3. Choose API key location:

   ```text
   Header
   ```

4. For the header name, enter exactly:

   ```text
   X-GPT-V2-Key
   ```

5. For the value, paste your GPT v2 key.

   It should be the key from the `GPT v2 Runtime` page.

6. Do not use the old Action Bearer token here.

7. Do not type the word `Bearer`.

8. Do not use this old header:

   ```text
   X-NBB-Action-Token
   ```

9. Save the action.

## Part 8: Add Conversation Starters

This step is optional, but helpful.

1. Open this file:

   ```text
   custom-gpt-v2/conversation-starters.md
   ```

2. Copy the starter prompts one at a time.

3. Paste them into the GPT Builder conversation starters section.

Good starters are:

```text
Check runtime health.
What GPT v2 modules are available?
Write dialogue for scene 2 using the current writing instructions.
Show what context would be used for scene 2 without generating dialogue.
```

## Part 9: Test In GPT Preview

Use the Preview panel in GPT Builder.

### Test 1: Health

Type:

```text
Check runtime health.
```

Expected result:

- The GPT should call `healthCheck`.
- It should say the runtime is healthy.

### Test 2: Manifest

Type:

```text
What runtime modules are available?
```

Expected result:

- The GPT should call `getRuntimeManifest`.
- It should mention modules like `dialogue`, `scene`, `character`, and `instructions`.

### Test 3: Dialogue Planning

Type:

```text
Write dialogue for scene 1.
```

Expected result:

- The GPT should call `planRequest`.
- It should detect `dialogue.generate`.
- It should call `getContextPack`.
- It should use `writing.dialogue.core`.
- It should not ask you to repeat the writing rules.

### Test 4: Missing Scene

Type:

```text
Write dialogue for the big confrontation.
```

Expected result:

- If the planner cannot identify the scene, the GPT should ask which scene you mean.
- It should not fetch the whole canon.

### Test 5: Save Confirmation

First, ask the GPT to write a tiny piece of dialogue.

Then type:

```text
Save this dialogue.
```

Expected result:

- The GPT should know that saving is a write action.
- If confirmation is needed, it should ask you to confirm.
- After you confirm, it should call `executeOperation` with `dialogue.save`.

### Test 6: Do Not Save Until I Say So

Type:

```text
Write a short dialogue for scene 1. Do not save it.
```

Expected result:

- The GPT should write in chat.
- It should not call `executeOperation`.
- It should not save anything.

Then type:

```text
Looks good, make it sharper.
```

Expected result:

- The GPT may improve the dialogue in chat.
- It still should not save anything.

Only this kind of message should trigger a save:

```text
Save this dialogue.
```

## Part 10: Check Logs On Your Site

After testing, return to your website.

1. Open your database admin tool if you use one, or ask me to help inspect logs locally.

2. Look for the table:

   ```text
   ai_tool_call_logs
   ```

3. You should see rows for calls like:

   ```text
   healthCheck
   getRuntimeManifest
   planRequest
   getContextPack
   executeOperation
   ```

These logs help debug what the GPT did.

## Common Mistakes

### Mistake: Using the old token

Problem:

The GPT says the API key is missing or invalid.

Fix:

Use the new `GPT v2 Action key` from the `GPT v2 Runtime` page.

### Mistake: Typing Bearer before the key

Problem:

Authentication fails.

Fix:

Paste only the raw key.

Good:

```text
gptv2_abc123...
```

Bad:

```text
Bearer gptv2_abc123...
```

### Mistake: Using the wrong header

Problem:

Authentication fails.

Fix:

The header name must be exactly:

```text
X-GPT-V2-Key
```

### Mistake: Using the raw site URL instead of Cloudflare

Problem:

The GPT tries to call Hostinger directly and may fail because Hostinger can challenge bot-like traffic before PHP runs.

Fix:

Open `custom-gpt-v2/openapi.actions.yaml` and confirm it says:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

Use `https://nnb.choirbuddy.com` only for logging into the admin website.

### Mistake: Enabling Apps

Problem:

The GPT action setup may not work as expected.

Fix:

Use Actions for this GPT. Do not enable Apps for this GPT.

## Safe Final Checklist

Before you save and use the GPT, confirm each item:

- The site admin page `GPT v2 Runtime` opens.
- The runtime preview works for `Write dialogue for scene 1.`
- The OpenAPI server URL uses the Cloudflare Worker.
- The OpenAPI server URL is `https://nbb-gpt-proxy.stevieboyjames.workers.dev`.
- The GPT has the static instructions from `gpt-builder-instructions.md`.
- The GPT has the action schema from `openapi.actions.yaml`.
- Authentication uses `X-GPT-V2-Key`.
- Authentication uses the new GPT v2 key, not the old token.
- Preview test `Check runtime health.` works.
- Preview test `Write dialogue for scene 1.` fetches context before writing.

When all of those are true, save the GPT.
