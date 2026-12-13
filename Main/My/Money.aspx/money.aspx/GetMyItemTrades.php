<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';
use Roblox\Authentication as Auth;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false]));
}

$user = Auth::GetAuthenticatedUserInfo();
if (!$user) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Not logged in']));
}

$input      = json_decode(file_get_contents('php://input'), true);
$statusType = $input['statustype'] ?? 'inbound';
$startIndex = (int)($input['startindex'] ?? 0);
$pageSize   = 10;
$userId     = (int)$user['id'];

$statusMap = [
    'inbound'   => 'Inbound',
    'outbound'  => 'Outbound',
    'completed' => 'Completed',
    'inactive'  => 'Inactive',
];

if (!array_key_exists($statusType, $statusMap)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Invalid status type']));
}

$statusIdMap = [
    'inbound'   => [1],
    'outbound'  => [2],
    'completed' => [3],
    'inactive'  => [4, 5],
];
$statusIds   = $statusIdMap[$statusType];
$placeholders = implode(',', array_fill(0, count($statusIds), '?'));

$countStmt = $conn->prepare("
    SELECT COUNT(*) FROM trades
    WHERE (sender_id = ? OR receiver_id = ?)
    AND status_id IN ($placeholders)
");
$countStmt->execute(array_merge([$userId, $userId], $statusIds));
$totalCount = (int)$countStmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT t.*, 
           s.username as sender_name,
           r.username as receiver_name
    FROM trades t
    JOIN users s ON s.id = t.sender_id
    JOIN users r ON r.id = t.receiver_id
    WHERE (t.sender_id = ? OR t.receiver_id = ?)
    AND t.status_id IN ($placeholders)
    ORDER BY t.created DESC
    LIMIT ? OFFSET ?
");
$stmt->execute(array_merge([$userId, $userId], $statusIds, [$pageSize, $startIndex]));
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($trades as $trade) {
    $isReceiver   = (int)$trade['receiver_id'] === $userId;
    $partnerId    = $isReceiver ? $trade['sender_id'] : $trade['receiver_id'];
    $partnerName  = $isReceiver ? $trade['sender_name'] : $trade['receiver_name'];
    $expires      = $trade['expires'] ?? null;
    $expiresStr   = $expires ? date('m/d/Y', strtotime($expires)) : 'N/A';

    $data[] = [
        'TradeID'       => (int)$trade['id'],
        'Date'          => date('m/d/Y', strtotime($trade['created'])),
        'Expires'       => $expiresStr,
        'TradePartner'  => $partnerName,
        'TradePartnerID'=> (int)$partnerId,
        'Status'        => $statusMap[$statusType],
        'IsReceiver'    => $isReceiver,
    ];
}

echo json_encode([
    'd' => json_encode([
        'StartIndex' => $startIndex + $pageSize,
        'TotalCount' => $totalCount,
        'Data'       => $data,
    ])
]);