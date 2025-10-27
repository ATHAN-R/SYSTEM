<?php
header('Content-Type: application/json');
require_once 'db.php';
session_start();
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
  $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
  $stmt = $pdo->prepare("SELECT id, action, details, user, created_at FROM changelog ORDER BY created_at DESC LIMIT :lim");
  $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll();
  echo json_encode(['success'=>true,'logs'=>$rows]);
  exit;
}
if ($method === 'POST') {
  if (!isset($_SESSION['loggedIn']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
  }
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input || !isset($input['action'])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid payload']); exit; }
  $details = isset($input['details']) ? json_encode($input['details']) : null;
  $user = $_SESSION['username'] ?? 'system';
  $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES (:action, :details, :user)");
  $stmt->execute([':action'=>$input['action'], ':details'=>$details, ':user'=>$user]);
  echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]);
  exit;
}
http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']);
?>