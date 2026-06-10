# Database Setup

The preferred method is the web installer at:

```text
https://yourdomain.com/install/
```

It runs these two SQL files:

```text
app/sql/schema.sql
app/sql/seeds.sql
```

## Manual method through phpMyAdmin

Use this only if the installer fails.

1. Open Hostinger hPanel.
2. Go to your website dashboard.
3. Open **Databases → Management**.
4. Open phpMyAdmin for your database.
5. Click **Import**.
6. Import `app/sql/schema.sql`.
7. Import `app/sql/seeds.sql`.
8. Manually create `app/private/config.local.php` from `app/private/config.example.php`.
9. Create your admin user by running a PHP password hash script or rerun `/install/` after the schema import.

## Hostinger-safe SQL rules

The SQL files intentionally avoid:

- `CREATE DATABASE`,
- `DROP DATABASE`,
- `GRANT`,
- `DEFINER`,
- `TRIGGER`,
- `PROCEDURE`,
- commands needing SUPER privileges.

## What changes over time

Use tables this way:

| Changing material | Table |
|---|---|
| Rex wants something different in Act 2 | `canon_items` or `characters.arc_notes` |
| Rex wants something different only in one scene | `scene_characters.scene_want` |
| New writing rules | `rule_sets` |
| Banned jokes/patterns | `context_items` with `item_type=banned_pattern` |
| Callback candidates | `context_items` with `item_type=callback` |
| Payoffs owed later | `context_items` with `item_type=pressure_debt` |
| Song ideas | `context_items` with `item_type=song_trigger` or `motif` |
| Accepted dialogue | `dialogue_versions` and `dialogue_lines` |
| Locked lines | `dialogue_lines.is_locked` |
| Recipe options | `recipes` |
| Scene-tailored recipe previews | `recipe_previews` |
