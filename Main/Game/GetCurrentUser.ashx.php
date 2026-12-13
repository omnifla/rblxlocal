<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';
header("Content-Type: application/json; charset=utf-8");
use Roblox\Authentication as Auth;

$user = Auth::GetAuthenticatedUserInfo();

echo json_encode($user["id"] ?? -1);