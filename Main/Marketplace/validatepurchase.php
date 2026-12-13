<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['isValid' => false, 'errorReason' => 'Method not allowed']));
}

$receipt = $_GET['receipt'] ?? '';
if (empty($receipt)) {
    http_response_code(400);
    exit(json_encode(['isValid' => false, 'errorReason' => 'Missing receipt']));
}

$stmt = $conn->prepare("
    SELECT pr.*, p.asset_id, p.price_in_robux
    FROM purchase_receipts pr
    JOIN products p ON p.id = pr.product_id
    WHERE pr.receipt = :receipt AND pr.is_validated = false
    LIMIT 1
");
$stmt->execute([':receipt' => $receipt]);
$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    exit(json_encode([
        'playerId'    => 0,
        'placeId'     => 0,
        'isValid'     => false,
        'productId'   => 0,
        'errorReason' => 'Receipt not found or already validated',
    ]));
}

$conn->prepare("UPDATE purchase_receipts SET is_validated = true, updated = NOW() WHERE receipt = :receipt")
     ->execute([':receipt' => $receipt]);

exit(json_encode([
    'playerId'      => (int)$purchase['user_id'],
    'placeId'       => (int)$purchase['place_id'],
    'isValid'       => true,
    'productId'     => (int)$purchase['product_id'],
    'purchaseToken' => $receipt,
    'errorReason'   => '',
]));