<?php
declare(strict_types=1);

function sister_exchange_basic_status(string $status): string
{
    $allowed = ['active', 'experimental', 'deprecated', 'locked'];
    return in_array($status, $allowed, true) ? $status : 'active';
}

function sister_exchange_position_value(string $position, int $relativeExchangeId): string
{
    if ($relativeExchangeId <= 0) {
        return 'end:0';
    }
    return ($position === 'above' ? 'above' : 'below') . ':' . $relativeExchangeId;
}

function sister_exchange_parse_position(string $rawPosition): array
{
    $parts = explode(':', $rawPosition, 2);
    $position = $parts[0] ?? 'end';
    $relativeExchangeId = (int)($parts[1] ?? 0);
    if (!in_array($position, ['above', 'below', 'end'], true)) {
        $position = 'end';
    }
    if ($position === 'end') {
        $relativeExchangeId = 0;
    }
    return [$position, $relativeExchangeId];
}

function sister_exchange_shift_orders_for_insert(PDO $pdo, int $planId, int $insertOrder, int $batchId): void
{
    $affected = rows(
        'SELECT id, exchange_order FROM scene_exchanges WHERE plan_id = ? AND exchange_order >= ? ORDER BY exchange_order DESC',
        [$planId, $insertOrder]
    );
    if (!$affected) {
        return;
    }

    $beforeSnapshots = [];
    foreach ($affected as $exchange) {
        $beforeSnapshots[(int)$exchange['id']] = Repository::snapshotRecord('scene_exchanges', (int)$exchange['id']);
    }

    $tempStmt = $pdo->prepare('UPDATE scene_exchanges SET exchange_order = ? WHERE id = ?');
    foreach ($affected as $exchange) {
        $tempStmt->execute([-1000000 - (int)$exchange['exchange_order'], (int)$exchange['id']]);
    }

    $finalStmt = $pdo->prepare('UPDATE scene_exchanges SET exchange_order = ? WHERE id = ?');
    foreach ($affected as $exchange) {
        $exchangeId = (int)$exchange['id'];
        $finalStmt->execute([(int)$exchange['exchange_order'] + 1, $exchangeId]);
        Repository::logRevision(
            'scene_exchanges',
            $exchangeId,
            'update',
            $beforeSnapshots[$exchangeId] ?? null,
            Repository::snapshotRecord('scene_exchanges', $exchangeId),
            'web-ui',
            'sister-script',
            $batchId,
            'Shifted down by a sister-site exchange insertion.'
        );
    }
}

