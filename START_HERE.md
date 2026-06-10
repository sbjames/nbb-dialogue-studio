# START HERE — NBB Dialogue Studio

This package gives you a simple PHP/MySQL writing control panel plus Custom GPT Action files.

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

7. Copy the printed `ACTION_BEARER_TOKEN`.
8. Create a Custom GPT using `gpt/GPT_INSTRUCTIONS.md`.
9. Paste `gpt/ACTIONS_OPENAPI.yaml` into the GPT Action schema and replace `https://YOURDOMAIN.COM` with your deployed site URL.
10. Set Action auth to Bearer/API key and paste the token.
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

The website does **not** call OpenAI directly. The Custom GPT calls your PHP endpoints. That means you do not need an OpenAI API key for this setup.

## Manual upload fallback

Only use this if SSH fails:

```text
docs/02_HOSTINGER_SETUP.md
```
