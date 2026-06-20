<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/src/Repository.php';

function song_quick_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}

function song_quick_line(array $lines, int $index): array
{
    song_quick_assert(isset($lines[$index]) && is_array($lines[$index]), 'Missing parsed line ' . $index);
    return $lines[$index];
}

$sample = <<<'TEXT'
[Verse 1]
[VICTOR]
There was magic in the air and all I did was stop and stare
The very first time I laid eyes on you

[Chorus]
[ENSAMBLE]
Yes you had me from the start

[Verse 2]
[FULL ORCHESTRA WITH LEAD GUITAR SOLO]
[VICTOR]
There was magic in your eyes when I took you by surprise
TEXT;

$parsed = Repository::parseSongQuickEditText($sample);
$lines = $parsed['lines'];

song_quick_assert(count($lines) === 8, 'Expected eight persisted rows after singer headers are folded into lyric context.');
song_quick_assert(song_quick_line($lines, 0)['row_type'] === 'marker', 'Verse marker should persist as marker.');
song_quick_assert(song_quick_line($lines, 1)['singer'] === 'VICTOR', 'First lyric should be assigned to VICTOR.');
song_quick_assert(song_quick_line($lines, 2)['singer'] === 'VICTOR', 'Second lyric should remain assigned to VICTOR.');
song_quick_assert(song_quick_line($lines, 3)['marker_text'] === '[Chorus]', 'Chorus marker should persist.');
song_quick_assert(song_quick_line($lines, 4)['singer'] === 'ENSAMBLE', 'Chorus lyric should be assigned to ENSAMBLE.');
song_quick_assert(song_quick_line($lines, 6)['row_type'] === 'note', 'Orchestra bracket should persist as a note marker.');
song_quick_assert(song_quick_line($lines, 6)['marker_text'] === '[FULL ORCHESTRA WITH LEAD GUITAR SOLO]', 'Orchestra note marker text should be preserved.');
song_quick_assert(song_quick_line($lines, 7)['singer'] === 'VICTOR', 'Post-solo lyric should be assigned back to VICTOR.');

$sections = '[INTRO]' . "\n" . '[VERSE 1]' . "\n" . '[PRE-CHORUS]' . "\n" . '[CHORUS]' . "\n" . '[POST-CHORUS]' . "\n" . '[BRIDGE]' . "\n" . '[OUTRO]' . "\n" . '[TAG]' . "\n" . '[REPRISE]' . "\n" . '[FINALE]' . "\n" . '[BUTTON]';
$sectionRows = Repository::parseSongQuickEditText($sections)['lines'];
song_quick_assert(count($sectionRows) === 11, 'Every canonical section marker should persist.');
foreach ($sectionRows as $row) {
    song_quick_assert($row['row_type'] === 'marker', 'Canonical section marker was not classified as marker: ' . (string) $row['marker_text']);
}

$roundTrip = Repository::songQuickEditTextFromLines($lines);
$roundTripRows = Repository::parseSongQuickEditText($roundTrip)['lines'];
song_quick_assert(Repository::songQuickEditPreviewHash($lines, 1) === Repository::songQuickEditPreviewHash($roundTripRows, 1), 'Quick-edit export should parse back to the same canonical rows.');

$source = [
    ['line_key' => 'k1', 'row_type' => 'marker', 'marker_text' => '[Verse 1]', 'section_label' => 'Verse 1', 'lyric_text' => '', 'singer' => null],
    ['line_key' => 'k2', 'row_type' => 'lyric', 'marker_text' => '', 'section_label' => 'Verse 1', 'lyric_text' => 'Original lyric one', 'singer' => 'VICTOR', 'locked' => true],
    ['line_key' => 'k3', 'row_type' => 'lyric', 'marker_text' => '', 'section_label' => 'Verse 1', 'lyric_text' => 'Repeated lyric', 'singer' => 'VICTOR'],
    ['line_key' => 'k4', 'row_type' => 'lyric', 'marker_text' => '', 'section_label' => 'Verse 1', 'lyric_text' => 'Repeated lyric', 'singer' => 'VICTOR'],
];
$edited = Repository::parseSongQuickEditText("[Verse 1]\n[VICTOR]\nEdited lyric one\nRepeated lyric")['lines'];
$reconciled = Repository::reconcileSongQuickEditLines($edited, $source);
song_quick_assert($reconciled[0]['line_key'] === 'k1', 'Unchanged marker should keep its key.');
song_quick_assert($reconciled[1]['line_key'] === 'k2', 'Nearby edited lyric should keep its source key.');
song_quick_assert(!empty($reconciled[1]['locked']), 'Nearby edited lyric should keep lock state.');
song_quick_assert($reconciled[2]['line_key'] === 'k3', 'First matching repeated lyric should keep first available key.');
song_quick_assert(count($reconciled) === 3, 'Deleted source lyric should be absent from reconciled current version.');

fwrite(STDOUT, "song_quick_edit_parser_test passed\n");
