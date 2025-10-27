<?php
header('Content-Type: application/json');
require_once 'db.php';
session_start();
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
  $stmt = $pdo->prepare("SELECT name, value FROM settings");
  $stmt->execute();
  $rows = $stmt->fetchAll();
  $out = [];
  foreach($rows as $r) $out[$r['name']] = $r['value'];
  echo json_encode(['success'=>true,'settings'=>$out]);
  exit;
}
if ($method === 'POST') {
  if (!isset($_SESSION['loggedIn']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
  }
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid JSON']); exit; }
  $allowed = ['lowThreshold','criticalThreshold','theme'];
  $now = date('Y-m-d H:i:s');
  $pdo->beginTransaction();
  try {
    foreach($allowed as $name) {
      if (isset($input[$name])) {
        $stmt = $pdo->prepare("INSERT INTO settings (name, value, updated_at) VALUES (:name, :value, :now) ON DUPLICATE KEY UPDATE value = :value, updated_at = :now");
        $stmt->execute([':name'=>$name, ':value'=>$input[$name], ':now'=>$now]);
      }
    }
    $pdo->commit();
    $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES ('settings_updated', :details, :user)");
    $stmt->execute([':details' => json_encode($input), ':user' => $_SESSION['username'] ?? 'system']);
    echo json_encode(['success'=>true,'message'=>'Settings saved']);
  } catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Save failed','error'=>$e->getMessage()]);
  }
  exit;
}
http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']);
?>