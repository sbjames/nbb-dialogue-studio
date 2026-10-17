# NBB Dialogue Studio

PHP/MySQL tools for writing a musical: scenes, characters, exchanges, recipes, dialogue, locks, and a living bible. The app includes the main control panel, the sister-site editor, internal AI Assist, and Custom GPT Actions through a Cloudflare Worker.

## Start locally

```bash
bash scripts/local_start.sh
```

Open <http://127.0.0.1:47071>. The default local login is `admin` / `admin123`. MySQL runs on port `47072`.

```bash
bash scripts/local_stop.sh
```

See [local development](docs/09_LOCAL_DEV.md) for database settings and importing live data. Importing live data replaces the local database; it is not required to start the app.

## Verify changes

```bash
bash scripts/test_all.sh
```

This checks PHP and shell syntax, GPT Action contracts, SQL safety, and the PHP test suite. Start the local database first for database-backed tests.

Optional browser tests use Playwright:

```bash
npm ci
npm run test:playwright
```

Node is used only for browser tests. The deployed app requires no Node build, Composer packages, or framework.

## Recover from the source backup

Clone the backed-up branch and follow the local start or Hostinger deployment instructions below. The repository includes application source, schema and migrations, configuration examples, and the browser-test dependency lockfile. Local startup requires PHP and MySQL; see the local development guide for setup.

Live databases, user writing, exports, generated output, uploads, local secrets, and downloaded models are outside this code backup. Restore any required runtime data separately. Recreate private configuration from `app/private/config.example.php` and `deploy/hostinger.env.example`; supply your own database credentials, admin password, Action token, and any provider API keys used by your installation.

## Deploy and configure the GPT

Follow [Hostinger SSH deployment](docs/02_HOSTINGER_SSH_DEPLOY.md) to configure `deploy/hostinger.env` locally. For the configured production domain:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

The production GPT uses `gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml` with API key authentication and the `X-NBB-Action-Token` header. See [Cloudflare GPT setup](docs/10_CLOUDFLARE_GPT_PROXY.md). GPT v2 has its own [setup guide](custom-gpt-v2/custom-gpt-setup-steps.md).

For daily writing: choose the active scene, preview recipes in the GPT, generate dialogue, save accepted output, and lock the lines you want to keep. See [the writing guide](docs/05_HOW_TO_WRITE.md).

## Find the right files

Read [CODE_MAP.md](CODE_MAP.md) before searching and follow [AGENTS.md](AGENTS.md). Sister-site UI work also uses [its scoped rules](app/sister-site/AGENTS.md).

| Path | Purpose |
|---|---|
| `app/` | Deployable PHP app, main UI, APIs, and installer. |
| `app/sister-site/` | Musical editor, dialogue tools, exchanges, songs, and brainstorming. |
| `app/src/` | Shared database access, AI Field Assist, Cluster Assist, and GPT v2 runtime. |
| `app/sql/` | Canonical schema, seeds, and feature migrations. |
| `database/migrations/` | GPT v2 runtime migration, also checked by contract tests. |
| `gpt/`, `custom-gpt-v2/` | Current GPT schemas, instructions, and setup guides. |
| `cloudflare/` | GPT proxy worker. |
| `docs/` | Architecture, setup, feature guides, and troubleshooting. |
| `scripts/`, `tests/` | Development, deployment, cleanup, and verification. |

## Clear generated clutter

Preview removable deployment packages, test reports, and OS metadata:

```bash
bash scripts/clean_local.sh
```

Remove the listed files:

```bash
bash scripts/clean_local.sh --apply
```

The cleanup keeps databases, writing exports, backups, secrets, and installed test tools. Superseded specs, handoffs, and mockups removed from the checkout remain available in Git history.
