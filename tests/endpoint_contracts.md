# Endpoint Contracts

All endpoints under `/api/` require:

```http
Authorization: Bearer YOUR_ACTION_TOKEN
```

## Stability rule

These Custom GPT Actions are stable contracts. Do not change existing endpoint paths, operation IDs, authentication, accepted request fields, response meaning, or writing-packet shape unless the user explicitly asks for a GPT Action contract change.

Internal app features such as history, rollback, UI screens, revision tables, and logging must not block the GPT from reading the same live information through the existing read endpoints.

## Read endpoints

- `GET /api/ping.php`
- `GET /api/diagnostics.php`
- `GET /api/get-current-writing-packet.php?mode=thin|normal|deep`
- `GET /api/get-writing-packet.php?scene_id=1&mode=thin|normal|deep`
- `GET /api/get-exchange-writing-packet.php?exchange_id=1&mode=thin|normal|deep`
- `GET /api/get-exchange-writing-packet.php?scene_id=1&exchange_order=2&mode=thin|normal|deep`
- `GET /api/get-recipes.php`
- `GET /api/get-recipe.php?recipe_slug=offer-refusal-evidence-trap`
- `GET /api/get-recipe-previews.php?scene_id=1`

## Write endpoints

- `POST /api/save-dialogue-version.php`
- `POST /api/save-recipe-previews.php`
- `POST /api/save-scene-exchange-plan.php`
- `POST /api/save-exchange-recipes.php`
- `POST /api/save-exchange-dialogue.php`
- `POST /api/save-exchange-variable.php`
- `POST /api/compile-exchanges-to-dialogue.php`
- `POST /api/save-canon-item.php`
- `POST /api/save-text-blob.php`
- `POST /api/save-line-lock.php`
- `POST /api/upsert-character.php`
- `POST /api/upsert-scene.php`
- `POST /api/upsert-recipe.php`

No endpoint accepts raw SQL.
