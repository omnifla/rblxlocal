<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/../config/main.php';
header('Content-Type: application/json');

// gonna improve by checking mac address

echo json_encode(['success' => true]);
