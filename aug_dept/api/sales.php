<?php
include 'db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'get') {
    $result = $conn->query("SELECT * FROM sales ORDER BY id DESC");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    exit;
}

if ($action === 'list') {
    $result = $conn->query("SELECT * FROM sales ORDER BY sold_at DESC LIMIT 50");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    exit;
}

if ($action === 'add') {
    $data = json_decode(file_get_contents("php://input"), true);
    $product = $data['product'] ?? '';
    $category = $data['category'] ?? '';
    $size = $data['size'] ?? '';
    $quantity = intval($data['quantity'] ?? 0);
    $subtotal = floatval($data['subtotal'] ?? 0);

    $stmt = $conn->prepare("INSERT INTO sales (product, category, size, quantity, subtotal, sold_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sssdi", $product, $category, $size, $quantity, $subtotal);
    $ok = $stmt->execute();

    if ($ok) {
        // Deduct inventory quantity
        $update = $conn->prepare("UPDATE inventory SET quantity = GREATEST(quantity - ?, 0) WHERE product = ?");
        $update->bind_param("is", $quantity, $product);
        $update->execute();
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }
    exit;
}

if ($action === 'addBulk') {
    $payload = json_decode(file_get_contents("php://input"), true);
    $items = $payload['items'] ?? [];

    if (!is_array($items) || empty($items)) {
        echo json_encode(["success" => false, "error" => "No items provided"]);
        exit;
    }

    $conn->begin_transaction();

    try {
        foreach ($items as $item) {
            $product = $item['product'] ?? '';
            $category = $item['category'] ?? '';
            $size = $item['size'] ?? '';
            $quantity = intval($item['quantity'] ?? 0);
            $subtotal = floatval($item['subtotal'] ?? 0);

            // Insert sale record
            $stmt = $conn->prepare("INSERT INTO sales (product, category, size, quantity, subtotal, sold_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssdi", $product, $category, $size, $quantity, $subtotal);
            $stmt->execute();

            // Deduct from inventory
            $update = $conn->prepare("UPDATE inventory SET quantity = GREATEST(quantity - ?, 0) WHERE product = ?");
            $update->bind_param("is", $quantity, $product);
            $update->execute();
        }

        $conn->commit();
        echo json_encode(["success" => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "error" => $e->getMessage()]);
    }
    exit;
}

http_response_code(400);
echo json_encode(["error" => "Invalid action"]);
?>
