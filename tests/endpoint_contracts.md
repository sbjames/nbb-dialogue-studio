# Endpoint Contracts

All endpoints under `/api/` require:

```http
Authorization: Bearer YOUR_ACTION_TOKEN
```

## Read endpoints

- `GET /api/ping.php`
- `GET /api/diagnostics.php`
- `GET /api/get-current-writing-packet.php?mode=thin|normal|deep`
- `GET /api/get-writing-packet.php?scene_id=1&mode=thin|normal|deep`
- `GET /api/get-recipes.php`
- `GET /api/get-recipe.php?recipe_slug=offer-refusal-evidence-trap`
- `GET /api/get-recipe-previews.php?scene_id=1`

## Write endpoints

- `POST /api/save-dialogue-version.php`
- `POST /api/save-recipe-previews.php`
- `POST /api/save-canon-item.php`
- `POST /api/save-text-blob.php`
- `POST /api/save-line-lock.php`
- `POST /api/upsert-character.php`
- `POST /api/upsert-scene.php`
- `POST /api/upsert-recipe.php`

No endpoint accepts raw SQL.
