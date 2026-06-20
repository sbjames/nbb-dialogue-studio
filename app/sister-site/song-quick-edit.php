<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/song-line-renderer.php';

sister_site_require_admin();
Repository::ensureSongTables();

function sister_song_quick_redirect(int $songId, int $sceneId, string $status): void
{
    $query = ['song_id' => $songId];
    if ($sceneId > 0) {
        $query['scene_id'] = $sceneId;
    }
    if ($status !== '') {
        $query['status'] = $status;
    }

    header('Location: song-quick-edit.php?' . http_build_query($query));
    exit;
}

function sister_song_quick_status(string $status): string
{
    return match ($status) {
        'quick_saved' => 'Quick lyric version saved.',
        default => '',
    };
}

function sister_song_quick_version_label_options(array $versions, array $currentVersion): array
{
    $labels = [];
    $currentLabel = trim((string) ($currentVersion['label'] ?? 'Quick lyric edit'));
    $labels[] = $currentLabel !== '' ? $currentLabel : 'Quick lyric edit';
    foreach ($versions as $version) {
        $label = trim((string) ($version['version_label'] ?? $version['label'] ?? ''));
        if ($label !== '' && !in_array($label, $labels, true)) {
            $labels[] = $label;
        }
    }
    if (!in_array('Quick lyric edit', $labels, true)) {
        $labels[] = 'Quick lyric edit';
    }

    return $labels;
}

$songId = (int) ($_GET['song_id'] ?? $_POST['song_id'] ?? 0);
$sceneId = (int) ($_GET['scene_id'] ?? $_POST['scene_id'] ?? 0);
$error = '';
$statusMessage = sister_song_quick_status((string) ($_GET['status'] ?? ''));
$song = null;
$packet = null;
$currentVersion = [];
$currentLines = [];
$versions = [];
$lyricsText = '';
$previewLines = [];
$previewWarnings = [];
$previewHash = '';
$sourceVersionId = 0;

