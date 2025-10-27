<?php
// Central DB connection - edit if needed
$DB_HOST = '127.0.0.1';
$DB_NAME = 'aug_dept';
$DB_USER = 'admin';
$DB_PASS = 'admin123';
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
try {
  $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, $options);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'DB connection failed','error'=>$e->getMessage()]);
  exit;
}
?>