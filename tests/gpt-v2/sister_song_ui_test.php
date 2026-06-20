<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function sister_song_read(string $path): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read ' . $path);
    }
    return $contents;
}

function sister_song_assert_contains(string $haystack, string $needle, string $label): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "Missing {$label}: {$needle}\n");
        exit(1);
    }
}

function sister_song_assert_not_contains(string $haystack, string $needle, string $label): void
{
    if (str_contains($haystack, $needle)) {
        fwrite(STDERR, "Unexpected {$label}: {$needle}\n");
        exit(1);
    }
}

$bootstrap = sister_song_read($root . '/app/sister-site/includes/bootstrap.php');
$songs = sister_song_read($root . '/app/sister-site/songs.php');
$songSetup = sister_song_read($root . '/app/sister-site/song_setup.php');
$songQuickEdit = sister_song_read($root . '/app/sister-site/song-quick-edit.php');
$songRecipes = sister_song_read($root . '/app/sister-site/song-recipes.php');
$songActions = sister_song_read($root . '/app/sister-site/includes/song-actions.php');
$songLineRenderer = sister_song_read($root . '/app/sister-site/includes/song-line-renderer.php');
$script = sister_song_read($root . '/app/sister-site/script.php');
$sisterSiteJs = sister_song_read($root . '/app/sister-site/assets/js/sister-site.js');
$css = sister_song_read($root . '/app/sister-site/assets/css/sister-site.css');

foreach (['songs.php', 'song_setup.php', 'song-quick-edit.php', 'song-recipes.php'] as $href) {
    sister_song_assert_contains($bootstrap, $href, 'sister nav ' . $href);
}

foreach (['save_sister_song_plan', 'save_sister_song_lyrics', 'save_sister_song_alternate', 'upload_sister_song_audio', 'archive_sister_song_audio', 'set_sister_song_version_current', 'data-lock-exchange-lines', 'line-alt-modal', 'song-quick-edit.php?song_id=', 'song_setup.php'] as $token) {
    sister_song_assert_contains($songs, $token, 'songs UI token ' . $token);
}
foreach (['id="song-lyrics-form"', 'form="song-lyrics-form"', '<select name="version_id">', 'Make selected current', 'Save new version label'] as $token) {
    sister_song_assert_contains($songs, $token, 'combined song versions token ' . $token);
}
sister_song_assert_not_contains($songs, 'Version settings', 'separate version settings panel in songs.php');
sister_song_assert_not_contains($songs, 'data-rhyme-palette-editor', 'moved song setup palette editor in songs.php');
sister_song_assert_not_contains($songs, 'song-packet-card', 'moved song setup card in songs.php');

foreach (['save_sister_song', 'save_sister_rhyme_palette', 'delete_sister_rhyme_palette', 'delete_sister_song', 'Repository::deleteSongFully', 'data-delete-song-form', 'Delete song', 'data-rhyme-palette-editor', 'data-rhyme-palette-select', '<select name="status">', '<select name="song_type">', 'song_setup_redirect'] as $token) {
    sister_song_assert_contains($songSetup, $token, 'song setup UI token ' . $token);
}

foreach (['data-delete-song-form', 'Final confirmation', 'remove this song everywhere it is linked'] as $token) {
    sister_song_assert_contains($sisterSiteJs, $token, 'song delete JS token ' . $token);
}

foreach (['preview_sister_song_quick_edit', 'save_sister_song_quick_edit', 'data-song-quick-textarea', 'data-song-quick-preview-card', 'preview_hash', 'Repository::parseSongQuickEditText', 'Repository::reconcileSongQuickEditLines', 'Repository::saveSongLyrics'] as $token) {
    sister_song_assert_contains($songQuickEdit, $token, 'song quick edit UI token ' . $token);
}
sister_song_assert_contains($songQuickEdit, '<select name="version_label">', 'song quick edit version label dropdown');

foreach (['sister_song_render_preview_lines', 'song-quick-preview-lines', 'song-singer-cue', 'song-row-type-'] as $token) {
    sister_song_assert_contains($songLineRenderer, $token, 'song line preview renderer token ' . $token);
}

foreach (['save_sister_song_recipe_template', 'song_recipe_templates', 'Song Lyric Recipes'] as $token) {
    sister_song_assert_contains($songRecipes, $token, 'song recipe UI token ' . $token);
}

foreach (['mp3', 'wav', 'm4a', 'aac', 'ogg', 'flac', 'webm', 'move_uploaded_file', 'Repository::saveSongAudioFile'] as $token) {
    sister_song_assert_contains($songActions, $token, 'song audio upload token ' . $token);
}

foreach (['Repository::ensureSongTables', 'Repository::songBlocksForScene', 'move_sister_song_block', 'sister_script_render_song_block', 'songs.php?scene_id='] as $token) {
    sister_song_assert_contains($script, $token, 'script song placement token ' . $token);
}

foreach (['.song-editor-grid', '.song-line-row', '.song-row-type-note', '.song-quick-edit-grid', '.song-quick-actionbar', '.song-block-card', '.song-audio-list'] as $token) {
    sister_song_assert_contains($css, $token, 'song CSS token ' . $token);
}

fwrite(STDOUT, "sister_song_ui_test passed\n");
