<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/song-actions.php';

sister_site_require_admin();
Repository::ensureExchangeTables();
Repository::ensureSongTables();

function sister_song_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sister_song_selected(array $row, int $selectedId): string
{
    return (int) ($row['id'] ?? 0) === $selectedId ? ' aria-current="page"' : '';
}

$error = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string) ($_POST['action'] ?? '');
        $songId = (int) ($_POST['song_id'] ?? 0);
        $sceneId = (int) ($_POST['scene_id'] ?? 0);

        if ($action === 'save_sister_song') {
            $songId = Repository::saveSong([
                'id' => $songId ?: null,
                'title' => trim((string) ($_POST['title'] ?? '')),
                'slug' => trim((string) ($_POST['slug'] ?? '')),
                'status' => trim((string) ($_POST['status'] ?? 'draft')),
                'song_type' => trim((string) ($_POST['song_type'] ?? '')),
                'dramatic_function' => trim((string) ($_POST['dramatic_function'] ?? '')),
                'central_want' => trim((string) ($_POST['central_want'] ?? '')),
                'obstacle' => trim((string) ($_POST['obstacle'] ?? '')),
                'turning_point' => trim((string) ($_POST['turning_point'] ?? '')),
                'hook' => trim((string) ($_POST['hook_phrase'] ?? '')),
                'hook_phrase' => trim((string) ($_POST['hook_phrase'] ?? '')),
                'style_notes' => trim((string) ($_POST['musical_style'] ?? '')),
                'musical_style' => trim((string) ($_POST['musical_style'] ?? '')),
                'tempo' => trim((string) ($_POST['tempo_feel'] ?? '')),
                'tempo_feel' => trim((string) ($_POST['tempo_feel'] ?? '')),
                'motif_notes' => trim((string) ($_POST['rhyme_palette'] ?? '')),
                'rhyme_palette' => trim((string) ($_POST['rhyme_palette'] ?? '')),
                'chord_notes' => trim((string) ($_POST['chord_language'] ?? '')),
                'chord_language' => trim((string) ($_POST['chord_language'] ?? '')),
                'per_song_instructions' => trim((string) ($_POST['per_song_instructions'] ?? '')),
                'notes' => trim((string) ($_POST['notes'] ?? '')),
            ], 'web-ui');
            if ($sceneId > 0) {
                Repository::assignSongToScene($songId, $sceneId, [
                    'placement_note' => trim((string) ($_POST['placement_note'] ?? '')),
                    'after_exchange_id' => (int) ($_POST['after_exchange_id'] ?? 0),
                ], 'web-ui');
            }
            sister_song_redirect($songId, $sceneId, 'created');
        }

        if ($action === 'save_sister_song_plan' && $songId > 0) {
            Repository::saveSongPlan($songId, [
                'title' => trim((string) ($_POST['plan_title'] ?? 'Working song plan')),
                'plan_title' => trim((string) ($_POST['plan_title'] ?? 'Working song plan')),
                'brainstorm_notes' => trim((string) ($_POST['brainstorm_notes'] ?? '')),
                'song_moment' => trim((string) ($_POST['song_moment'] ?? '')),
                'section_map' => trim((string) ($_POST['section_map'] ?? '')),
                'structure' => trim((string) ($_POST['section_map'] ?? '')),
                'rhyme_plan' => trim((string) ($_POST['rhyme_plan'] ?? '')),
                'rhyme_strategy' => trim((string) ($_POST['rhyme_plan'] ?? '')),
                'motif_plan' => trim((string) ($_POST['motif_plan'] ?? '')),
                'character_turn' => trim((string) ($_POST['character_turn'] ?? '')),
                'notes' => trim((string) ($_POST['approval_status'] ?? 'draft')),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'plan');
        }

        if ($action === 'save_sister_song_lyrics' && $songId > 0) {
            $lines = [];
            $postedLines = is_array($_POST['lines'] ?? null) ? $_POST['lines'] : [];
            foreach ($postedLines as $index => $line) {
                if (!is_array($line)) {
                    continue;
                }
                $body = trim((string) ($line['body'] ?? $line['lyric_text'] ?? ''));
                $markerText = trim((string) ($line['marker_text'] ?? ''));
                $singer = trim((string) ($line['singer'] ?? ''));
                $rowType = trim((string) ($line['row_type'] ?? 'lyric')) ?: 'lyric';
                if ($body === '' && $markerText === '' && $singer === '') {
                    continue;
                }
                $lines[] = [
                    'line_key' => trim((string) ($line['line_key'] ?? '')),
                    'row_type' => $rowType,
                    'section_label' => trim((string) ($line['section_label'] ?? '')),
                    'singer' => $singer,
                    'chord_text' => trim((string) ($line['chord_text'] ?? '')),
                    'lyric_text' => $body,
                    'marker_text' => $markerText,
                    'sort_order' => $index + 1,
                    'locked' => isset($line['locked']) ? 1 : 0,
                    'alternate_texts' => trim((string) ($line['alternate_texts'] ?? '')),
                ];
                if (trim((string) ($line['alternate_texts'] ?? '')) !== '') {
                    $lines[array_key_last($lines)]['alternate_original_body'] = $body;
                    $lines[array_key_last($lines)]['alternates'] = array_map(
                        static fn(string $text): array => ['alternate_text' => trim($text), 'label' => 'Alternate'],
                        array_values(array_filter(preg_split('/\r?\n/', trim((string) $line['alternate_texts'])) ?: [], static fn(string $text): bool => trim($text) !== ''))
                    );
                }
            }
            $lyricsInput = $lines ?: trim((string) ($_POST['lyrics_text'] ?? ''));
            Repository::saveSongLyrics(
                $songId,
                $lyricsInput,
                trim((string) ($_POST['version_label'] ?? 'Web UI draft')),
                'web-ui',
                $sceneId > 0 ? $sceneId : null,
                trim((string) ($_POST['version_notes'] ?? '')) ?: null,
                true,
                'Saved from sister-site song editor'
            );
            sister_song_redirect($songId, $sceneId, 'lyrics');
        }

        if ($action === 'save_sister_song_alternate' && $songId > 0) {
            Repository::saveSongLineAlternate($songId, trim((string) ($_POST['line_key'] ?? '')), [
                'lyric_text' => trim((string) ($_POST['alternate_text'] ?? '')),
                'alternate_text' => trim((string) ($_POST['alternate_text'] ?? '')),
                'chord_text' => trim((string) ($_POST['alternate_chord_text'] ?? '')),
                'alternate_chord_text' => trim((string) ($_POST['alternate_chord_text'] ?? '')),
                'label' => trim((string) ($_POST['alternate_label'] ?? 'Alternate')),
                'notes' => trim((string) ($_POST['alternate_notes'] ?? '')),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'alternate');
        }

        if ($action === 'save_sister_song_line_lock' && $songId > 0) {
            Repository::setSongLineLockByKey($songId, trim((string) ($_POST['line_key'] ?? '')), isset($_POST['locked']), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'locked');
        }

        if ($action === 'set_sister_song_version_current' && $songId > 0) {
            Repository::setCurrentSongVersion($songId, (int) ($_POST['version_id'] ?? 0), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'version');
        }

        if ($action === 'assign_sister_song_scene' && $songId > 0 && $sceneId > 0) {
            Repository::assignSongToScene($songId, $sceneId, [
                'placement_note' => trim((string) ($_POST['placement_note'] ?? '')),
                'after_exchange_id' => (int) ($_POST['after_exchange_id'] ?? 0),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'assigned');
        }

        if ($action === 'move_sister_song_block') {
            Repository::moveSongBlock((int) ($_POST['song_scene_block_id'] ?? 0), (string) ($_POST['direction'] ?? 'down'), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'moved');
        }

        if ($action === 'upload_sister_song_audio' && $songId > 0) {
            sister_song_upload_files($songId, $_FILES['audio_files'] ?? [], $_POST);
            sister_song_redirect($songId, $sceneId, 'audio_uploaded');
        }

        if ($action === 'update_sister_song_audio' && $songId > 0) {
            Repository::updateSongAudioFile((int) ($_POST['audio_file_id'] ?? 0), [
                'label' => trim((string) ($_POST['audio_label'] ?? '')),
                'notes' => trim((string) ($_POST['audio_notes'] ?? '')),
                'intended_use' => trim((string) ($_POST['audio_intended_use'] ?? '')),
                'sort_order' => (int) ($_POST['audio_sort_order'] ?? 0),
                'is_active' => isset($_POST['audio_is_active']) ? 1 : 0,
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'audio_updated');
        }

        if ($action === 'archive_sister_song_audio' && $songId > 0) {
            Repository::archiveSongAudioFile((int) ($_POST['audio_file_id'] ?? 0), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'audio_archived');
        }
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$songs = [];
$selectedSongId = (int) ($_GET['song_id'] ?? 0);
$sceneId = (int) ($_GET['scene_id'] ?? 0);
$selectedSong = null;
$packet = null;
try {
    $songs = Repository::getAllSongs();
    $selectedSong = $selectedSongId > 0 ? Repository::findSongBySlugTitleOrId((string) $selectedSongId) : ($songs[0] ?? null);
    $packet = $selectedSong ? Repository::buildSongPacket((int) $selectedSong['id'], 'normal', $sceneId > 0 ? $sceneId : null) : null;
} catch (Throwable $exception) {
    $error = trim($error . ' ' . $exception->getMessage());
}
$currentVersion = is_array($packet) ? ($packet['current_version'] ?? []) : [];
$lines = is_array($currentVersion) ? ($currentVersion['lines'] ?? []) : [];
$versions = is_array($packet) ? ($packet['versions'] ?? []) : [];
$plan = is_array($packet) ? ($packet['current_plan'] ?? []) : [];
$audioFiles = is_array($packet) ? ($packet['audio_files'] ?? []) : [];
$statusMessage = sister_song_status((string) ($_GET['status'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Songs | NBB Sister Site</title>
    <link rel="stylesheet" href="assets/css/sister-site.css">
</head>
<body class="sister-site-page song-workspace">
<header class="sister-topbar">
    <div>
        <p class="eyebrow">NBB Writing Studio</p>
        <h1>Songs</h1>
    </div>
    <nav class="sister-nav" aria-label="Sister site navigation">
        <a href="index.php">Dashboard</a>
        <a href="script.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Script</a>
        <a href="songs.php" aria-current="page">Songs</a>
        <a href="song-recipes.php">Song Recipes</a>
    </nav>
</header>
<main class="sister-shell song-editor-grid">
    <?php if ($statusMessage !== ''): ?><div class="notice success"><?= sister_song_h($statusMessage) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice danger"><?= sister_song_h($error) ?></div><?php endif; ?>

    <aside class="song-library panel-card">
        <div class="panel-heading">
            <h2>Song Library</h2>
            <p>Standalone song blocks that can be placed between dialogue exchanges.</p>
        </div>
        <div class="song-list">
            <?php foreach ($songs as $song): ?>
                <a class="song-list-item" href="songs.php?song_id=<?= (int) ($song['id'] ?? 0) ?><?= $sceneId > 0 ? '&scene_id=' . $sceneId : '' ?>"<?= sister_song_selected($song, (int) ($selectedSong['id'] ?? 0)) ?>>
                    <strong><?= sister_song_h($song['title'] ?? 'Untitled song') ?></strong>
                    <span><?= sister_song_h($song['song_type'] ?? 'song') ?> · <?= sister_song_h($song['status'] ?? 'draft') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <form method="post" class="stacked-form compact-form">
            <input type="hidden" name="action" value="save_sister_song">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <label>New song title<input name="title" required placeholder="A Want in the Dark"></label>
            <label>Song type<input name="song_type" placeholder="I Want, reprise, charm song"></label>
            <button class="button primary" type="submit">Create song</button>
        </form>
    </aside>

    <section class="song-main panel-card">
        <div class="panel-heading split-heading">
            <div>
                <p class="eyebrow">Song packet</p>
                <h2><?= sister_song_h($selectedSong['title'] ?? 'Create or select a song') ?></h2>
            </div>
            <a class="button ghost" href="song-recipes.php">Edit lyric recipes</a>
        </div>

        <form method="post" class="song-card stacked-form">
            <input type="hidden" name="action" value="save_sister_song">
            <input type="hidden" name="song_id" value="<?= (int) ($selectedSong['id'] ?? 0) ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <div class="form-grid two">
                <label>Title<input name="title" required value="<?= sister_song_h($selectedSong['title'] ?? '') ?>"></label>
                <label>Status<input name="status" value="<?= sister_song_h($selectedSong['status'] ?? 'draft') ?>"></label>
                <label>Song type<input name="song_type" value="<?= sister_song_h($selectedSong['song_type'] ?? '') ?>"></label>
                <label>Hook phrase<input name="hook_phrase" value="<?= sister_song_h($selectedSong['hook'] ?? '') ?>"></label>
                <label>Central want<textarea name="central_want" rows="3"><?= sister_song_h($selectedSong['central_want'] ?? '') ?></textarea></label>
                <label>Obstacle<textarea name="obstacle" rows="3"><?= sister_song_h($selectedSong['obstacle'] ?? '') ?></textarea></label>
                <label>Turning point<textarea name="turning_point" rows="3"><?= sister_song_h($selectedSong['turning_point'] ?? '') ?></textarea></label>
                <label>Dramatic function<textarea name="dramatic_function" rows="3"><?= sister_song_h($selectedSong['dramatic_function'] ?? '') ?></textarea></label>
                <label>Musical style<input name="musical_style" value="<?= sister_song_h($selectedSong['style_notes'] ?? '') ?>"></label>
                <label>Tempo feel<input name="tempo_feel" value="<?= sister_song_h($selectedSong['tempo'] ?? '') ?>"></label>
                <label>Rhyme palette<textarea name="rhyme_palette" rows="3"><?= sister_song_h($selectedSong['motif_notes'] ?? '') ?></textarea></label>
                <label>Chord language<textarea name="chord_language" rows="3"><?= sister_song_h($selectedSong['chord_notes'] ?? '') ?></textarea></label>
            </div>
            <label>Per-song GPT writing instructions<textarea name="per_song_instructions" rows="5" placeholder="Rules GPT should pull into this one song packet."><?= sister_song_h($selectedSong['per_song_instructions'] ?? '') ?></textarea></label>
            <label>Song notes<textarea name="notes" rows="4"><?= sister_song_h($selectedSong['notes'] ?? '') ?></textarea></label>
            <div class="form-actions"><button class="button primary" type="submit">Save song packet</button></div>
        </form>

        <?php if ($selectedSong): ?>
        <form method="post" class="song-card stacked-form">
            <input type="hidden" name="action" value="assign_sister_song_scene">
            <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
            <div class="form-grid three">
                <label>Scene ID<input type="number" name="scene_id" min="1" value="<?= $sceneId > 0 ? $sceneId : '' ?>" placeholder="Scene id"></label>
                <label>After exchange ID<input type="number" name="after_exchange_id" min="0" placeholder="Optional"></label>
                <label>Placement note<input name="placement_note" placeholder="After VICTOR refuses, before blackout"></label>
            </div>
            <button class="button secondary" type="submit">Assign song to scene</button>
        </form>

        <form method="post" class="song-card stacked-form">
            <input type="hidden" name="action" value="save_sister_song_plan">
            <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <div class="panel-heading inline-heading"><h3>Brainstorm to song plan</h3><p>Capture the Broadway-style want, turn, section map, rhyme plan, and motif before lyrics.</p></div>
            <label>Plan title<input name="plan_title" value="<?= sister_song_h($plan['plan_title'] ?? 'Working song plan') ?>"></label>
            <label>Brainstorm notes<textarea name="brainstorm_notes" rows="4"><?= sister_song_h($plan['brainstorm_notes'] ?? '') ?></textarea></label>
            <div class="form-grid two">
                <label>Song moment<textarea name="song_moment" rows="3"><?= sister_song_h($plan['song_moment'] ?? '') ?></textarea></label>
                <label>Character turn<textarea name="character_turn" rows="3"><?= sister_song_h($plan['character_turn'] ?? '') ?></textarea></label>
                <label>Section map<textarea name="section_map" rows="4" placeholder="[VERSE 1] VICTOR admits...&#10;[CHORUS] shared vow..."><?= sister_song_h($plan['section_map'] ?? '') ?></textarea></label>
                <label>Rhyme plan<textarea name="rhyme_plan" rows="4"><?= sister_song_h($plan['rhyme_plan'] ?? '') ?></textarea></label>
                <label>Motif plan<textarea name="motif_plan" rows="4"><?= sister_song_h($plan['motif_plan'] ?? '') ?></textarea></label>
                <label>Approval status<input name="approval_status" value="<?= sister_song_h($plan['approval_status'] ?? 'draft') ?>"></label>
            </div>
            <button class="button primary" type="submit">Save song plan</button>
        </form>

        <form method="post" class="song-card stacked-form script-page song-script-page" data-lock-exchange-lines>
            <input type="hidden" name="action" value="save_sister_song_lyrics">
            <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <input type="hidden" name="based_on_version_id" value="<?= (int) ($currentVersion['id'] ?? 0) ?>">
            <div class="panel-heading inline-heading"><h3>Lyrics and locks</h3><p>Locked rows preserve marker, singer, chord, lyric, key, and order during GPT regeneration.</p></div>
            <div class="form-grid two">
                <label>Version label<input name="version_label" value="<?= sister_song_h($currentVersion['label'] ?? 'Web UI draft') ?>"></label>
                <label>Version notes<input name="version_notes" value=""></label>
            </div>
            <div class="song-lines">
                <?php $editableLines = $lines ?: [['row_type' => 'marker', 'marker_text' => '[VERSE 1]', 'lyric_text' => '', 'singer' => '', 'line_key' => '', 'locked' => 0], ['row_type' => 'singer', 'marker_text' => '', 'singer' => '[VICTOR]', 'lyric_text' => '', 'line_key' => '', 'locked' => 0], ['row_type' => 'lyric', 'marker_text' => '', 'singer' => '', 'lyric_text' => '', 'line_key' => '', 'locked' => 0]]; ?>
                <?php foreach ($editableLines as $index => $line): ?>
                <div class="script-line song-line-row" data-line-key="<?= sister_song_h($line['line_key'] ?? '') ?>">
                    <input type="hidden" name="lines[<?= $index ?>][line_key]" value="<?= sister_song_h($line['line_key'] ?? '') ?>">
                    <div class="song-line-meta">
                        <label>Type<select name="lines[<?= $index ?>][row_type]"><option value="lyric"<?= ($line['row_type'] ?? '') === 'lyric' ? ' selected' : '' ?>>Lyric</option><option value="marker"<?= ($line['row_type'] ?? '') === 'marker' ? ' selected' : '' ?>>Marker</option><option value="singer"<?= ($line['row_type'] ?? '') === 'singer' ? ' selected' : '' ?>>Singer</option><option value="stage_direction"<?= ($line['row_type'] ?? '') === 'stage_direction' ? ' selected' : '' ?>>Stage direction</option></select></label>
                        <label>Marker<input name="lines[<?= $index ?>][marker_text]" value="<?= sister_song_h($line['marker_text'] ?? '') ?>" placeholder="[VERSE 1]"></label>
                        <label>Singer<input name="lines[<?= $index ?>][singer]" value="<?= sister_song_h($line['singer'] ?? '') ?>" placeholder="[CELESTE]"></label>
                        <label>Chords<input name="lines[<?= $index ?>][chord_text]" value="<?= sister_song_h($line['chord_text'] ?? '') ?>" placeholder="C F G"></label>
                    </div>
                    <label class="song-lyric-input">Lyric line<textarea name="lines[<?= $index ?>][body]" rows="2"><?= sister_song_h($line['lyric_text'] ?? $line['body'] ?? '') ?></textarea></label>
                    <label class="script-lock"><input type="checkbox" name="lines[<?= $index ?>][locked]" value="1"<?= !empty($line['locked']) ? ' checked' : '' ?>> Locked</label>
                    <button class="button ghost song-alt-open" type="button" data-song-alt-open data-line-key="<?= sister_song_h($line['line_key'] ?? '') ?>"<?= trim((string) ($line['line_key'] ?? '')) === '' ? ' disabled' : '' ?>>Add alternate</button>
                    <label class="song-alt-store">Alternates<textarea name="lines[<?= $index ?>][alternate_texts]" rows="2" placeholder="One alternate lyric per line."><?php
                        $alts = $line['alternates'] ?? [];
                        if (is_array($alts)) {
                            echo sister_song_h(implode("\n", array_map(static fn($alt) => (string) ($alt['alternate_text'] ?? $alt['lyric_text'] ?? ''), $alts)));
                        }
                    ?></textarea></label>
                </div>
                <?php endforeach; ?>
            </div>
            <label>Paste/append raw lyrics<textarea name="lyrics_text" rows="8" placeholder="[VERSE 1]&#10;[VICTOR]&#10;lyric line&#10;lyric line"></textarea></label>
            <button class="button primary" type="submit">Save new lyric version</button>
        </form>

        <section class="song-card">
            <div class="panel-heading inline-heading"><h3>Versions</h3><p>Every lyric save creates a new version. Promote any previous version back to current.</p></div>
            <div class="song-version-list">
                <?php foreach ($versions as $version): ?>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="set_sister_song_version_current">
                    <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                    <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                    <input type="hidden" name="version_id" value="<?= (int) $version['id'] ?>">
                    <span><?= sister_song_h($version['version_label'] ?? 'Version') ?><?= !empty($version['is_current']) ? ' · current' : '' ?></span>
                    <button class="button ghost" type="submit">Make current</button>
                </form>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="song-card song-audio-list">
            <div class="panel-heading inline-heading"><h3>Audio attachments</h3><p>Upload multiple references. GPT receives label, notes, URL, sort order, and intended use only.</p></div>
            <form method="post" enctype="multipart/form-data" class="stacked-form">
                <input type="hidden" name="action" value="upload_sister_song_audio">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                <div class="form-grid two">
                    <label>Audio files<input type="file" name="audio_files[]" accept="audio/*,.mp3,.wav,.m4a,.aac,.ogg,.flac,.webm" multiple></label>
                    <label>Label<input name="audio_label" placeholder="Piano scratch, sung demo, groove reference"></label>
                    <label>Intended use<input name="audio_intended_use" placeholder="melody reference, tempo, cut option"></label>
                    <label>Sort order<input type="number" name="audio_sort_order" value="0"></label>
                </div>
                <label>Notes<textarea name="audio_notes" rows="3"></textarea></label>
                <button class="button secondary" type="submit">Upload audio</button>
            </form>
            <?php foreach ($audioFiles as $audio): ?>
            <form method="post" class="song-audio-item stacked-form">
                <input type="hidden" name="action" value="update_sister_song_audio">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                <input type="hidden" name="audio_file_id" value="<?= (int) $audio['id'] ?>">
                <div class="form-grid four">
                    <label>Label<input name="audio_label" value="<?= sister_song_h($audio['label'] ?? '') ?>"></label>
                    <label>Use<input name="audio_intended_use" value="<?= sister_song_h($audio['intended_use'] ?? '') ?>"></label>
                    <label>Sort<input type="number" name="audio_sort_order" value="<?= (int) ($audio['sort_order'] ?? 0) ?>"></label>
                    <label class="checkbox-label"><input type="checkbox" name="audio_is_active" value="1"<?= !empty($audio['is_active']) ? ' checked' : '' ?>> Active</label>
                </div>
                <p class="muted"><?= sister_song_h($audio['original_filename'] ?? '') ?> · <?= sister_song_h($audio['mime_type'] ?? '') ?> · <?= (int) ($audio['file_size_bytes'] ?? 0) ?> bytes</p>
                <label>Notes<textarea name="audio_notes" rows="2"><?= sister_song_h($audio['notes'] ?? '') ?></textarea></label>
                <div class="form-actions">
                    <button class="button ghost" type="submit">Save metadata</button>
                    <button class="button danger" type="submit" name="action" value="archive_sister_song_audio">Archive</button>
                </div>
            </form>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </section>
</main>

<div id="line-alt-modal" class="line-alt-modal" hidden>
    <div class="line-alt-dialog">
        <button type="button" class="line-alt-close" aria-label="Close">×</button>
        <h2>Alternate lyric</h2>
        <form method="post">
            <input type="hidden" name="action" value="save_sister_song_alternate">
            <input type="hidden" name="song_id" value="<?= (int) ($selectedSong['id'] ?? 0) ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <label>Line key<input name="line_key"></label>
            <label>Alternate lyric<textarea name="alternate_text" rows="4"></textarea></label>
            <label>Alternate chords<input name="alternate_chord_text"></label>
            <label>Label<input name="alternate_label" value="Alternate"></label>
            <label>Notes<textarea name="alternate_notes" rows="3"></textarea></label>
            <button class="button primary" type="submit">Save alternate</button>
        </form>
    </div>
</div>
<script src="../assets/js/app.js"></script>
<script src="<?= sister_song_h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
</body>
</html>
