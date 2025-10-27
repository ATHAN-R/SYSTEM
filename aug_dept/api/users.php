<?php
header('Content-Type: application/json');
require_once 'db.php';
session_start();
$method = $_SERVER['REQUEST_METHOD'];
function require_admin() {
  if (!isset($_SESSION['loggedIn']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
  }
}
if ($method === 'GET') {
  $stmt = $pdo->prepare("SELECT id, username, role, fullname, created_at FROM users ORDER BY id DESC");
  $stmt->execute();
  $rows = $stmt->fetchAll();
  echo json_encode(['success'=>true,'users'=>$rows]); exit;
}
if ($method === 'POST') {
  require_admin();
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input || !isset($input['username']) || !isset($input['password'])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'username and password required']); exit; }
  $username = trim($input['username']);
  $fullname = $input['fullname'] ?? '';
  $role = in_array($input['role'] ?? 'user', ['admin','user']) ? $input['role'] : 'user';
  $password_hash = password_hash($input['password'], PASSWORD_DEFAULT);
  try {
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, fullname, created_at) VALUES (:u, :p, :r, :f, NOW())");
    $stmt->execute([':u'=>$username, ':p'=>$password_hash, ':r'=>$role, ':f'=>$fullname]);
    $id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES ('user_added', :details, :user)");
    $stmt->execute([':details'=>json_encode(['id'=>$id,'username'=>$username]), ':user'=>$_SESSION['username'] ?? 'system']);
    echo json_encode(['success'=>true,'id'=>$id]);
  } catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Insert failed','error'=>$e->getMessage()]);
  }
  exit;
}
if ($method === 'PUT') {
  require_admin();
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input || !isset($input['id'])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id required']); exit; }
  $id = intval($input['id']);
  $username = $input['username'] ?? null;
  $fullname = $input['fullname'] ?? null;
  $role = $input['role'] ?? null;
  try {
    $sets = []; $params = [':id'=>$id];
    if ($username !== null) { $sets[] = 'username = :username'; $params[':username'] = $username; }
    if ($fullname !== null) { $sets[] = 'fullname = :fullname'; $params[':fullname'] = $fullname; }
    if ($role !== null) { $sets[] = 'role = :role'; $params[':role'] = $role; }
    if ($sets) {
      $sql = "UPDATE users SET " . implode(', ', $sets) . " WHERE id = :id";
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES ('user_edited', :details, :user)");
      $stmt->execute([':details'=>json_encode(['id'=>$id,'username'=>$username]), ':user'=>$_SESSION['username'] ?? 'system']);
    }
    echo json_encode(['success'=>true]);
  } catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Update failed','error'=>$e->getMessage()]);
  }
  exit;
}
if ($method === 'DELETE') {
  require_admin();
  $id = null;
  if (isset($_GET['id'])) $id = intval($_GET['id']);
  else {
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input && isset($input['id'])) $id = intval($input['id']);
  }
  if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id required']); exit; }
  try {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = :id"); $stmt->execute([':id'=>$id]); $u = $stmt->fetch();
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id"); $stmt->execute([':id'=>$id]);
    $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES ('user_removed', :details, :user)");
    $stmt->execute([':details'=>json_encode(['id'=>$id,'username'=>$u['username'] ?? null]), ':user'=>$_SESSION['username'] ?? 'system']);
    echo json_encode(['success'=>true]);
  } catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Delete failed','error'=>$e->getMessage()]);
  }
  exit;
}
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'change_password') {
  require_admin();
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input || !isset($input['id']) || !isset($input['password'])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id and password required']); exit; }
  $id = intval($input['id']);
  $hash = password_hash($input['password'], PASSWORD_DEFAULT);
  try {
    $stmt = $pdo->prepare("UPDATE users SET password_hash = :h WHERE id = :id"); $stmt->execute([':h'=>$hash, ':id'=>$id]);
    $stmt = $pdo->prepare("INSERT INTO changelog (action, details, user) VALUES ('password_changed', :details, :user)");
    $stmt->execute([':details'=>json_encode(['id'=>$id]), ':user'=>$_SESSION['username'] ?? 'system']);
    echo json_encode(['success'=>true]);
  } catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Password change failed','error'=>$e->getMessage()]);
  }
  exit;
}
http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']);
?>