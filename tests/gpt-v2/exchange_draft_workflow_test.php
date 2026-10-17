<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/sister-site/includes/dialogue-generator-lib.php';
require_once repo_root() . '/app/src/DialogueDraftService.php';

$legacyGeneratorApi = read_repo_file('app/sister-site/dialogue-generator-api.php');
if (str_contains($legacyGeneratorApi, '"action":"optional stage direction"')) {
    throw new RuntimeException('Legacy dialogue generator contract still permits attached stage directions.');
}

dgen_ensure_schema();
$service = new DialogueDraftService();
$stamp = (string)round(microtime(true) * 1000);
$sceneId = 0;
$draftId = 0;
$sceneVersionDraftId = 0;

try {
    execute_sql(
        'INSERT INTO scenes (slug, title, act_number, scene_number, summary, status) VALUES (?,?,?,?,?,?)',
        ['draft-workflow-' . $stamp, 'Draft Workflow ' . $stamp, 98, 1, 'Persistent draft test', 'active']
    );
    $sceneId = (int)db()->lastInsertId();
    $bundle = $service->create($sceneId, 'none', 0, 'Persistent test exchange');
    $draftId = (int)$bundle['draft']['id'];

    $canonicalBefore = row('SELECT COUNT(*) AS total FROM scene_exchanges WHERE scene_id=?', [$sceneId]);
    if ((int)($canonicalBefore['total'] ?? -1) !== 0) {
        throw new RuntimeException('Unstacked draft leaked into canonical exchange tables.');
    }

    $bundle = $service->saveBeats($draftId, [
        ['beat_key' => 'draft_test_' . $stamp . '_1', 'beat_order' => 1, 'speaker_slot' => 'A', 'original_beat' => 'A asks B for an object.', 'adapted_beat' => 'Kit asks Rex for the apple.', 'is_active' => 1],
        ['beat_key' => 'draft_test_' . $stamp . '_2', 'beat_order' => 2, 'speaker_slot' => 'B', 'original_beat' => 'B refuses the request.', 'adapted_beat' => 'Rex refuses to hand over the apple.', 'is_active' => 1],
    ]);
    $service->saveLines($draftId, [
        ['beat_key' => 'draft_test_' . $stamp . '_1', 'speaker_slot' => 'A', 'speaker' => 'Kit', 'text' => 'Give me the apple.', 'locked' => true],
        ['beat_key' => 'draft_test_' . $stamp . '_2', 'speaker_slot' => 'B', 'speaker' => 'Rex', 'text' => 'No.', 'locked' => false],
    ], true);

    $secondBeatKey = 'draft_test_' . $stamp . '_2';
    $versionBundle = $service->load($draftId);
    $versionBeat = array_values(array_filter($versionBundle['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    $versionLine = array_values(array_filter($versionBundle['lines'], static fn(array $line): bool => (string)$line['beat_key'] === $secondBeatKey))[0];
    $originalStructuralVersionId = (int)array_values(array_filter($versionBeat['field_versions']['structural_beat'], static fn(array $version): bool => !empty($version['is_selected'])))[0]['id'];
    $originalAdaptedVersionId = (int)array_values(array_filter($versionBeat['field_versions']['adapted_beat'], static fn(array $version): bool => !empty($version['is_selected'])))[0]['id'];
    $originalDialogueVersionId = (int)array_values(array_filter($versionLine['versions'], static fn(array $version): bool => !empty($version['is_selected'])))[0]['id'];

    $savedStructural = $service->saveRowFieldVersion($draftId, $secondBeatKey, 'structural_beat', 'B refuses more forcefully.', 'ai_cluster', false);
    $unchangedStructural = array_values(array_filter($savedStructural['bundle']['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    if ((string)$unchangedStructural['original_beat'] !== 'B refuses the request.') {
        throw new RuntimeException('Saving a generated structural beat version changed the current field before apply.');
    }
    $selectedStructural = $service->selectRowFieldVersion($draftId, $secondBeatKey, 'structural_beat', (int)$savedStructural['version_id']);
    $selectedStructuralBeat = array_values(array_filter($selectedStructural['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    if ((string)$selectedStructuralBeat['original_beat'] !== 'B refuses more forcefully.') {
        throw new RuntimeException('Structural beat version navigation did not set the selected version current.');
    }
    $service->selectRowFieldVersion($draftId, $secondBeatKey, 'structural_beat', $originalStructuralVersionId);

    $savedDialogue = $service->saveRowFieldVersion($draftId, $secondBeatKey, 'dialogue', 'Absolutely not.', 'ai_cluster', false, 'B');
    $unchangedDialogue = array_values(array_filter($savedDialogue['bundle']['lines'], static fn(array $line): bool => (string)$line['beat_key'] === $secondBeatKey))[0];
    if ((string)$unchangedDialogue['body'] !== 'No.') {
        throw new RuntimeException('Saving a generated dialogue version changed the current field before apply.');
    }
    $selectedDialogue = $service->selectRowFieldVersion($draftId, $secondBeatKey, 'dialogue', (int)$savedDialogue['version_id']);
    $selectedDialogueLine = array_values(array_filter($selectedDialogue['lines'], static fn(array $line): bool => (string)$line['beat_key'] === $secondBeatKey))[0];
    if ((string)$selectedDialogueLine['body'] !== 'Absolutely not.') {
        throw new RuntimeException('Dialogue version navigation did not set the selected version current.');
    }
    $service->selectRowFieldVersion($draftId, $secondBeatKey, 'dialogue', $originalDialogueVersionId);

    $savedAdapted = $service->saveRowFieldVersion($draftId, $secondBeatKey, 'adapted_beat', 'Rex rejects Kit without hesitation.', 'ai_cluster', false);
    $appliedAdapted = $service->applyRowFieldVersions($draftId, [[
        'beat_key' => $secondBeatKey,
        'field_key' => 'adapted_beat',
        'version_id' => (int)$savedAdapted['version_id'],
    ]]);
    $appliedAdaptedBeat = array_values(array_filter($appliedAdapted['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    if ((string)$appliedAdaptedBeat['adapted_beat'] !== 'Rex rejects Kit without hesitation.') {
        throw new RuntimeException('Applying a generated adapted beat version did not set it current.');
    }
    $service->selectRowFieldVersion($draftId, $secondBeatKey, 'adapted_beat', $originalAdaptedVersionId);

    $lockedStructural = $service->setRowFieldLock($draftId, $secondBeatKey, 'structural_beat', true);
    $lockedStructuralBeat = array_values(array_filter($lockedStructural['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    if (empty($lockedStructuralBeat['original_beat_locked'])) {
        throw new RuntimeException('Structural beat field lock was not persisted.');
    }
    try {
        $service->saveRowFieldVersion($draftId, $secondBeatKey, 'structural_beat', 'This locked structural beat must not save.', 'ai_cluster', false);
        throw new RuntimeException('A generated structural version bypassed its field lock.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'Unlock this row before adding a different beat version.') {
            throw $e;
        }
    }
    $service->setRowFieldLock($draftId, $secondBeatKey, 'structural_beat', false);

    $lockedDialogue = $service->setRowFieldLock($draftId, $secondBeatKey, 'dialogue', true);
    $lockedDialogueLine = array_values(array_filter($lockedDialogue['lines'], static fn(array $line): bool => (string)$line['beat_key'] === $secondBeatKey))[0];
    if (empty($lockedDialogueLine['is_locked'])) {
        throw new RuntimeException('Dialogue field lock was not persisted.');
    }
    $service->setRowFieldLock($draftId, $secondBeatKey, 'dialogue', false);

    $lockedRow = $service->setRowLock($draftId, $secondBeatKey, true);
    $lockedRowBeat = array_values(array_filter($lockedRow['beats'], static fn(array $beat): bool => (string)$beat['beat_key'] === $secondBeatKey))[0];
    if (empty($lockedRowBeat['is_locked'])) {
        throw new RuntimeException('Exchange row lock was not persisted.');
    }
    try {
        $service->saveRowFieldVersion($draftId, $secondBeatKey, 'adapted_beat', 'This locked row must not save.', 'ai_cluster', false);
        throw new RuntimeException('A generated adapted version bypassed the row lock.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'Unlock this row before adding a different beat version.') {
            throw $e;
        }
    }
    $service->setRowLock($draftId, $secondBeatKey, false);

    try {
        $service->saveLines($draftId, [[
            'beat_key' => 'draft_test_' . $stamp . '_2',
            'speaker_slot' => 'B',
            'speaker' => 'Rex',
            'text' => 'No.',
            'action' => 'Rex turns away.',
        ]]);
        throw new RuntimeException('Attached stage directions were accepted.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'Stage directions must be written as their own Stage Directions beat, not attached to dialogue.') {
            throw $e;
        }
    }
    $promoted = $service->promote($draftId);
    $exchangeId = (int)$promoted['draft']['promoted_exchange_id'];
    if ($exchangeId <= 0) {
        throw new RuntimeException('Draft was not promoted to a canonical exchange.');
    }
    $canonicalBeats = Repository::exchangeBeats($exchangeId);
    if (count($canonicalBeats) !== 2 || (string)$canonicalBeats[0]['adapted_beat'] !== 'Kit asks Rex for the apple.') {
        throw new RuntimeException('Canonical beat projection does not match the approved draft.');
    }
    $dialogue = Repository::latestExchangeDialogue($exchangeId, 10);
    if (count($dialogue['lines'] ?? []) !== 2 || empty($dialogue['lines'][0]['is_locked'])) {
        throw new RuntimeException('Canonical dialogue projection lost line identity or lock state.');
    }
    if (array_filter($dialogue['lines'] ?? [], static fn(array $line): bool => trim((string)($line['stage_direction'] ?? '')) !== '')) {
        throw new RuntimeException('Canonical dialogue projection retained an attached stage direction.');
    }

    $draftBeats = $promoted['beats'];
    $draftBeats[0]['adapted_beat'] = 'Kit quietly asks Rex for the apple.';
    $changed = $service->saveBeats($draftId, $draftBeats);
    if ((string)$changed['draft']['workflow_status'] !== 'out_of_sync') {
        throw new RuntimeException('Editing a stacked draft did not mark it out of sync.');
    }
    $unchangedCanonical = Repository::exchangeBeats($exchangeId);
    if ((string)$unchangedCanonical[0]['adapted_beat'] !== 'Kit asks Rex for the apple.') {
        throw new RuntimeException('Draft edit changed canonical GPT-facing data before explicit update.');
    }
    $service->promote($draftId);
    $updatedCanonical = Repository::exchangeBeats($exchangeId);
    if ((string)$updatedCanonical[0]['adapted_beat'] !== 'Kit quietly asks Rex for the apple.') {
        throw new RuntimeException('Explicit stack update did not project the changed beat.');
    }

    $legacyBeat = row('SELECT id FROM dgen_exchange_draft_beats WHERE draft_id=? AND is_active=1 ORDER BY beat_order LIMIT 1', [$draftId]);
    execute_sql('UPDATE dgen_exchange_draft_beats SET adapted_beat="" WHERE id=?', [(int)$legacyBeat['id']]);
    $sceneVersionBundle = $service->create($sceneId, 'none', 0, 'Scene version pending exchange');
    $sceneVersionDraftId = (int)$sceneVersionBundle['draft']['id'];
    $service->saveBeats($sceneVersionDraftId, [[
        'beat_key' => 'draft_scene_version_' . $stamp,
        'beat_order' => 1,
        'speaker_slot' => 'A',
        'original_beat' => 'A recognizes B.',
        'adapted_beat' => 'Kit finally recognizes Rex.',
        'is_active' => 1,
    ]]);
    $service->saveLines($sceneVersionDraftId, [[
        'beat_key' => 'draft_scene_version_' . $stamp,
        'speaker_slot' => 'A',
        'speaker' => 'Kit',
        'text' => 'I see you now.',
        'locked' => false,
    ]], true);
    $sceneVersion = $service->saveSceneVersion($sceneId);
    $savedDraft = $service->load($sceneVersionDraftId);
    if ((int)($sceneVersion['saved_count'] ?? 0) !== 1 || (int)($savedDraft['draft']['promoted_exchange_id'] ?? 0) <= 0 || (string)$savedDraft['draft']['workflow_status'] !== 'synced') {
        throw new RuntimeException('Scene version save did not skip the unchanged legacy draft and promote the pending draft.');
    }

    pass('persistent exchange draft workflow and canonical isolation');
} finally {
    foreach ([$draftId, $sceneVersionDraftId] as $cleanupDraftId) {
        if ($cleanupDraftId <= 0) {
            continue;
        }
        execute_sql('DELETE v FROM dgen_exchange_draft_line_versions v JOIN dgen_exchange_draft_lines l ON l.id=v.draft_line_id WHERE l.draft_id=?', [$cleanupDraftId]);
        execute_sql('DELETE FROM dgen_exchange_draft_lines WHERE draft_id=?', [$cleanupDraftId]);
        execute_sql('DELETE v FROM dgen_exchange_draft_beat_field_versions v JOIN dgen_exchange_draft_beats b ON b.id=v.draft_beat_id WHERE b.draft_id=?', [$cleanupDraftId]);
        execute_sql('DELETE FROM dgen_exchange_draft_beats WHERE draft_id=?', [$cleanupDraftId]);
        execute_sql('DELETE FROM dgen_exchange_drafts WHERE id=?', [$cleanupDraftId]);
    }
    if ($sceneId > 0) {
        execute_sql('DELETE FROM scenes WHERE id=?', [$sceneId]);
    }
}
