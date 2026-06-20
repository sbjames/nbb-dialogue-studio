<?php

declare(strict_types=1);

function sister_song_line_token(string $value): string
{
    $trimmed = trim($value);
    if (preg_match('/^\[([^\]]+)\]$/', $trimmed, $matches) === 1) {
        $trimmed = trim((string) $matches[1]);
    }

    return preg_replace('/[^A-Z0-9]+/', '', strtoupper($trimmed)) ?? '';
}

function sister_song_line_bracket_label(string $value): string
{
    $trimmed = trim($value);
    if (preg_match('/^\[([^\]]+)\]$/', $trimmed, $matches) === 1) {
        $trimmed = trim((string) $matches[1]);
    }

    return $trimmed !== '' ? '[' . $trimmed . ']' : '';
}

function sister_song_render_preview_lines(array $lines): void
{
    $lastSingerToken = '';
    ?>
    <div class="song-lines script-page song-script-page song-quick-preview-lines" data-song-quick-preview>
        <?php foreach ($lines as $line): ?>
            <?php
                if (!is_array($line)) {
                    continue;
                }
                $rowType = trim((string) ($line['row_type'] ?? 'lyric')) ?: 'lyric';
                $rowClass = $rowType === 'note' ? 'note' : $rowType;
                $markerText = trim((string) ($line['marker_text'] ?? ''));
                $lyricText = trim((string) ($line['lyric_text'] ?? $line['body'] ?? ''));
                $singer = trim((string) ($line['singer'] ?? ''));
                $singerToken = sister_song_line_token($singer);
                $singerCue = '';

                if ($rowType === 'marker' && $markerText !== '') {
                    $lastSingerToken = '';
                }
                if ($rowType === 'lyric' && $lyricText !== '' && $singerToken !== '' && $singerToken !== $lastSingerToken) {
                    $singerCue = sister_song_line_bracket_label($singer);
                    $lastSingerToken = $singerToken;
                }
            ?>
            <div class="script-line song-line-row song-row-type-<?= h($rowClass) ?> song-preview-row" data-song-line-row data-row-type="<?= h($rowType) ?>">
                <div class="song-line-clean">
                    <label class="song-field song-field-marker" data-song-field="marker">
                        <span class="sr-only">Marker</span>
                        <span class="script-line-text song-preview-text"><?= h($markerText) ?></span>
                    </label>
                    <div class="song-singer-cue" data-song-singer-cue><?= h($singerCue) ?></div>
                    <label class="song-field song-field-body" data-song-field="body">
                        <span class="sr-only">Lyric line</span>
                        <span class="script-line-text song-line-body-input song-preview-text"><?= h($lyricText) ?></span>
                    </label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}
