<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

header('Content-Type: application/json');

$assetId = (int)($_GET['assetId'] ?? 0);
if ($assetId <= 0) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid assetId']));
}

$stmt = $conn->prepare("
    SELECT a.*, u.username FROM assets a
    LEFT JOIN users u ON u.id = a.\"OwnerId\"
    WHERE a.\"AssetId\" = :id
    LIMIT 1
");
$stmt->execute([':id' => $assetId]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    http_response_code(404);
    exit(json_encode(['error' => 'Asset not found']));
}

exit(json_encode([
    'AssetId'                => (int)$asset['AssetId'],
    'ProductId'              => (int)$asset['AssetId'],
    'Name'                   => $asset['Name'],
    'Description'            => $asset['Description'] ?? '',
    'AssetTypeId'            => (int)$asset['AssetType'],
    'Creator'                => [
        'Id'                 => (int)$asset['OwnerId'],
        'Name'               => $asset['username'] ?? 'Unknown',
        'CreatorType'        => 'User',
        'CreatorTargetId'    => (int)$asset['OwnerId'],
    ],
    'IconImageAssetId'       => 0,
    'Created'                => $asset['CreationDate'] ?? '',
    'Updated'                => $asset['UpdatedDate'] ?? '',
    'PriceInRobux'           => $asset['PriceInRobux'] !== null ? (int)$asset['PriceInRobux'] : null,
    'PriceInTickets'         => $asset['PriceInTickets'] !== null ? (int)$asset['PriceInTickets'] : null,
    'IsNew'                  => false,
    'IsForSale'              => (int)($asset['IsForSale'] ?? 0) > 0,
    'IsPublicDomain'         => false,
    'IsLimited'              => (bool)$asset['Limited'],
    'IsLimitedUnique'        => false,
    'Remaining'              => null,
    'Sales'                  => (int)($asset['TimesSold'] ?? 0),
    'MinimumMembershipLevel' => 0,
]));