<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureExchangeTables();

$exchangeId = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : null;
$sceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : Repository::getCurrentSceneId();
$exchangeOrder = isset($_GET['exchange_order']) ? (int)$_GET['exchange_order'] : (isset($_GET['order']) ? (int)$_GET['order'] : null);
$mode = (string)($_GET['mode'] ?? 'thin');

json_response(Repository::buildExchangeWritingPacket($exchangeId, $sceneId, $exchangeOrder, $mode));
