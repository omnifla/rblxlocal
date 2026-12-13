<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

$userId = (int) ($_GET['UserID'] ?? 0);
$userName = trim($_GET['UserName'] ?? '');
$allowSSL = filter_var($_GET['AllowSSL'] ?? false, FILTER_VALIDATE_BOOLEAN);
$scheme = $allowSSL ? 'https' : 'http';
$host = $_SERVER['SERVER_NAME'];
$base = $scheme . '://' . $host;

// resolve username to ID
if (!$userId && $userName) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(:u) LIMIT 1");
    $stmt->execute([':u' => $userName]);
    $userId = (int) ($stmt->fetchColumn() ?: 0);
}

header('Content-Type: text/plain');

$defaultColors = $base . '/Asset/BodyColors.ashx?userID=' . $userId;

if (!$userId) {
    exit($defaultColors);
}

$stmt = $conn->prepare("
    SELECT DISTINCT i.\"AssetId\"
    FROM inventory i
    JOIN assets a ON a.\"AssetId\" = i.\"AssetId\"
    WHERE i.\"UserId\" = :uid
    AND a.\"AssetType\" IN (2, 8, 11, 12, 17, 18, 19, 27, 28, 29, 30, 31, 32, 41, 42, 43, 44, 45, 46, 47)
    AND a.\"IsArchived\" = false
    LIMIT 10
");
$stmt->execute([':uid' => $userId]);
$assetIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

$response = $defaultColors;
foreach ($assetIds as $assetId) {
    $response .= ';' . $base . '/Asset?ID=' . (int) $assetId;
}

exit($response);