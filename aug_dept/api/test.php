<?php
// Simple DB test
header('Content-Type: application/json; charset=utf-8');
$dbhost='127.0.0.1'; $dbname='aug_dept'; $dbuser='admin'; $dbpass='admin123';
try {
  $pdo = new PDO("mysql:host=$dbhost;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  echo json_encode(['success'=>true,'message'=>'Connected successfully','db'=>$dbname]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'Connection failed','error'=>$e->getMessage()]);
}
?>