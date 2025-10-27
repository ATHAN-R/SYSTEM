<?php
header('Content-Type: application/json');
require_once 'db.php';
session_start();
$stmt = $pdo->prepare("SELECT name, value FROM settings");
$stmt->execute();
$rows = $stmt->fetchAll();
$settings = [];
foreach($rows as $r) $settings[$r['name']] = $r['value'];
$limit = 5;
$stmt = $pdo->prepare("SELECT id, action, details, user, created_at FROM changelog ORDER BY created_at DESC LIMIT :lim");
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT COUNT(*) as c FROM users");
$stmt->execute();
$uc = $stmt->fetchColumn();
echo json_encode(['success'=>true,'settings'=>$settings,'logs'=>$logs,'user_count'=>intval($uc)]);
?>