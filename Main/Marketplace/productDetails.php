<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

header('Content-Type: application/json');

$productId = (int)($_GET['productId'] ?? 0);
if ($productId <= 0) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid productId']));
}

$stmt = $conn->prepare("
    SELECT p.*, u.username FROM products p
    LEFT JOIN users u ON u.id = p.creator_id
    WHERE p.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    exit(json_encode(['error' => 'Product not found']));
}

// get name/description from linked asset if present
$name = '';
$description = '';
if ($product['asset_id']) {
    $astmt = $conn->prepare("SELECT \"Name\", \"Description\" FROM assets WHERE \"AssetId\" = :id LIMIT 1");
    $astmt->execute([':id' => $product['asset_id']]);
    $asset = $astmt->fetch(PDO::FETCH_ASSOC);
    if ($asset) {
        $name        = $asset['Name'];
        $description = $asset['Description'] ?? '';
    }
}

exit(json_encode([
    'TargetId'               => (int)$product['id'],
    'ProductType'            => 'Developer Product',
    'AssetId'                => (int)($product['asset_id'] ?? 0),
    'ProductId'              => (int)$product['id'],
    'Name'                   => $name,
    'Description'            => $description,
    'AssetTypeId'            => (int)($product['asset_type_id'] ?? 0),
    'Creator'                => [
        'Id'                 => (int)$product['creator_id'],
        'Name'               => $product['username'] ?? 'Unknown',
        'CreatorType'        => 'User',
        'CreatorTargetId'    => (int)$product['creator_id'],
    ],
    'IconImageAssetId'       => 0,
    'Created'                => $product['created'] ?? '',
    'Updated'                => $product['updated'] ?? '',
    'PriceInRobux'           => $product['price_in_robux'] !== null ? (int)$product['price_in_robux'] : null,
    'PriceInTickets'         => $product['price_in_tickets'] !== null ? (int)$product['price_in_tickets'] : null,
    'IsNew'                  => false,
    'IsForSale'              => (bool)$product['is_for_sale'],
    'IsPublicDomain'         => (bool)$product['is_public_domain'],
    'IsLimited'              => false,
    'IsLimitedUnique'        => false,
    'Remaining'              => null,
    'Sales'                  => 0,
    'MinimumMembershipLevel' => 0,
]));