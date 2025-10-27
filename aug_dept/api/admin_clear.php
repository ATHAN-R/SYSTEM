<?php
include 'db.php';
header('Content-Type: application/json');

try {
  // Disable foreign key checks temporarily
  $conn->query("SET FOREIGN_KEY_CHECKS = 0");

  // Fully clear data from both tables
  $conn->query("DELETE FROM sales");
  $conn->query("ALTER TABLE sales AUTO_INCREMENT = 1");

  $conn->query("DELETE FROM inventory");
  $conn->query("ALTER TABLE inventory AUTO_INCREMENT = 1");

  // Re-enable foreign key checks
  $conn->query("SET FOREIGN_KEY_CHECKS = 1");

  echo json_encode(["success" => true]);
} catch (Exception $e) {
  echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
