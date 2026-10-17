<?php
declare(strict_types=1);

final class DialogueDraftService
{
    public function listForScene(int $sceneId): array
    {
        if (!Repository::findScene($sceneId)) {
            throw new RuntimeException('Scene not found.');
        }
        $this->backfillScene($sceneId);
        return [
            'drafts' => rows(
                'SELECT d.*, COUNT(DISTINCT CASE WHEN b.is_active=1 THEN b.id END) AS beat_count,
                        COUNT(DISTINCT l.id) AS line_count
                 FROM dgen_exchange_drafts d
                 LEFT JOIN dgen_exchange_draft_beats b ON b.draft_id=d.id
                 LEFT JOIN dgen_exchange_draft_lines l ON l.draft_id=d.id
                 WHERE d.scene_id=? AND d.is_archived=0
                 GROUP BY d.id
                 ORDER BY d.updated_at DESC, d.id DESC',
                [$sceneId]
            ),
            'stack' => $this->stackForScene($sceneId),
        ];
    }

    public function create(int $sceneId, string $sourceKind, int $sourceId, string $title = '', array $meta = []): array
    {
        if (!Repository::findScene($sceneId)) {
            throw new RuntimeException('Scene not found.');
        }
        $snapshot = $this->recipeSnapshot($sourceKind, $sourceId);
        $draftTitle = trim($title) ?: (string)($snapshot['title'] ?? 'Untitled exchange draft');
        $draftKey = $this->key('draft');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO dgen_exchange_drafts
                 (draft_key, scene_id, title, source_recipe_id, source_template_id, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $draftKey,
                $sceneId,
                $draftTitle,
                $sourceKind === 'recipe' ? $sourceId : null,
                $sourceKind === 'template' ? $sourceId : null,
                json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $this->json($meta['speakers'] ?? []),
                $this->json($meta['context'] ?? []),
                trim((string)($meta['instructions'] ?? '')),
                trim((string)($meta['object_context'] ?? '')),
                empty($snapshot['beats']) ? 'draft' : 'draft',
                'web-ui',
            ]);
            $draftId = (int)$pdo->lastInsertId();
            $insertBeat = $pdo->prepare(
                'INSERT INTO dgen_exchange_draft_beats
                 (draft_id, beat_key, source_beat_order, beat_order, original_beat, adapted_beat)
                 VALUES (?,?,?,?,?,?)'
            );
            foreach (($snapshot['beats'] ?? []) as $index => $beat) {
                $insertBeat->execute([$draftId, $this->key('beat'), $index + 1, $index + 1, (string)$beat, '']);
            }
            $pdo->commit();
            return $this->load($draftId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function load(int $draftId): array
    {
        $draft = row('SELECT * FROM dgen_exchange_drafts WHERE id=? LIMIT 1', [$draftId]);
        if (!$draft) {
            throw new RuntimeException('Exchange draft not found.');
        }
        $beats = rows(
            'SELECT * FROM dgen_exchange_draft_beats WHERE draft_id=? ORDER BY is_active DESC, beat_order ASC, id ASC',
            [$draftId]
        );
        $this->ensureBeatFieldVersions($beats);
        foreach ($beats as &$beat) {
            $beat['field_versions'] = [
                'structural_beat' => rows(
                    'SELECT * FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key="structural_beat" ORDER BY version_number ASC',
                    [(int)$beat['id']]
                ),
                'adapted_beat' => rows(
                    'SELECT * FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key="adapted_beat" ORDER BY version_number ASC',
                    [(int)$beat['id']]
                ),
            ];
        }
        unset($beat);
        $lines = rows(
            'SELECT l.*, b.beat_key, b.beat_order, b.original_beat, b.adapted_beat,
                    (SELECT COUNT(*) FROM dgen_exchange_draft_line_versions v WHERE v.draft_line_id=l.id) AS version_count
             FROM dgen_exchange_draft_lines l
             JOIN dgen_exchange_draft_beats b ON b.id=l.draft_beat_id
             WHERE l.draft_id=? AND b.is_active=1
             ORDER BY b.beat_order ASC',
            [$draftId]
        );
        foreach ($lines as &$line) {
            $line['versions'] = rows(
                'SELECT * FROM dgen_exchange_draft_line_versions WHERE draft_line_id=? ORDER BY version_number ASC',
                [(int)$line['id']]
            );
        }
        unset($line);
        $draft['recipe_snapshot'] = json_decode((string)($draft['recipe_snapshot_json'] ?? '{}'), true) ?: [];
        $draft['speaker_map'] = json_decode((string)($draft['speaker_map_json'] ?? '{}'), true) ?: [];
        $draft['context_snapshot'] = json_decode((string)($draft['context_snapshot_json'] ?? '[]'), true) ?: [];
        return ['draft' => $draft, 'beats' => $beats, 'lines' => $lines];
    }

    public function saveMeta(int $draftId, array $data): array
    {
        $draft = $this->requireDraft($draftId);
        $expected = (int)($data['row_version'] ?? 0);
        if ($expected > 0 && $expected !== (int)$draft['row_version']) {
            throw new RuntimeException('This draft changed in another tab. Reload before saving.');
        }
        $status = !empty($draft['promoted_exchange_id']) ? 'out_of_sync' : (string)$draft['workflow_status'];
        $stmt = db()->prepare(
            'UPDATE dgen_exchange_drafts
             SET title=?, speaker_map_json=?, context_snapshot_json=?, user_instructions=?, object_context=?, workflow_status=?, row_version=row_version+1
             WHERE id=?'
        );
        $stmt->execute([
            trim((string)($data['title'] ?? $draft['title'])) ?: (string)$draft['title'],
            $this->json($data['speakers'] ?? json_decode((string)$draft['speaker_map_json'], true) ?? []),
            $this->json($data['context'] ?? json_decode((string)$draft['context_snapshot_json'], true) ?? []),
            (string)($data['instructions'] ?? $draft['user_instructions'] ?? ''),
            (string)($data['object_context'] ?? $draft['object_context'] ?? ''),
            $status,
            $draftId,
        ]);
        return $this->load($draftId);
    }

    public function saveBeats(int $draftId, array $beats, bool $archiveMissing = true, bool $confirmLocked = false): array
    {
        $draft = $this->requireDraft($draftId);
        $existingRows = rows('SELECT * FROM dgen_exchange_draft_beats WHERE draft_id=?', [$draftId]);
        $existing = [];
        foreach ($existingRows as $row) {
            $existing[(string)$row['beat_key']] = $row;
        }
        $submitted = [];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            execute_sql('UPDATE dgen_exchange_draft_beats SET beat_order=NULL WHERE draft_id=?', [$draftId]);
            $insert = $pdo->prepare(
                'INSERT INTO dgen_exchange_draft_beats
                 (draft_id, beat_key, source_beat_order, beat_order, speaker_slot, original_beat, adapted_beat, is_locked, is_active)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $update = $pdo->prepare(
                'UPDATE dgen_exchange_draft_beats
                 SET source_beat_order=?, beat_order=?, speaker_slot=?, original_beat=?, adapted_beat=?, is_locked=?, is_active=?, row_version=row_version+1
                 WHERE id=? AND draft_id=?'
            );
            $order = 1;
            foreach ($beats as $beat) {
                if (!is_array($beat)) {
                    continue;
                }
                $key = trim((string)($beat['beat_key'] ?? '')) ?: $this->key('beat');
                if (isset($submitted[$key])) {
                    throw new RuntimeException('Duplicate draft beat key.');
                }
                $submitted[$key] = true;
                $current = $existing[$key] ?? null;
                $active = array_key_exists('is_active', $beat) ? !empty($beat['is_active']) : empty($beat['archive']);
                if ($current && !empty($current['is_locked']) && (!$active || (int)($beat['beat_order'] ?? $order) !== (int)$current['beat_order']) && !$confirmLocked) {
                    throw new RuntimeException('Confirm the locked beat change before saving.');
                }
                $beatOrder = $active ? $order++ : null;
                if ($current) {
                    $nextOriginal = trim((string)($beat['original_beat'] ?? $current['original_beat'] ?? ''));
                    $nextAdapted = trim((string)($beat['adapted_beat'] ?? $current['adapted_beat'] ?? ''));
                    if ((!empty($current['is_locked']) || !empty($current['original_beat_locked'])) && $nextOriginal !== (string)($current['original_beat'] ?? '')) {
                        throw new RuntimeException('Unlock the structural beat before changing it.');
                    }
                    if ((!empty($current['is_locked']) || !empty($current['adapted_beat_locked'])) && $nextAdapted !== (string)($current['adapted_beat'] ?? '')) {
                        throw new RuntimeException('Unlock the adapted beat before changing it.');
                    }
                    $expected = (int)($beat['row_version'] ?? 0);
                    if ($expected > 0 && $expected !== (int)$current['row_version']) {
                        throw new RuntimeException('Beat ' . (string)$current['beat_key'] . ' changed in another tab.');
                    }
                    $update->execute([
                        $beat['source_beat_order'] ?? $current['source_beat_order'],
                        $beatOrder,
                        $this->slot($beat['speaker_slot'] ?? ''),
                        $nextOriginal,
                        $nextAdapted,
                        !empty($beat['is_locked']) ? 1 : 0,
                        $active ? 1 : 0,
                        (int)$current['id'],
                        $draftId,
                    ]);
                } else {
                    $insert->execute([
                        $draftId,
                        $key,
                        $beat['source_beat_order'] ?? $beatOrder,
                        $beatOrder,
                        $this->slot($beat['speaker_slot'] ?? ''),
                        trim((string)($beat['original_beat'] ?? '')),
                        trim((string)($beat['adapted_beat'] ?? '')),
                        !empty($beat['is_locked']) ? 1 : 0,
                        $active ? 1 : 0,
                    ]);
                }
            }
            if ($archiveMissing) {
                foreach ($existing as $key => $current) {
                    if (!isset($submitted[$key])) {
                        if (!empty($current['is_locked']) && !$confirmLocked) {
                            throw new RuntimeException('Confirm the locked beat deletion before saving.');
                        }
                        execute_sql('UPDATE dgen_exchange_draft_beats SET beat_order=NULL, is_active=0, row_version=row_version+1 WHERE id=?', [(int)$current['id']]);
                    }
                }
            }
            $activeRows = rows('SELECT adapted_beat FROM dgen_exchange_draft_beats WHERE draft_id=? AND is_active=1', [$draftId]);
            $ready = $activeRows && count(array_filter($activeRows, static fn(array $row): bool => trim((string)$row['adapted_beat']) !== '')) === count($activeRows);
            $status = !empty($draft['promoted_exchange_id']) ? 'out_of_sync' : ($ready ? 'beats_ready' : 'draft');
            execute_sql('UPDATE dgen_exchange_drafts SET workflow_status=?, row_version=row_version+1 WHERE id=?', [$status, $draftId]);
            $pdo->commit();
            return $this->load($draftId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function saveLines(int $draftId, array $lines, bool $requireComplete = false, ?int $generationId = null, string $sourceType = 'generated', bool $manageTransaction = true): array
    {
        $draft = $this->requireDraft($draftId);
        $beats = rows('SELECT * FROM dgen_exchange_draft_beats WHERE draft_id=? AND is_active=1 ORDER BY beat_order', [$draftId]);
        $byKey = [];
        foreach ($beats as $beat) {
            $byKey[(string)$beat['beat_key']] = $beat;
        }
        $seen = [];
        $pdo = db();
        if ($manageTransaction) {
            $pdo->beginTransaction();
        }
        try {
            foreach ($lines as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $key = trim((string)($line['beat_key'] ?? ''));
                if ($key === '' || !isset($byKey[$key]) || isset($seen[$key])) {
                    throw new RuntimeException('Dialogue contains an unknown or duplicate beat key.');
                }
                $seen[$key] = true;
                $beat = $byKey[$key];
                $body = trim((string)($line['text'] ?? $line['body'] ?? ''));
                if ($body === '') {
                    throw new RuntimeException('Every generated beat requires one dialogue line.');
                }
                $current = row('SELECT * FROM dgen_exchange_draft_lines WHERE draft_id=? AND draft_beat_id=? LIMIT 1', [$draftId, (int)$beat['id']]);
                $slot = $this->slot($line['speaker_slot'] ?? $beat['speaker_slot'] ?? '');
                $speaker = trim((string)($line['speaker'] ?? ''));
                $stage = trim((string)($line['action'] ?? $line['stage_direction'] ?? ''));
                if ($stage !== '') {
                    throw new RuntimeException('Stage directions must be written as their own Stage Directions beat, not attached to dialogue.');
                }
                if ((!empty($beat['is_locked']) || ($current && !empty($current['is_locked'])))
                    && (!$current
                        || $body !== (string)$current['body']
                        || $slot !== (string)($current['speaker_slot'] ?? '')
                        || $speaker !== (string)($current['speaker'] ?? ''))) {
                    continue;
                }
                $locked = array_key_exists('locked', $line)
                    ? (!empty($line['locked']) ? 1 : 0)
                    : ($current && !empty($current['is_locked']) ? 1 : 0);
                if ($current) {
                    $changed = $body !== (string)$current['body'] || $speaker !== (string)$current['speaker'] || $stage !== (string)$current['stage_direction'];
                    execute_sql(
                        'UPDATE dgen_exchange_draft_lines SET speaker_slot=?, speaker=?, body=?, stage_direction=?, is_locked=?, status=?, row_version=row_version+1 WHERE id=?',
                        [$slot, $speaker, $body, $stage, $locked, $sourceType === 'manual' ? 'edited' : 'generated', (int)$current['id']]
                    );
                    $lineId = (int)$current['id'];
                    if (!$changed) {
                        continue;
                    }
                } else {
                    execute_sql(
                        'INSERT INTO dgen_exchange_draft_lines (draft_id, draft_beat_id, speaker_slot, speaker, body, stage_direction, is_locked, status) VALUES (?,?,?,?,?,?,?,?)',
                        [$draftId, (int)$beat['id'], $slot, $speaker, $body, $stage, $locked, $sourceType === 'manual' ? 'edited' : 'generated']
                    );
                    $lineId = (int)$pdo->lastInsertId();
                }
                execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=0 WHERE draft_line_id=?', [$lineId]);
                $version = row('SELECT COALESCE(MAX(version_number),0)+1 AS next_version FROM dgen_exchange_draft_line_versions WHERE draft_line_id=?', [$lineId]);
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_line_versions (draft_line_id, generation_id, version_number, speaker_slot, speaker, body, stage_direction, source_type, is_selected) VALUES (?,?,?,?,?,?,?,?,1)',
                    [$lineId, $generationId, (int)($version['next_version'] ?? 1), $slot, $speaker, $body, $stage, $sourceType]
                );
            }
            if ($requireComplete && count($seen) !== count($byKey)) {
                throw new RuntimeException('Dialogue must return exactly one line for every active beat.');
            }
            $lineCount = (int)(row('SELECT COUNT(*) AS total FROM dgen_exchange_draft_lines l JOIN dgen_exchange_draft_beats b ON b.id=l.draft_beat_id WHERE l.draft_id=? AND b.is_active=1', [$draftId])['total'] ?? 0);
            $status = !empty($draft['promoted_exchange_id']) ? 'out_of_sync' : ($lineCount === count($byKey) && $lineCount > 0 ? 'dialogue_ready' : 'beats_ready');
            execute_sql('UPDATE dgen_exchange_drafts SET workflow_status=?, row_version=row_version+1 WHERE id=?', [$status, $draftId]);
            if ($manageTransaction) {
                $pdo->commit();
            }
            return $this->load($draftId);
        } catch (Throwable $e) {
            if ($manageTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function saveStackLines(array $groups): array
    {
        if (!$groups) {
            throw new RuntimeException('At least one exchange dialogue group is required.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $saved = [];
            foreach ($groups as $group) {
                if (!is_array($group)) {
                    throw new RuntimeException('Invalid exchange dialogue group.');
                }
                $draftId = (int)($group['draft_id'] ?? 0);
                $saved[] = $this->saveLines(
                    $draftId,
                    is_array($group['lines'] ?? null) ? $group['lines'] : [],
                    true,
                    null,
                    'generated',
                    false
                );
            }
            $pdo->commit();
            return ['drafts' => $saved];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function selectLineVersion(int $draftId, int $lineId, int $versionId): array
    {
        $line = row('SELECT * FROM dgen_exchange_draft_lines WHERE id=? AND draft_id=?', [$lineId, $draftId]);
        $version = row('SELECT * FROM dgen_exchange_draft_line_versions WHERE id=? AND draft_line_id=?', [$versionId, $lineId]);
        if (!$line || !$version) {
            throw new RuntimeException('Dialogue version not found.');
        }
        execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=0 WHERE draft_line_id=?', [$lineId]);
        execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=1 WHERE id=?', [$versionId]);
        execute_sql(
            'UPDATE dgen_exchange_draft_lines SET speaker_slot=?, speaker=?, body=?, stage_direction=?, status="edited", row_version=row_version+1 WHERE id=?',
            [$version['speaker_slot'], $version['speaker'], $version['body'], null, $lineId]
        );
        execute_sql('UPDATE dgen_exchange_drafts SET workflow_status=IF(promoted_exchange_id IS NULL,"dialogue_ready","out_of_sync"), row_version=row_version+1 WHERE id=?', [$draftId]);
        return $this->load($draftId);
    }

    public function saveRowFieldVersion(
        int $draftId,
        string $beatKey,
        string $fieldKey,
        string $value,
        string $sourceType = 'manual',
        bool $makeCurrent = false,
        string $speakerSlot = ''
    ): array {
        $this->requireDraft($draftId);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $versionId = $this->storeRowFieldVersion($draftId, $beatKey, $fieldKey, $value, $sourceType, $makeCurrent, $speakerSlot);
            $pdo->commit();
            return ['version_id' => $versionId, 'bundle' => $this->load($draftId)];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setRowLock(int $draftId, string $beatKey, bool $locked): array
    {
        $this->requireDraft($draftId);
        $beat = row('SELECT id FROM dgen_exchange_draft_beats WHERE draft_id=? AND beat_key=? AND is_active=1 LIMIT 1', [$draftId, $beatKey]);
        if (!$beat) {
            throw new RuntimeException('Exchange row not found.');
        }
        execute_sql('UPDATE dgen_exchange_draft_beats SET is_locked=?, row_version=row_version+1 WHERE id=?', [$locked ? 1 : 0, (int)$beat['id']]);
        $this->markDraftChanged($draftId);
        return $this->load($draftId);
    }

    public function setRowFieldLock(int $draftId, string $beatKey, string $fieldKey, bool $locked): array
    {
        $this->requireDraft($draftId);
        $beat = row('SELECT id FROM dgen_exchange_draft_beats WHERE draft_id=? AND beat_key=? AND is_active=1 LIMIT 1', [$draftId, $beatKey]);
        if (!$beat) {
            throw new RuntimeException('Exchange row not found.');
        }
        if ($fieldKey === 'dialogue') {
            $line = row('SELECT id FROM dgen_exchange_draft_lines WHERE draft_id=? AND draft_beat_id=? LIMIT 1', [$draftId, (int)$beat['id']]);
            if (!$line) {
                throw new RuntimeException('Add dialogue before locking this field.');
            }
            execute_sql('UPDATE dgen_exchange_draft_lines SET is_locked=?, row_version=row_version+1 WHERE id=?', [$locked ? 1 : 0, (int)$line['id']]);
        } elseif ($fieldKey === 'structural_beat') {
            execute_sql('UPDATE dgen_exchange_draft_beats SET original_beat_locked=?, row_version=row_version+1 WHERE id=?', [$locked ? 1 : 0, (int)$beat['id']]);
        } elseif ($fieldKey === 'adapted_beat') {
            execute_sql('UPDATE dgen_exchange_draft_beats SET adapted_beat_locked=?, row_version=row_version+1 WHERE id=?', [$locked ? 1 : 0, (int)$beat['id']]);
        } else {
            throw new RuntimeException('Unknown exchange row field.');
        }
        $this->markDraftChanged($draftId);
        return $this->load($draftId);
    }

    public function selectRowFieldVersion(int $draftId, string $beatKey, string $fieldKey, int $versionId): array
    {
        $this->requireDraft($draftId);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $this->selectStoredRowFieldVersion($draftId, $beatKey, $fieldKey, $versionId);
            $pdo->commit();
            return $this->load($draftId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function applyRowFieldVersions(int $draftId, array $changes): array
    {
        $this->requireDraft($draftId);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            foreach ($changes as $change) {
                if (!is_array($change)) {
                    continue;
                }
                $beatKey = trim((string)($change['beat_key'] ?? ''));
                $fieldKey = trim((string)($change['field_key'] ?? ''));
                $versionId = (int)($change['version_id'] ?? 0);
                if ($versionId > 0) {
                    $this->selectStoredRowFieldVersion($draftId, $beatKey, $fieldKey, $versionId);
                    continue;
                }
                $this->storeRowFieldVersion(
                    $draftId,
                    $beatKey,
                    $fieldKey,
                    (string)($change['value'] ?? ''),
                    (string)($change['source_type'] ?? 'ai_cluster'),
                    true,
                    (string)($change['speaker_slot'] ?? '')
                );
            }
            $pdo->commit();
            return $this->load($draftId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function storeRowFieldVersion(
        int $draftId,
        string $beatKey,
        string $fieldKey,
        string $value,
        string $sourceType,
        bool $makeCurrent,
        string $speakerSlot
    ): int {
        $allowed = ['structural_beat', 'dialogue', 'adapted_beat'];
        if (!in_array($fieldKey, $allowed, true)) {
            throw new RuntimeException('Unknown exchange row field.');
        }
        $beat = row('SELECT * FROM dgen_exchange_draft_beats WHERE draft_id=? AND beat_key=? AND is_active=1 LIMIT 1', [$draftId, $beatKey]);
        if (!$beat) {
            throw new RuntimeException('Exchange row not found.');
        }
        $value = trim($value);
        $sourceType = trim($sourceType) !== '' ? mb_substr(trim($sourceType), 0, 40) : 'manual';
        if ($fieldKey === 'dialogue') {
            $line = row('SELECT * FROM dgen_exchange_draft_lines WHERE draft_id=? AND draft_beat_id=? LIMIT 1', [$draftId, (int)$beat['id']]);
            if (($line && !empty($line['is_locked']) || !empty($beat['is_locked'])) && (!$line || $value !== (string)$line['body'])) {
                throw new RuntimeException('Unlock this row before adding a different dialogue version.');
            }
            $slot = $this->slot($speakerSlot !== '' ? $speakerSlot : ($line['speaker_slot'] ?? $beat['speaker_slot'] ?? ''));
            $speaker = trim((string)($line['speaker'] ?? ''));
            if ($speaker === '' && $slot !== '') {
                $draft = $this->requireDraft($draftId);
                $map = json_decode((string)($draft['speaker_map_json'] ?? '{}'), true) ?: [];
                $speaker = trim((string)($map[$slot]['name'] ?? ''));
            }
            if (!$line) {
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_lines (draft_id, draft_beat_id, speaker_slot, speaker, body, stage_direction, is_locked, status) VALUES (?,?,?,?,?,NULL,0,?)',
                    [$draftId, (int)$beat['id'], $slot, $speaker, $value, $sourceType === 'manual' ? 'edited' : 'generated']
                );
                $lineId = (int)db()->lastInsertId();
                $makeCurrent = true;
            } else {
                $lineId = (int)$line['id'];
            }
            $existing = row('SELECT id FROM dgen_exchange_draft_line_versions WHERE draft_line_id=? AND body=? ORDER BY version_number DESC LIMIT 1', [$lineId, $value]);
            if ($existing) {
                $versionId = (int)$existing['id'];
                if ($makeCurrent) {
                    $this->selectStoredRowFieldVersion($draftId, $beatKey, $fieldKey, $versionId);
                }
                return $versionId;
            }
            if ($makeCurrent) {
                execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=0 WHERE draft_line_id=?', [$lineId]);
            }
            $next = row('SELECT COALESCE(MAX(version_number),0)+1 AS next_version FROM dgen_exchange_draft_line_versions WHERE draft_line_id=?', [$lineId]);
            execute_sql(
                'INSERT INTO dgen_exchange_draft_line_versions (draft_line_id, version_number, speaker_slot, speaker, body, stage_direction, source_type, is_selected) VALUES (?,?,?,?,?,NULL,?,?)',
                [$lineId, (int)($next['next_version'] ?? 1), $slot, $speaker, $value, $sourceType, $makeCurrent ? 1 : 0]
            );
            $versionId = (int)db()->lastInsertId();
            if ($makeCurrent) {
                execute_sql('UPDATE dgen_exchange_draft_lines SET speaker_slot=?, speaker=?, body=?, status="edited", row_version=row_version+1 WHERE id=?', [$slot, $speaker, $value, $lineId]);
                $this->markDraftChanged($draftId);
            }
            return $versionId;
        }

        $column = $fieldKey === 'structural_beat' ? 'original_beat' : 'adapted_beat';
        $fieldLocked = $fieldKey === 'structural_beat' ? !empty($beat['original_beat_locked']) : !empty($beat['adapted_beat_locked']);
        if ((!empty($beat['is_locked']) || $fieldLocked) && $value !== (string)($beat[$column] ?? '')) {
            throw new RuntimeException('Unlock this row before adding a different beat version.');
        }
        $existing = row('SELECT id FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key=? AND body=? ORDER BY version_number DESC LIMIT 1', [(int)$beat['id'], $fieldKey, $value]);
        if ($existing) {
            $versionId = (int)$existing['id'];
            if ($makeCurrent) {
                $this->selectStoredRowFieldVersion($draftId, $beatKey, $fieldKey, $versionId);
            }
            return $versionId;
        }
        if ($makeCurrent) {
            execute_sql('UPDATE dgen_exchange_draft_beat_field_versions SET is_selected=0 WHERE draft_beat_id=? AND field_key=?', [(int)$beat['id'], $fieldKey]);
        }
        $next = row('SELECT COALESCE(MAX(version_number),0)+1 AS next_version FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key=?', [(int)$beat['id'], $fieldKey]);
        execute_sql(
            'INSERT INTO dgen_exchange_draft_beat_field_versions (draft_beat_id, field_key, version_number, body, source_type, is_selected) VALUES (?,?,?,?,?,?)',
            [(int)$beat['id'], $fieldKey, (int)($next['next_version'] ?? 1), $value, $sourceType, $makeCurrent ? 1 : 0]
        );
        $versionId = (int)db()->lastInsertId();
        if ($makeCurrent) {
            execute_sql('UPDATE dgen_exchange_draft_beats SET ' . $column . '=?, row_version=row_version+1 WHERE id=?', [$value, (int)$beat['id']]);
            $this->markDraftChanged($draftId);
        }
        return $versionId;
    }

    private function selectStoredRowFieldVersion(int $draftId, string $beatKey, string $fieldKey, int $versionId): void
    {
        $beat = row('SELECT * FROM dgen_exchange_draft_beats WHERE draft_id=? AND beat_key=? AND is_active=1 LIMIT 1', [$draftId, $beatKey]);
        if (!$beat) {
            throw new RuntimeException('Exchange row not found.');
        }
        if ($fieldKey === 'dialogue') {
            $line = row('SELECT * FROM dgen_exchange_draft_lines WHERE draft_id=? AND draft_beat_id=? LIMIT 1', [$draftId, (int)$beat['id']]);
            $version = $line ? row('SELECT * FROM dgen_exchange_draft_line_versions WHERE id=? AND draft_line_id=?', [$versionId, (int)$line['id']]) : null;
            if (!$line || !$version) {
                throw new RuntimeException('Dialogue version not found.');
            }
            if ((!empty($line['is_locked']) || !empty($beat['is_locked'])) && (string)$version['body'] !== (string)$line['body']) {
                throw new RuntimeException('Unlock this row before changing dialogue versions.');
            }
            execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=0 WHERE draft_line_id=?', [(int)$line['id']]);
            execute_sql('UPDATE dgen_exchange_draft_line_versions SET is_selected=1 WHERE id=?', [$versionId]);
            execute_sql('UPDATE dgen_exchange_draft_lines SET speaker_slot=?, speaker=?, body=?, stage_direction=NULL, status="edited", row_version=row_version+1 WHERE id=?', [$version['speaker_slot'], $version['speaker'], $version['body'], (int)$line['id']]);
            $this->markDraftChanged($draftId);
            return;
        }
        if (!in_array($fieldKey, ['structural_beat', 'adapted_beat'], true)) {
            throw new RuntimeException('Unknown exchange row field.');
        }
        $version = row('SELECT * FROM dgen_exchange_draft_beat_field_versions WHERE id=? AND draft_beat_id=? AND field_key=?', [$versionId, (int)$beat['id'], $fieldKey]);
        if (!$version) {
            throw new RuntimeException('Beat version not found.');
        }
        $column = $fieldKey === 'structural_beat' ? 'original_beat' : 'adapted_beat';
        $fieldLocked = $fieldKey === 'structural_beat' ? !empty($beat['original_beat_locked']) : !empty($beat['adapted_beat_locked']);
        if ((!empty($beat['is_locked']) || $fieldLocked) && (string)$version['body'] !== (string)($beat[$column] ?? '')) {
            throw new RuntimeException('Unlock this row before changing beat versions.');
        }
        execute_sql('UPDATE dgen_exchange_draft_beat_field_versions SET is_selected=0 WHERE draft_beat_id=? AND field_key=?', [(int)$beat['id'], $fieldKey]);
        execute_sql('UPDATE dgen_exchange_draft_beat_field_versions SET is_selected=1 WHERE id=?', [$versionId]);
        execute_sql('UPDATE dgen_exchange_draft_beats SET ' . $column . '=?, row_version=row_version+1 WHERE id=?', [(string)$version['body'], (int)$beat['id']]);
        $this->markDraftChanged($draftId);
    }

    private function ensureBeatFieldVersions(array $beats): void
    {
        foreach ($beats as $beat) {
            foreach (['structural_beat' => 'original_beat', 'adapted_beat' => 'adapted_beat'] as $fieldKey => $column) {
                $current = (string)($beat[$column] ?? '');
                $selected = row('SELECT * FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key=? AND is_selected=1 ORDER BY version_number DESC LIMIT 1', [(int)$beat['id'], $fieldKey]);
                if ($selected && (string)$selected['body'] === $current) {
                    continue;
                }
                execute_sql('UPDATE dgen_exchange_draft_beat_field_versions SET is_selected=0 WHERE draft_beat_id=? AND field_key=?', [(int)$beat['id'], $fieldKey]);
                $next = row('SELECT COALESCE(MAX(version_number),0)+1 AS next_version FROM dgen_exchange_draft_beat_field_versions WHERE draft_beat_id=? AND field_key=?', [(int)$beat['id'], $fieldKey]);
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_beat_field_versions (draft_beat_id, field_key, version_number, body, source_type, is_selected) VALUES (?,?,?,?,"current_sync",1)',
                    [(int)$beat['id'], $fieldKey, (int)($next['next_version'] ?? 1), $current]
                );
            }
        }
    }

    private function markDraftChanged(int $draftId): void
    {
        execute_sql('UPDATE dgen_exchange_drafts SET workflow_status=IF(promoted_exchange_id IS NULL,workflow_status,"out_of_sync"), row_version=row_version+1 WHERE id=?', [$draftId]);
    }

    public function promote(int $draftId): array
    {
        $bundle = $this->load($draftId);
        $draft = $bundle['draft'];
        $beats = array_values(array_filter($bundle['beats'], static fn(array $beat): bool => !empty($beat['is_active'])));
        if (!$beats) {
            throw new RuntimeException('Add at least one beat before stacking this draft.');
        }
        foreach ($beats as $beat) {
            if (trim((string)($beat['adapted_beat'] ?? '')) === '') {
                throw new RuntimeException('Adapt every active beat before stacking this draft.');
            }
        }
        $exchangeId = (int)($draft['promoted_exchange_id'] ?? 0);
        $createdExchange = false;
        $createdPlanId = 0;
        try {
            if ($exchangeId <= 0) {
                $plan = row('SELECT * FROM scene_exchange_plans WHERE scene_id=? AND is_current=1 ORDER BY id DESC LIMIT 1', [(int)$draft['scene_id']]);
                if (!$plan) {
                    $createdPlanId = Repository::saveSceneExchangePlan((int)$draft['scene_id'], null, 'Dialogue Generator exchange stack', [[
                        'order' => 1,
                        'label' => (string)$draft['title'],
                        'target_line_count' => count($beats),
                    ]], 'web-ui', 'Created from persistent exchange drafts.', true);
                    $created = Repository::exchangePlanWithExchanges($createdPlanId);
                    $exchangeId = (int)($created['exchanges'][0]['id'] ?? 0);
                } else {
                    $next = (int)(row('SELECT COALESCE(MAX(exchange_order),0)+1 AS next_order FROM scene_exchanges WHERE plan_id=?', [(int)$plan['id']])['next_order'] ?? 1);
                    execute_sql(
                        'INSERT INTO scene_exchanges (plan_id, scene_id, exchange_order, label, target_line_count, status) VALUES (?,?,?,?,?,"active")',
                        [(int)$plan['id'], (int)$draft['scene_id'], $next, (string)$draft['title'], count($beats)]
                    );
                    $exchangeId = (int)db()->lastInsertId();
                }
                $createdExchange = true;
            }
            if ($exchangeId <= 0 || !Repository::findExchangeById($exchangeId)) {
                throw new RuntimeException('The stacked exchange could not be created.');
            }
            $snapshot = $draft['recipe_snapshot'];
            Repository::saveExchangeRecipe($exchangeId, [
                'parent_scene_recipe_id' => (int)($draft['source_recipe_id'] ?? 0) ?: null,
                'template_id' => (int)($draft['source_template_id'] ?? 0) ?: null,
                'label' => (string)($snapshot['title'] ?? $draft['title']),
                'category' => 'exchange_recipe',
                'use_for' => (string)($snapshot['summary'] ?? $snapshot['use_for'] ?? ''),
                'beats' => array_map(static fn(array $beat): string => (string)$beat['original_beat'], $beats),
                'tailored_beats' => array_map(static fn(array $beat): string => (string)$beat['adapted_beat'], $beats),
            ], 'web-ui', true);
            $canonicalBeats = Repository::saveExchangeBeats($exchangeId, array_map(static fn(array $beat): array => [
                'beat_key' => (string)$beat['beat_key'],
                'source_beat_order' => $beat['source_beat_order'],
                'beat_order' => $beat['beat_order'],
                'speaker_slot' => $beat['speaker_slot'],
                'recipe_beat' => $beat['original_beat'],
                'adapted_beat' => $beat['adapted_beat'],
                'is_active' => 1,
            ], $beats), 'web-ui', true);
            $canonicalByKey = [];
            foreach ($canonicalBeats as $beat) {
                $canonicalByKey[(string)$beat['beat_key']] = $beat;
            }
            if ($bundle['lines']) {
                $dialogue = [];
                foreach ($bundle['lines'] as $index => $line) {
                    $canonical = $canonicalByKey[(string)$line['beat_key']] ?? null;
                    if (!$canonical) {
                        throw new RuntimeException('A draft dialogue line lost its canonical beat identity.');
                    }
                    $dialogue[] = [
                        'order' => $index + 1,
                        'exchange_beat_id' => (int)$canonical['id'],
                        'beat_key' => (string)$canonical['beat_key'],
                        'speaker_slot' => (string)$line['speaker_slot'],
                        'speaker' => (string)$line['speaker'],
                        'beat_label' => (string)$line['adapted_beat'],
                        'line' => (string)$line['body'],
                        'stage_direction' => '',
                        'locked' => !empty($line['is_locked']),
                    ];
                }
                Repository::saveExchangeDialogue($exchangeId, 'Dialogue Generator draft ' . date('Y-m-d H:i'), $dialogue, 'web-ui', 'Projected from persistent draft #' . $draftId, true);
            }
            execute_sql('UPDATE scene_exchanges SET label=?, target_line_count=? WHERE id=?', [(string)$draft['title'], count($beats), $exchangeId]);
            execute_sql('UPDATE dgen_exchange_drafts SET promoted_exchange_id=?, workflow_status="synced", row_version=row_version+1 WHERE id=?', [$exchangeId, $draftId]);
            return $this->load($draftId) + ['stack' => $this->stackForScene((int)$draft['scene_id'])];
        } catch (Throwable $e) {
            if ($createdExchange && $exchangeId > 0) {
                execute_sql('DELETE FROM scene_exchanges WHERE id=?', [$exchangeId]);
            }
            if ($createdPlanId > 0) {
                execute_sql('DELETE FROM scene_exchange_plans WHERE id=?', [$createdPlanId]);
            }
            throw $e;
        }
    }

    public function saveSceneVersion(int $sceneId): array
    {
        if (!Repository::findScene($sceneId)) {
            throw new RuntimeException('Scene not found.');
        }
        $this->backfillScene($sceneId);
        $drafts = rows(
            'SELECT d.id, d.title, d.workflow_status, d.promoted_exchange_id,
                    COUNT(DISTINCT CASE WHEN b.is_active=1 THEN b.id END) AS beat_count,
                    COUNT(DISTINCT CASE WHEN b.is_active=1 AND TRIM(COALESCE(b.adapted_beat,""))<>"" THEN b.id END) AS adapted_count,
                    COUNT(DISTINCT CASE WHEN b.is_active=1 AND l.id IS NOT NULL THEN l.id END) AS line_count
             FROM dgen_exchange_drafts d
             LEFT JOIN dgen_exchange_draft_beats b ON b.draft_id=d.id
             LEFT JOIN dgen_exchange_draft_lines l ON l.draft_id=d.id AND l.draft_beat_id=b.id
             LEFT JOIN scene_exchanges se ON se.id=d.promoted_exchange_id
             WHERE d.scene_id=? AND d.is_archived=0
             GROUP BY d.id
             HAVING beat_count > 0
             ORDER BY CASE WHEN d.promoted_exchange_id IS NULL THEN 1 ELSE 0 END, COALESCE(se.exchange_order, 9999), d.updated_at ASC, d.id ASC',
            [$sceneId]
        );
        if (!$drafts) {
            throw new RuntimeException('No exchange drafts with beats are available to save.');
        }
        $pendingDrafts = array_values(array_filter($drafts, static fn(array $draft): bool =>
            empty($draft['promoted_exchange_id']) || (string)$draft['workflow_status'] !== 'synced'
        ));
        foreach ($pendingDrafts as $draft) {
            $beatCount = (int)$draft['beat_count'];
            if ((int)$draft['adapted_count'] !== $beatCount) {
                throw new RuntimeException('Adapt every beat before saving scene version: ' . (string)$draft['title']);
            }
            if ((int)$draft['line_count'] !== $beatCount) {
                throw new RuntimeException('Add one dialogue line for every beat before saving scene version: ' . (string)$draft['title']);
            }
        }
        foreach ($pendingDrafts as $draft) {
            $this->promote((int)$draft['id']);
        }
        $data = $this->listForScene($sceneId);
        $data['saved_count'] = count($pendingDrafts);
        return $data;
    }

    public function reorderStack(int $sceneId, array $draftIds): array
    {
        $this->backfillScene($sceneId);
        $drafts = rows('SELECT id, promoted_exchange_id FROM dgen_exchange_drafts WHERE scene_id=? AND is_archived=0 AND promoted_exchange_id IS NOT NULL', [$sceneId]);
        $byId = [];
        foreach ($drafts as $draft) {
            $byId[(int)$draft['id']] = (int)$draft['promoted_exchange_id'];
        }
        $ids = array_values(array_unique(array_map('intval', $draftIds)));
        if (count($ids) !== count($byId) || array_diff($ids, array_keys($byId))) {
            throw new RuntimeException('The stack order is incomplete or stale.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            foreach ($ids as $index => $draftId) {
                execute_sql('UPDATE scene_exchanges SET exchange_order=? WHERE id=?', [-($index + 1), $byId[$draftId]]);
            }
            foreach ($ids as $index => $draftId) {
                execute_sql('UPDATE scene_exchanges SET exchange_order=? WHERE id=?', [$index + 1, $byId[$draftId]]);
            }
            $pdo->commit();
            return $this->stackForScene($sceneId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function archive(int $draftId): array
    {
        $draft = $this->requireDraft($draftId);
        if (!empty($draft['promoted_exchange_id'])) {
            execute_sql('UPDATE scene_exchanges SET status="deprecated" WHERE id=?', [(int)$draft['promoted_exchange_id']]);
        }
        execute_sql('UPDATE dgen_exchange_drafts SET is_archived=1, workflow_status="archived", row_version=row_version+1 WHERE id=?', [$draftId]);
        return $this->listForScene((int)$draft['scene_id']);
    }

    public function saveGeneralizedRecipe(string $title, array $beats, string $useFor = ''): array
    {
        $clean = array_values(array_filter(array_map(static fn($beat): string => trim((string)$beat), $beats)));
        if (trim($title) === '' || !$clean) {
            throw new RuntimeException('A recipe title and at least one generalized beat are required.');
        }
        $id = Repository::saveExchangeRecipeTemplate([
            'title' => trim($title),
            'label' => trim($title),
            'slug' => strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) . '-' . substr(bin2hex(random_bytes(4)), 0, 8),
            'category' => 'exchange_recipe',
            'use_for' => trim($useFor),
            'beats' => $clean,
            'is_active' => 1,
        ], 'web-ui');
        return row('SELECT * FROM exchange_recipe_templates WHERE id=?', [$id]) ?: [];
    }

    private function stackForScene(int $sceneId): array
    {
        return rows(
            'SELECT d.id AS draft_id, d.draft_key, d.title, d.workflow_status, d.row_version,
                    se.id AS exchange_id, se.exchange_order, se.status,
                    COUNT(DISTINCT CASE WHEN b.is_active=1 THEN b.id END) AS beat_count,
                    COUNT(DISTINCT l.id) AS line_count
             FROM dgen_exchange_drafts d
             JOIN scene_exchanges se ON se.id=d.promoted_exchange_id
             JOIN scene_exchange_plans p ON p.id=se.plan_id AND p.is_current=1
             LEFT JOIN dgen_exchange_draft_beats b ON b.draft_id=d.id
             LEFT JOIN dgen_exchange_draft_lines l ON l.draft_id=d.id
             WHERE d.scene_id=? AND d.is_archived=0 AND se.status<>"deprecated"
             GROUP BY d.id, se.id
             ORDER BY se.exchange_order ASC',
            [$sceneId]
        );
    }

    private function backfillScene(int $sceneId): void
    {
        $exchanges = rows(
            'SELECT se.* FROM scene_exchanges se
             JOIN scene_exchange_plans p ON p.id=se.plan_id AND p.is_current=1
             LEFT JOIN dgen_exchange_drafts d ON d.promoted_exchange_id=se.id
             WHERE se.scene_id=? AND d.id IS NULL
             ORDER BY se.exchange_order',
            [$sceneId]
        );
        foreach ($exchanges as $exchange) {
            $recipe = Repository::exchangeRecipeForExchange((int)$exchange['id']);
            $canonicalBeats = Repository::exchangeBeats((int)$exchange['id'], true);
            $snapshot = [
                'kind' => 'canonical',
                'title' => (string)($recipe['label'] ?? $exchange['label']),
                'summary' => (string)($recipe['use_for'] ?? ''),
                'beats' => array_map(static fn(array $beat): string => (string)($beat['recipe_beat'] ?? ''), $canonicalBeats),
            ];
            execute_sql(
                'INSERT INTO dgen_exchange_drafts (draft_key, scene_id, title, source_recipe_id, source_template_id, recipe_snapshot_json, workflow_status, promoted_exchange_id, created_by) VALUES (?,?,?,?,?,?,?,?,?)',
                [$this->key('draft'), $sceneId, (string)$exchange['label'], $recipe['parent_scene_recipe_id'] ?? null, $recipe['template_id'] ?? null, $this->json($snapshot), 'synced', (int)$exchange['id'], 'backfill']
            );
            $draftId = (int)db()->lastInsertId();
            $canonicalToDraft = [];
            foreach ($canonicalBeats as $beat) {
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_beats (draft_id, beat_key, source_beat_order, beat_order, speaker_slot, original_beat, adapted_beat, is_active) VALUES (?,?,?,?,?,?,?,?)',
                    [$draftId, (string)$beat['beat_key'], $beat['source_beat_order'], $beat['beat_order'], $beat['speaker_slot'], $beat['recipe_beat'], $beat['adapted_beat'], !empty($beat['is_active']) ? 1 : 0]
                );
                $canonicalToDraft[(int)$beat['id']] = (int)db()->lastInsertId();
            }
            $dialogue = Repository::latestExchangeDialogue((int)$exchange['id'], 300);
            foreach (($dialogue['lines'] ?? []) as $line) {
                $draftBeatId = $canonicalToDraft[(int)($line['exchange_beat_id'] ?? 0)] ?? 0;
                if ($draftBeatId <= 0 || trim((string)($line['body'] ?? '')) === '') {
                    continue;
                }
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_lines (draft_id, draft_beat_id, speaker, body, stage_direction, is_locked, status) VALUES (?,?,?,?,?,?,?)',
                    [$draftId, $draftBeatId, (string)$line['speaker'], (string)$line['body'], null, !empty($line['is_locked']) ? 1 : 0, 'accepted']
                );
                $lineId = (int)db()->lastInsertId();
                execute_sql(
                    'INSERT INTO dgen_exchange_draft_line_versions (draft_line_id, version_number, speaker, body, stage_direction, source_type, is_selected) VALUES (?,1,?,?,?,?,1)',
                    [$lineId, (string)$line['speaker'], (string)$line['body'], null, 'backfill']
                );
            }
        }
    }

    private function recipeSnapshot(string $kind, int $id): array
    {
        if ($kind === 'recipe') {
            $recipe = row('SELECT * FROM recipes WHERE id=? LIMIT 1', [$id]);
            if (!$recipe) {
                throw new RuntimeException('Recipe not found.');
            }
            return [
                'kind' => 'recipe',
                'id' => $id,
                'title' => (string)$recipe['title'],
                'summary' => (string)($recipe['summary'] ?? ''),
                'beats' => $this->beatTexts($recipe['abstract_beats_json'] ?? '[]'),
            ];
        }
        if ($kind === 'template') {
            $recipe = row('SELECT * FROM exchange_recipe_templates WHERE id=? AND is_active=1 LIMIT 1', [$id]);
            if (!$recipe) {
                throw new RuntimeException('Exchange recipe template not found.');
            }
            return [
                'kind' => 'template',
                'id' => $id,
                'title' => (string)$recipe['title'],
                'summary' => (string)($recipe['use_for'] ?? ''),
                'required_pivot' => (string)($recipe['required_pivot'] ?? ''),
                'risk_notes' => (string)($recipe['risk_notes'] ?? ''),
                'beats' => $this->beatTexts($recipe['beats_json'] ?? '[]'),
            ];
        }
        return ['kind' => 'none', 'id' => null, 'title' => 'Blank exchange draft', 'summary' => '', 'beats' => []];
    }

    private function beatTexts(mixed $value): array
    {
        $beats = is_array($value) ? $value : json_decode((string)$value, true);
        if (!is_array($beats)) {
            return [];
        }
        $out = [];
        foreach ($beats as $beat) {
            $text = is_array($beat) ? (string)($beat['label'] ?? $beat['beat'] ?? '') : (string)$beat;
            if (trim($text) !== '') {
                $out[] = trim($text);
            }
        }
        return $out;
    }

    private function requireDraft(int $draftId): array
    {
        $draft = row('SELECT * FROM dgen_exchange_drafts WHERE id=? AND is_archived=0 LIMIT 1', [$draftId]);
        if (!$draft) {
            throw new RuntimeException('Exchange draft not found.');
        }
        return $draft;
    }

    private function key(string $prefix): string
    {
        return $prefix . '_' . bin2hex(random_bytes(16));
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    }

    private function slot(mixed $value): ?string
    {
        $slot = strtoupper(trim((string)$value));
        return in_array($slot, ['A', 'B', 'C', 'D'], true) ? $slot : null;
    }
}
