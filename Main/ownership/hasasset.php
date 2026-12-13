<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

header('Content-Type: text/plain');

$userId  = (int)($_GET['userId'] ?? 0);
$assetId = (int)($_GET['assetId'] ?? 0);

if ($userId <= 0 || $assetId <= 0) {
    exit('false');
}

$stmt = $conn->prepare("
    SELECT COUNT(*) FROM inventory
    WHERE \"UserId\" = :uid AND \"AssetId\" = :aid
");
$stmt->execute([':uid' => $userId, ':aid' => $assetId]);
$owns = (int)$stmt->fetchColumn() > 0;

exit($owns ? 'true' : 'false');