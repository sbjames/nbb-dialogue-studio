<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

sister_site_require_admin();
Repository::ensureSongTables();

function sister_song_recipe_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';
$status = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'save_sister_song_recipe_template') {
        Repository::saveSongRecipeTemplate([
            'id' => (int) ($_POST['template_id'] ?? 0),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'label' => trim((string) ($_POST['label'] ?? '')),
            'category' => trim((string) ($_POST['category'] ?? 'musical-theatre')),
            'use_for' => trim((string) ($_POST['use_for'] ?? '')),
            'structure' => trim((string) ($_POST['structure'] ?? '')),
            'beats' => trim((string) ($_POST['beats'] ?? '')),
            'rhyme_guidance' => trim((string) ($_POST['rhyme_guidance'] ?? '')),
            'chord_guidance' => trim((string) ($_POST['chord_guidance'] ?? '')),
            'dramatic_use' => trim((string) ($_POST['dramatic_use'] ?? '')),
            'risk_notes' => trim((string) ($_POST['risk_notes'] ?? '')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ], 'web-ui');
        header('Location: song-recipes.php?status=saved');
        exit;
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$status = (string) ($_GET['status'] ?? '');
$templates = Repository::getSongRecipeTemplates(false);
$selectedId = (int) ($_GET['template_id'] ?? 0);
$selected = null;
foreach ($templates as $template) {
    if ((int) $template['id'] === $selectedId) {
        $selected = $template;
        break;
    }
}
if ($selected === null && $templates) {
    $selected = $templates[0];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Song Recipes | NBB Sister Site</title>
    <link rel="stylesheet" href="assets/css/sister-site.css">
</head>
<body class="sister-site-page song-recipes-page">
<header class="sister-topbar">
    <div>
        <p class="eyebrow">NBB Writing Studio</p>
        <h1>Song Lyric Recipes</h1>
    </div>
    <nav class="sister-nav" aria-label="Sister site navigation">
        <a href="index.php">Dashboard</a>
        <a href="songs.php">Songs</a>
        <a href="song-recipes.php" aria-current="page">Song Recipes</a>
    </nav>
</header>
<main class="sister-shell song-editor-grid" data-recipe-scope="song_recipe_templates">
    <?php if ($status === 'saved'): ?><div class="notice success">Song lyric recipe template saved.</div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice danger"><?= sister_song_recipe_h($error) ?></div><?php endif; ?>
    <aside class="song-library panel-card">
        <div class="panel-heading"><h2>Templates</h2><p>These are separate from scene recipes and exchange recipes.</p></div>
        <div class="song-list">
            <?php foreach ($templates as $template): ?>
            <a class="song-list-item" href="song-recipes.php?template_id=<?= (int) $template['id'] ?>"<?= $selected && (int) $selected['id'] === (int) $template['id'] ? ' aria-current="page"' : '' ?>>
                <strong><?= sister_song_recipe_h($template['title'] ?? '') ?></strong>
                <span><?= sister_song_recipe_h($template['category'] ?? '') ?> · <?= !empty($template['is_active']) ? 'active' : 'inactive' ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </aside>
    <section class="song-main panel-card">
        <div class="panel-heading split-heading">
            <div><p class="eyebrow">GPT editable</p><h2><?= sister_song_recipe_h($selected['title'] ?? 'New recipe template') ?></h2></div>
            <a class="button ghost" href="song-recipes.php?template_id=0">New template</a>
        </div>
        <form method="post" class="song-card stacked-form">
            <input type="hidden" name="action" value="save_sister_song_recipe_template">
            <input type="hidden" name="template_id" value="<?= (int) ($selected['id'] ?? 0) ?>">
            <div class="form-grid two">
                <label>Title<input name="title" required value="<?= sister_song_recipe_h($selected['title'] ?? '') ?>"></label>
                <label>Slug<input name="slug" value="<?= sister_song_recipe_h($selected['slug'] ?? '') ?>"></label>
                <label>Label<input name="label" value="<?= sister_song_recipe_h($selected['label'] ?? '') ?>"></label>
                <label>Category<input name="category" value="<?= sister_song_recipe_h($selected['category'] ?? 'musical-theatre') ?>"></label>
            </div>
            <label>Use for<textarea name="use_for" rows="3"><?= sister_song_recipe_h($selected['use_for'] ?? '') ?></textarea></label>
            <label>Structure<textarea name="structure" rows="5" placeholder="[VERSE 1] Want appears...&#10;[CHORUS] Hook crystallizes..."><?= sister_song_recipe_h($selected['structure'] ?? '') ?></textarea></label>
            <label>Beats<textarea name="beats" rows="5"><?= sister_song_recipe_h($selected['beats'] ?? '') ?></textarea></label>
            <div class="form-grid two">
                <label>Rhyme guidance<textarea name="rhyme_guidance" rows="4"><?= sister_song_recipe_h($selected['rhyme_guidance'] ?? '') ?></textarea></label>
                <label>Chord guidance<textarea name="chord_guidance" rows="4"><?= sister_song_recipe_h($selected['chord_guidance'] ?? '') ?></textarea></label>
                <label>Dramatic use<textarea name="dramatic_use" rows="4"><?= sister_song_recipe_h($selected['dramatic_use'] ?? '') ?></textarea></label>
                <label>Risk notes<textarea name="risk_notes" rows="4"><?= sister_song_recipe_h($selected['risk_notes'] ?? '') ?></textarea></label>
            </div>
            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1"<?= !isset($selected['is_active']) || !empty($selected['is_active']) ? ' checked' : '' ?>> Active</label>
            <button class="button primary" type="submit">Save song recipe template</button>
        </form>
    </section>
</main>
</body>
</html>