function sister_exchange_create(int $planId, int $sceneId, string $position, int $relativeExchangeId, array $data): int
{
    Repository::ensureRevisionTables();
    Repository::ensureExchangeTables();

    $plan = Repository::exchangePlanWithExchanges($planId);
    if (!$plan || (int)$plan['scene_id'] !== $sceneId) {
        throw new RuntimeException('Exchange plan is required.');
    }

    $insertOrder = 1;
    if ($position === 'above' || $position === 'below') {
        $relativeExchange = Repository::findExchangeById($relativeExchangeId);
        if (!$relativeExchange || (int)$relativeExchange['plan_id'] !== $planId || (int)$relativeExchange['scene_id'] !== $sceneId) {
            throw new RuntimeException('Select an exchange to place the new exchange beside.');
        }
        $insertOrder = (int)$relativeExchange['exchange_order'] + ($position === 'below' ? 1 : 0);
    } else {
        $maxRow = row('SELECT MAX(exchange_order) AS max_order FROM scene_exchanges WHERE plan_id = ?', [$planId]);
        $insertOrder = (int)($maxRow['max_order'] ?? 0) + 1;
    }
    $insertOrder = max(1, $insertOrder);

    $label = trim((string)($data['label'] ?? ''));
    if ($label === '') {
        $label = 'Exchange ' . $insertOrder;
    }

    $pdo = db();
    $batchId = Repository::createChangeBatch('Sister-site exchange insertion', 'web-ui', 'sister-script', 'Added a new exchange from the sister-site setup page.');
    try {
        $pdo->beginTransaction();
        sister_exchange_shift_orders_for_insert($pdo, $planId, $insertOrder, $batchId);

        $stmt = $pdo->prepare(
            'INSERT INTO scene_exchanges (plan_id, scene_id, exchange_order, label, target_line_count, summary, local_pressure, emotional_core, entry_state, exit_state, required_pivot, evidence_object, public_witnesses, deadline, song_pressure, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $planId,
            $sceneId,
            $insertOrder,
            $label,
            isset($data['target_line_count']) && $data['target_line_count'] !== '' ? (int)$data['target_line_count'] : null,
            trim((string)($data['summary'] ?? '')),
            trim((string)($data['local_pressure'] ?? '')),
            trim((string)($data['emotional_core'] ?? '')),
            trim((string)($data['entry_state'] ?? '')),
            trim((string)($data['exit_state'] ?? '')),
            trim((string)($data['required_pivot'] ?? '')),
            trim((string)($data['evidence_object'] ?? '')),
            trim((string)($data['public_witnesses'] ?? '')),
            trim((string)($data['deadline'] ?? '')),
            trim((string)($data['song_pressure'] ?? '')),
            sister_exchange_basic_status((string)($data['status'] ?? 'active')),
        ]);
        $exchangeId = (int)$pdo->lastInsertId();
        Repository::logRevision('scene_exchanges', $exchangeId, 'create', null, Repository::snapshotRecord('scene_exchanges', $exchangeId), 'web-ui', 'sister-script', $batchId);
        $pdo->commit();
        return $exchangeId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function sister_exchange_move(int $exchangeId, string $direction): array
{
    Repository::ensureRevisionTables();
    Repository::ensureExchangeTables();

    $exchange = Repository::findExchangeById($exchangeId);
    if (!$exchange) {
        throw new RuntimeException('Exchange not found.');
    }
    $operator = $direction === 'up' ? '<' : '>';
    $sort = $direction === 'up' ? 'DESC' : 'ASC';
    $neighbor = row(
        'SELECT * FROM scene_exchanges WHERE plan_id = ? AND exchange_order ' . $operator . ' ? ORDER BY exchange_order ' . $sort . ', id ' . $sort . ' LIMIT 1',
        [(int)$exchange['plan_id'], (int)$exchange['exchange_order']]
    );
    if (!$neighbor) {
        return $exchange;
    }

    $pdo = db();
    $batchId = Repository::createChangeBatch('Sister-site exchange reorder', 'web-ui', 'sister-script', 'Moved an exchange ' . ($direction === 'up' ? 'up' : 'down') . ' from the sister-site script page.');
    $beforeExchange = Repository::snapshotRecord('scene_exchanges', $exchangeId);
    $beforeNeighbor = Repository::snapshotRecord('scene_exchanges', (int)$neighbor['id']);
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE scene_exchanges SET exchange_order = ? WHERE id = ?');
        $stmt->execute([-1000000 - $exchangeId, $exchangeId]);
        $stmt->execute([(int)$exchange['exchange_order'], (int)$neighbor['id']]);
        $stmt->execute([(int)$neighbor['exchange_order'], $exchangeId]);
        Repository::logRevision('scene_exchanges', $exchangeId, 'update', $beforeExchange, Repository::snapshotRecord('scene_exchanges', $exchangeId), 'web-ui', 'sister-script', $batchId, 'Moved exchange order.');
        Repository::logRevision('scene_exchanges', (int)$neighbor['id'], 'update', $beforeNeighbor, Repository::snapshotRecord('scene_exchanges', (int)$neighbor['id']), 'web-ui', 'sister-script', $batchId, 'Moved exchange order.');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return Repository::findExchangeById($exchangeId) ?: $exchange;
}

function sister_exchange_delete(int $exchangeId): array
{
    Repository::ensureRevisionTables();
    Repository::ensureExchangeTables();

    $exchange = Repository::findExchangeById($exchangeId);
    if (!$exchange) {
        throw new RuntimeException('Exchange not found.');
    }
    $planId = (int)$exchange['plan_id'];
    $exchangeOrder = (int)$exchange['exchange_order'];
    $affected = rows(
        'SELECT id, exchange_order FROM scene_exchanges WHERE plan_id = ? AND exchange_order > ? ORDER BY exchange_order ASC',
        [$planId, $exchangeOrder]
    );

    $beforeDeleted = Repository::snapshotRecord('scene_exchanges', $exchangeId);
    $beforeSnapshots = [];
    foreach ($affected as $shiftedExchange) {
        $beforeSnapshots[(int)$shiftedExchange['id']] = Repository::snapshotRecord('scene_exchanges', (int)$shiftedExchange['id']);
    }

    $pdo = db();
    $batchId = Repository::createChangeBatch('Sister-site exchange deletion', 'web-ui', 'sister-script', 'Deleted an exchange from the sister-site script page.');
    try {
        $pdo->beginTransaction();
        $deleteStmt = $pdo->prepare('DELETE FROM scene_exchanges WHERE id = ?');
        $deleteStmt->execute([$exchangeId]);
        Repository::logRevision('scene_exchanges', $exchangeId, 'delete', $beforeDeleted, null, 'web-ui', 'sister-script', $batchId, 'Deleted exchange and cascaded dependent exchange records.');

        $shiftStmt = $pdo->prepare('UPDATE scene_exchanges SET exchange_order = ? WHERE id = ?');
        foreach ($affected as $shiftedExchange) {
            $shiftedExchangeId = (int)$shiftedExchange['id'];
            $shiftStmt->execute([(int)$shiftedExchange['exchange_order'] - 1, $shiftedExchangeId]);
            Repository::logRevision(
                'scene_exchanges',
                $shiftedExchangeId,
                'update',
                $beforeSnapshots[$shiftedExchangeId] ?? null,
                Repository::snapshotRecord('scene_exchanges', $shiftedExchangeId),
                'web-ui',
                'sister-script',
                $batchId,
                'Shifted up after a sister-site exchange deletion.'
            );
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $exchange;
}

function sister_exchange_set_current_recipe(int $exchangeId, int $recipeId): void
{
    Repository::ensureRevisionTables();
    Repository::ensureExchangeTables();
    Repository::setCurrentExchangeRecipe($exchangeId, $recipeId, 'web-ui');
}
