# START HERE — NBB Dialogue Studio

This package gives you a simple PHP/MySQL writing control panel plus Custom GPT Action files.

## Local UI development on this Mac

Use this when you want to develop the UI against a local database that mirrors live data.

```bash
scripts/local_start.sh
scripts/local_pull_live_data.sh
```

Open:

```text
http://127.0.0.1:47071
```

Local login:

```text
Username: admin
Password: admin123
```

Full local setup notes are in `docs/09_LOCAL_DEV.md`.

## Preferred install path: SSH deployment

Use this path because you have SSH access and do not want manual uploading.

1. Open `docs/02_HOSTINGER_SSH_DEPLOY.md`.
2. Create or choose a dedicated subdomain, for example `write.yourdomain.com`.
3. Create one MySQL database in Hostinger hPanel.
4. Copy `deploy/hostinger.env.example` to `deploy/hostinger.env`.
5. Fill in SSH, remote webroot, database, and admin-login values.
6. Run:

```bash
bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env
```

For the configured NNB production domain, use the project wrapper:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

7. Confirm the Cloudflare Worker proxy is deployed from `cloudflare/nbb-gpt-proxy-worker.js`.
8. Create a Custom GPT using `gpt/GPT_INSTRUCTIONS.md`.
9. Paste `gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml` into the GPT Action schema.
10. Set Action auth to API key / Custom header:

```text
Header name: X-NBB-Action-Token
API key: NBB Action token
```

Copy the NBB Action token with:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

11. Test with:

```text
Run the action health check.
```

## What you get

- Hostinger-ready PHP app with no Composer, no Node, no build step.
- SSH deployment script with remote backup.
- Remote CLI installer.
- MySQL schema and seed data.
- Website UI for scenes, characters, dialogue, locks, living bible notes, recipes, and rule versions.
- Sister-site musical editor for scene setup, exchange setup, script editing, songs, brainstorming, and prompt building.
- Internal AI Field Assist for field-level and section-level browser UI rewrites, including a prompt template editor with prompt create/delete/default/active-version controls.
- Custom GPT instructions.
- OpenAPI Action schema.
- Cursor agent instructions and test scripts.
- UI mockup images in `docs/img/`.

## Daily writing flow

1. Open the website.
2. Pick the active scene.
3. Open the GPT.
4. Say: `Preview every recipe for the active scene.`
5. Pick a recipe.
6. Say: `Generate full dialogue using Recipe 2.`
7. Say: `Save this as draft_04.`
8. Lock good lines on the website.

## Main assumption

The legacy Custom GPT workflow does **not** require the website to call OpenAI directly. The Custom GPT calls your PHP endpoints, so you do not need an OpenAI API key for the GPT Action setup.

The production GPT call path is:

```text
Custom GPT -> Cloudflare Worker -> Hostinger PHP -> MySQL
```

See `docs/10_CLOUDFLARE_GPT_PROXY.md`.

Separately, authenticated browser users can use AI Field Assist inside the app. That internal tool can run through deterministic mock mode, browser-local LM Studio, or an OpenAI-compatible server profile when configured. It does not change the legacy Custom GPT Action contract.

## Manual upload fallback

Only use this if SSH fails:

```text
docs/02_HOSTINGER_SETUP.md
```
