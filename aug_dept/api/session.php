<?php
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

header('Content-Type: application/json');

if (isset($_SESSION['user'])) {
  echo json_encode([
    'loggedIn' => true,
    'username' => $_SESSION['user']['username'],
    'role' => $_SESSION['user']['role']
  ]);
} else {
  echo json_encode(['loggedIn' => false]);
}
?>
