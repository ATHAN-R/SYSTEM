<?php
include 'db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'get') {
    $result = $conn->query("SELECT * FROM inventory ORDER BY id DESC");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    exit;
}

if ($action === 'add') {
    $data = json_decode(file_get_contents("php://input"), true);

    $product  = $data['product'] ?? '';
    $category = $data['category'] ?? '';
    $size     = $data['size'] ?? '';
    $price    = floatval($data['price'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $total    = floatval($data['total'] ?? 0);

    $stmt = $conn->prepare("INSERT INTO inventory (product, category, size, price, quantity, total) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdid", $product, $category, $size, $price, $quantity, $total);

    if ($stmt->execute()) echo json_encode(["success" => true]);
    else echo json_encode(["success" => false, "error" => $stmt->error]);
    exit;
}

if ($action === 'update') {
    $data = json_decode(file_get_contents("php://input"), true);

    $id       = intval($data['id'] ?? 0);
    $product  = $data['product'] ?? '';
    $category = $data['category'] ?? '';
    $size     = $data['size'] ?? '';
    $price    = floatval($data['price'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $total    = floatval($data['total'] ?? 0);

    $stmt = $conn->prepare("UPDATE inventory SET product=?, category=?, size=?, price=?, quantity=?, total=? WHERE id=?");
    $stmt->bind_param("sssdidi", $product, $category, $size, $price, $quantity, $total, $id);

    if ($stmt->execute()) echo json_encode(["success" => true]);
    else echo json_encode(["success" => false, "error" => $stmt->error]);
    exit;
}

if ($action === 'delete') {
    $data = json_decode(file_get_contents("php://input"), true);
    $id = intval($data['id'] ?? 0);

    $stmt = $conn->prepare("DELETE FROM inventory WHERE id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) echo json_encode(["success" => true]);
    else echo json_encode(["success" => false, "error" => $stmt->error]);
    exit;
}

http_response_code(400);
echo json_encode(["error" => "Invalid action"]);
?>
  