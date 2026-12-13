<?php
// written by meditext
require_once $_SERVER['DOCUMENT_ROOT'] . "/../config/main.php";
header('Content-Type: application/json');
// response:
/*
    {
        "jobId": "string",
        "status": int,
        "joinScriptUrl": "string",
        "authenticationUrl": "string",
        "authenticationTicket": "string",
        "message": "string"
    }
*/
// status:
/* 
    0: waiting for server
    1: waiting for server
    2: Server Found, Joining
    3: Disabled
    4: Error
    5: Game ended
    6: Game full
    10: User left
    11: Restricted
*/
// urls
$joinscriptURL = $site_properties['baseUrl'] . "/Game/Join.ashx";
$authenticationURL = $site_properties['baseUrl'] . "/Login/Negotiate.ashx";
// vars
$placeId = $_GET['placeId'] ?? 1818;
$gameId = $_GET['gameId'] ?? 1818;
$userId = $_GET['userId'] ?? -1;
$jobId = $_GET['jobId'] ?? "Test";
$cookie = $_COOKIE['_ROBLOSECURITY'] ?? 0; // maybe i should look more on the code for tickets
$accessCode = $_GET['accessCode'] ?? '';
$request = $_GET['request'] ?? "RequestGame";
$isPlayTogetherGame = $_GET['isPlayTogetherGame'] ?? false;
// Source - https://stackoverflow.com/a
// Posted by Ben, modified by community. See post 'Timeline' for change history
// Retrieved 2025-11-23, License - CC BY-SA 3.0

$realIP = file_get_contents("http://ipecho.net/plain"); // unethical for now.

switch ($request) {

    case 'CheckGameJobStatus':
        // client is polling after receiving status 0 or 1
        // for now we always report ready
        if (!$jobId) {
            exit(json_encode(['jobId' => '', 'status' => 4, 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '', 'message' => 'Missing jobId']));
        }
        $newJobId = $jobId;
        $joinUrl = $joinscriptURL . "?placeId={$placeId}&jobId={$newJobId}&MachineAddress={$realIP}";
        exit(json_encode([
            'jobId' => $newJobId,
            'status' => 2,
            'joinScriptUrl' => $joinUrl,
            'authenticationUrl' => $authenticationURL . "?suggest={$cookie}",
            'authenticationTicket' => $cookie,
            'message' => 'Joining Server...',
        ]));

    case 'RequestGame':
        if (!$placeId)
            exit(json_encode(['jobId' => '', 'status' => 4, 'message' => 'Missing placeId', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));

        // verify place exists and is not archived
        $stmt = $conn->prepare("SELECT \"AssetId\" FROM assets WHERE \"AssetId\" = :id AND \"AssetType\" = 9 or \"AssetType\" = 36 AND \"IsArchived\" = false LIMIT 1");
        $stmt->execute([':id' => $placeId]);
        if (!$stmt->fetch()) {
            exit(json_encode(['jobId' => '', 'status' => 3, 'message' => 'Game is disabled or does not exist', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));
        }

        $newJobId = uniqid('job_', true);
        exit(json_encode([
            'jobId' => $newJobId,
            'status' => 2,
            'joinScriptUrl' => $joinscriptURL . "?placeId={$placeId}&jobId={$newJobId}&MachineAddress={$realIP}",
            'authenticationUrl' => $authenticationURL . "?suggest={$cookie}",
            'authenticationTicket' => $cookie,
            'message' => 'Joining Server...',
        ]));

    case 'RequestFollowUser':
        if (!$userId)
            exit(json_encode(['jobId' => '', 'status' => 4, 'message' => 'Missing userId', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));

        // find place the target user is in via presence
        $stmt = $conn->prepare("SELECT ingameid FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target || !$target['ingameid']) {
            exit(json_encode(['jobId' => '', 'status' => 10, 'message' => 'User is not in a game', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));
        }

        $followPlaceId = (int) $target['ingameid'];
        $newJobId = uniqid('job_', true);
        exit(json_encode([
            'jobId' => $newJobId,
            'status' => 2,
            'joinScriptUrl' => $joinscriptURL . "?placeId={$followPlaceId}&jobId={$newJobId}&MachineAddress={$realIP}",
            'authenticationUrl' => $authenticationURL . "?suggest={$cookie}",
            'authenticationTicket' => $cookie,
            'message' => 'Joining Server...',
        ]));

    case 'RequestPrivateGame':
        if (!$placeId || !$accessCode) {
            exit(json_encode(['jobId' => '', 'status' => 4, 'message' => 'Missing placeId or accessCode', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));
        }

        // verify access code against private_servers table if you have one
        // for now just join the place
        $newJobId = uniqid('job_', true);
        exit(json_encode([
            'jobId' => $newJobId,
            'status' => 2,
            'joinScriptUrl' => $joinscriptURL . "?placeId={$placeId}&jobId={$newJobId}&MachineAddress={$realIP}&accessCode=" . urlencode($accessCode),
            'authenticationUrl' => $authenticationURL . "?suggest={$cookie}",
            'authenticationTicket' => $cookie,
            'message' => 'Joining Server...',
        ]));

    case 'RequestGameJob':
        if (!$placeId || !$gameId) {
            exit(json_encode(['jobId' => '', 'status' => 4, 'message' => 'Missing placeId or gameId', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));
        }

        $newJobId = $gameId;
        exit(json_encode([
            'jobId' => $newJobId,
            'status' => 2,
            'joinScriptUrl' => $joinscriptURL . "?placeId={$placeId}&jobId={$newJobId}&MachineAddress={$realIP}",
            'authenticationUrl' => $authenticationURL . "?suggest={$cookie}",
            'authenticationTicket' => $cookie,
            'message' => 'Joining Server...',
        ]));

    default:
        exit(json_encode(['jobId' => '', 'status' => 4, 'message' => 'Unknown request type', 'joinScriptUrl' => '', 'authenticationUrl' => '', 'authenticationTicket' => '']));
}
?>