try {
    $song = $songId > 0 ? Repository::findSongBySlugTitleOrId((string) $songId) : null;
    if ($song) {
        $packet = Repository::buildSongPacket((int) $song['id'], 'normal', $sceneId > 0 ? $sceneId : null);
        $currentVersion = is_array($packet['current_version'] ?? null) ? $packet['current_version'] : [];
        $currentLines = is_array($currentVersion['lines'] ?? null) ? $currentVersion['lines'] : [];
        $versions = is_array($packet['versions'] ?? null) ? $packet['versions'] : [];
        $sourceVersionId = (int) ($currentVersion['id'] ?? 0);
        $lyricsText = Repository::songQuickEditTextFromLines($currentLines);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = (string) ($_POST['action'] ?? '');
        $lyricsText = (string) ($_POST['lyrics_text'] ?? '');
        $submittedSourceVersionId = (int) ($_POST['source_version_id'] ?? 0);
        $parsed = Repository::parseSongQuickEditText($lyricsText);
        $parsedLines = is_array($parsed['lines'] ?? null) ? $parsed['lines'] : [];
        $previewWarnings = is_array($parsed['warnings'] ?? null) ? $parsed['warnings'] : [];
        $previewLines = Repository::reconcileSongQuickEditLines($parsedLines, $currentLines);
        $previewHash = Repository::songQuickEditPreviewHash($previewLines, $submittedSourceVersionId);

        if (!$song) {
            throw new RuntimeException('Choose a song before quick editing lyrics.');
        }
        if (!$previewLines) {
            throw new RuntimeException('No lyric lines or markers were found.');
        }

        if ($action === 'save_sister_song_quick_edit') {
            $submittedHash = (string) ($_POST['preview_hash'] ?? '');
            if ($submittedSourceVersionId !== $sourceVersionId) {
                throw new RuntimeException('This song changed after preview. Preview again before saving.');
            }
            if (!hash_equals($previewHash, $submittedHash)) {
                throw new RuntimeException('The lyrics changed after preview. Preview again before saving.');
            }

            Repository::saveSongLyrics(
                (int) $song['id'],
                $previewLines,
                trim((string) ($_POST['version_label'] ?? 'Quick lyric edit')) ?: 'Quick lyric edit',
                'web-ui',
                $sceneId > 0 ? $sceneId : null,
                trim((string) ($_POST['version_notes'] ?? '')) ?: null,
                true,
                'Saved from sister-site quick lyrics editor'
            );
            sister_song_quick_redirect((int) $song['id'], $sceneId, 'quick_saved');
        }
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$backUrl = 'songs.php' . ($songId > 0 ? '?song_id=' . $songId . ($sceneId > 0 ? '&scene_id=' . $sceneId : '') : '');
$setupUrl = 'song_setup.php' . ($songId > 0 ? '?song_id=' . $songId . ($sceneId > 0 ? '&scene_id=' . $sceneId : '') : ($sceneId > 0 ? '?scene_id=' . $sceneId : ''));
$versionLabelOptions = sister_song_quick_version_label_options($versions, $currentVersion);
$selectedVersionLabel = trim((string) ($_POST['version_label'] ?? ($currentVersion['label'] ?? 'Quick lyric edit'))) ?: 'Quick lyric edit';

sister_site_page_start('Quick Lyrics', 'song-quick-edit');
?>
<main class="main sister-site-page song-quick-edit-page">
    <header class="sister-topbar">
        <div>
            <p class="eyebrow">Song lyrics</p>
            <h1>Quick Lyrics</h1>
        </div>
        <nav class="sister-nav sister-icon-nav" aria-label="Quick lyric shortcuts">
            <a href="<?= h($backUrl) ?>" aria-label="Back to song" title="Back to song"><span aria-hidden="true">♪</span><span class="sr-only">Back to song</span></a>
            <a href="<?= h($setupUrl) ?>" aria-label="Song setup" title="Song setup"><span aria-hidden="true">⚙</span><span class="sr-only">Song Setup</span></a>
        </nav>
    </header>

    <?php if ($statusMessage !== ''): ?><div class="notice success"><?= h($statusMessage) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice danger"><?= h($error) ?></div><?php endif; ?>

    <?php if (!$song): ?>
        <section class="panel-card song-card stacked-form">
            <p class="eyebrow">No song selected</p>
            <h2>Choose or create a song before quick editing lyrics.</h2>
            <div class="form-actions">
                <a class="btn primary" href="songs.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Choose song</a>
                <a class="btn" href="song_setup.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Create song</a>
            </div>
        </section>
    <?php else: ?>
        <form method="post" class="song-quick-edit-grid" data-song-quick-edit-form>
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="song_id" value="<?= (int) $song['id'] ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <input type="hidden" name="source_version_id" value="<?= $sourceVersionId ?>">
            <?php if ($previewHash !== ''): ?><input type="hidden" name="preview_hash" value="<?= h($previewHash) ?>"><?php endif; ?>

            <section class="song-card song-quick-editor-card">
                <div class="song-card-heading">
                    <div>
                        <p class="eyebrow">Current song</p>
                        <h2><?= h((string) ($song['title'] ?? 'Untitled song')) ?></h2>
                    </div>
                    <a class="btn ghost" href="<?= h($backUrl) ?>">Back to song</a>
                </div>
                <label class="field song-quick-textarea">Lyrics text
                    <textarea name="lyrics_text" rows="24" spellcheck="false" data-song-quick-textarea placeholder="[Verse 1]&#10;[VICTOR]&#10;There was magic in the air..."><?= h($lyricsText) ?></textarea>
                </label>
                <div class="song-quick-actionbar">
                    <label>Version label
                        <select name="version_label">
                            <?php foreach ($versionLabelOptions as $versionLabel): ?>
                                <option value="<?= h($versionLabel) ?>"<?= $versionLabel === $selectedVersionLabel ? ' selected' : '' ?>><?= h($versionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Version notes<input name="version_notes" value=""></label>
                    <button class="btn secondary" type="submit" name="action" value="preview_sister_song_quick_edit">Preview</button>
                    <?php if ($previewHash !== '' && $previewLines): ?>
                        <button class="btn primary" type="submit" name="action" value="save_sister_song_quick_edit">Save new current version</button>
                    <?php endif; ?>
                </div>
            </section>

            <section class="song-card song-quick-preview-card" data-song-quick-preview-card>
                <div class="song-card-heading">
                    <div>
                        <p class="eyebrow">Pre-save preview</p>
                        <h2>Song-lines view</h2>
                    </div>
                    <?php if ($previewLines): ?><span class="badge"><?= count($previewLines) ?> rows</span><?php endif; ?>
                </div>

                <?php if ($previewWarnings): ?>
                    <div class="notice warning">
                        <?php foreach ($previewWarnings as $warning): ?>
                            <p><?= h((string) $warning) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($previewLines): ?>
                    <?php sister_song_render_preview_lines($previewLines); ?>
                <?php else: ?>
                    <p class="empty-state">Preview the lyrics before saving a new current version.</p>
                <?php endif; ?>
            </section>
        </form>
    <?php endif; ?>
</main>
<?php sister_site_page_end(); ?>
