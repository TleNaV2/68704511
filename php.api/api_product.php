<?php

include 'condb.php';
include 'auth.php';

function respond($data, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function saveProductImage()
{
    if (!isset($_FILES['image'])) {
        return null;
    }

    $file = $_FILES['image'];
    if (
        !is_array($file) ||
        !isset($file['error'], $file['tmp_name'], $file['size'])
    ) {
        respond(["success" => false, "error" => "ข้อมูลไฟล์รูปภาพไม่ถูกต้อง"], 400);
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (
        $file['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file['tmp_name']) ||
        (int)$file['size'] < 1 ||
        (int)$file['size'] > 5 * 1024 * 1024
    ) {
        respond(["success" => false, "error" => "ไฟล์รูปภาพไม่ถูกต้องหรือมีขนาดเกิน 5 MB"], 400);
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    if ($imageInfo === false || !isset($extensions[$imageInfo['mime'] ?? ''])) {
        respond(["success" => false, "error" => "รองรับเฉพาะไฟล์รูปภาพ JPEG, PNG, GIF หรือ WebP"], 400);
    }

    $targetDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        respond(["success" => false, "error" => "ไม่สามารถสร้างโฟลเดอร์เก็บรูปสินค้าได้"], 500);
    }

    try {
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$imageInfo['mime']];
    } catch (Throwable $error) {
        respond(["success" => false, "error" => "ไม่สามารถสร้างชื่อไฟล์รูปภาพได้"], 500);
    }

    if (!move_uploaded_file($file['tmp_name'], $targetDir . $filename)) {
        respond(["success" => false, "error" => "ไม่สามารถอัปโหลดรูปสินค้าได้"], 500);
    }

    return $filename;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS products (
        product_id INT(11) NOT NULL AUTO_INCREMENT,
        product_name VARCHAR(100) NOT NULL,
        description TEXT DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL,
        image TEXT DEFAULT NULL,
        stock INT(11) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    if ($method === 'GET') {
        $stmt = $conn->query("SELECT product_id, product_name, description, price, image, stock, created_at
                              FROM products ORDER BY product_id DESC");
        respond(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($method !== 'POST') {
        header("Allow: GET, POST, OPTIONS");
        respond(["success" => false, "error" => "ไม่รองรับคำขอนี้"], 405);
    }

    requireAuthenticatedUser();
    $action = $_POST['action'] ?? '';
    if (!in_array($action, ['add', 'update', 'delete'], true)) {
        respond(["success" => false, "error" => "Action ไม่ถูกต้อง"], 400);
    }

    if ($action === 'delete') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || $productId < 1) {
            respond(["success" => false, "error" => "รหัสสินค้าไม่ถูกต้อง"], 400);
        }

        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = :product_id");
        $stmt->execute([":product_id" => $productId]);
        if ($stmt->rowCount() === 0) {
            respond(["success" => false, "error" => "ไม่พบสินค้าที่ต้องการลบ"], 404);
        }
        respond(["success" => true, "message" => "ลบสินค้าสำเร็จ"]);
    }

    $productNameInput = $_POST['product_name'] ?? null;
    $descriptionInput = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? null;
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($productNameInput) || !is_string($descriptionInput)) {
        respond(["success" => false, "error" => "รูปแบบข้อมูลสินค้าไม่ถูกต้อง"], 400);
    }
    $productName = trim($productNameInput);
    $description = trim($descriptionInput);
    $productNameLength = function_exists('mb_strlen')
        ? mb_strlen($productName, 'UTF-8')
        : strlen($productName);
    if (
        $productName === '' ||
        $productNameLength > 100 ||
        !is_numeric($price) ||
        (float)$price < 0 ||
        (float)$price > 99999999.99 ||
        $stock === false ||
        $stock < 0 ||
        $stock > 2147483647
    ) {
        respond(["success" => false, "error" => "กรุณากรอกชื่อสินค้า ราคา และจำนวนให้ถูกต้อง"], 400);
    }

    $image = saveProductImage();
    if ($action === 'add') {
        $stmt = $conn->prepare(
            "INSERT INTO products (product_name, description, price, stock, image)
             VALUES (:product_name, :description, :price, :stock, :image)"
        );
        $stmt->execute([
            ":product_name" => $productName,
            ":description" => $description,
            ":price" => $price,
            ":stock" => $stock,
            ":image" => $image
        ]);
        respond(["success" => true, "message" => "เพิ่มสินค้าสำเร็จ"], 201);
    }

    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$productId || $productId < 1) {
        respond(["success" => false, "error" => "รหัสสินค้าไม่ถูกต้อง"], 400);
    }

    $check = $conn->prepare("SELECT product_id FROM products WHERE product_id = :product_id");
    $check->execute([":product_id" => $productId]);
    if (!$check->fetchColumn()) {
        respond(["success" => false, "error" => "ไม่พบสินค้าที่ต้องการแก้ไข"], 404);
    }

    $imageSql = $image === null ? "" : ", image = :image";
    $params = [
        ":product_name" => $productName,
        ":description" => $description,
        ":price" => $price,
        ":stock" => $stock,
        ":product_id" => $productId
    ];
    if ($image !== null) {
        $params[":image"] = $image;
    }
    $stmt = $conn->prepare(
        "UPDATE products
         SET product_name = :product_name, description = :description,
             price = :price, stock = :stock$imageSql
         WHERE product_id = :product_id"
    );
    $stmt->execute($params);
    respond(["success" => true, "message" => "แก้ไขสินค้าสำเร็จ"]);
} catch (PDOException $error) {
    error_log("Product API database error: " . $error->getMessage());
    respond(["success" => false, "error" => "เกิดข้อผิดพลาดในการจัดการสินค้า"], 500);
}
