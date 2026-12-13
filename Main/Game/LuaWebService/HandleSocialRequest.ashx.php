<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';

header('Content-Type: text/xml');

$playerId = (int) ($_GET['playerid'] ?? 0);
$method = $_GET['method'] ?? '';

if (!$playerId) {
    exit('<Value type="boolean">false</Value>');
}

switch ($method) {
    case 'IsFriendsWith':
        $targetId = (int) ($_GET['userid'] ?? 0);
        $stmt = $conn->prepare("
            SELECT COUNT(*) FROM friends
            WHERE status = 2
            AND ((fromid = :pid AND toid = :tid) OR (fromid = :tid AND toid = :pid))
        ");
        $stmt->execute([':pid' => $playerId, ':tid' => $targetId]);
        $result = (int) $stmt->fetchColumn() > 0 ? 'true' : 'false';
        exit('<Value type="boolean">' . $result . '</Value>');

    case 'IsBestFriendsWith':
        $targetId = (int) ($_GET['userid'] ?? 0);
        $stmt = $conn->prepare("
            SELECT COUNT(*) FROM friends
            WHERE status = 2 AND bestfriend = true
            AND ((fromid = :pid AND toid = :tid) OR (fromid = :tid AND toid = :pid))
        ");
        $stmt->execute([':pid' => $playerId, ':tid' => $targetId]);
        $result = (int) $stmt->fetchColumn() > 0 ? 'true' : 'false';
        exit('<Value type="boolean">' . $result . '</Value>');

    case 'IsInGroup':
        // stub - no groups system yet
        exit('<Value type="boolean">false</Value>');

    case 'GetGroupRank':
        exit('<Value type="int">0</Value>');

    case 'GetGroupRole':
        exit('<Value type="string">Guest</Value>');

    default:
        exit('<Value type="boolean">false</Value>');
}