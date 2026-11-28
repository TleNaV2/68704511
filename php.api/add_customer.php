<?php

include 'condb.php';
include 'auth.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "รูปแบบข้อมูลไม่ถูกต้อง"
    ]);
    exit;
}

$fields = ['firstName', 'lastName', 'phone', 'username', 'password'];
foreach ($fields as $field) {
    if (!isset($data[$field]) || !is_string($data[$field])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "กรุณากรอกข้อมูลให้ครบ"]);
        exit;
    }
    $data[$field] = trim($data[$field]);
}

if (
    $data['firstName'] === '' ||
    $data['lastName'] === '' ||
    $data['phone'] === '' ||
    $data['username'] === '' ||
    $data['password'] === '' ||
    strlen($data['firstName']) > 50 ||
    strlen($data['lastName']) > 50 ||
    strlen($data['phone']) > 15 ||
    strlen($data['username']) > 20
) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "ข้อมูลที่กรอกไม่ถูกต้องหรือยาวเกินกำหนด"]);
    exit;
}

try {
    ensureCustomerRoles($conn);
    $duplicate = $conn->prepare("SELECT customer_id FROM customers WHERE username = :username");
    $duplicate->execute([':username' => $data['username']]);
    if ($duplicate->fetchColumn()) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "ชื่อผู้ใช้นี้ถูกใช้งานแล้ว"]);
        exit;
    }

    $sql = "INSERT INTO customers
            (firstName, lastName, phone, username, password, role)
            VALUES
            (:firstName, :lastName, :phone, :username, :password, :role)";

    $stmt = $conn->prepare($sql);
    $adminCount = (int)$conn->query("SELECT COUNT(*) FROM customers WHERE role = 'admin'")->fetchColumn();
    $stmt->execute([
        ':firstName' => $data['firstName'],
        ':lastName'  => $data['lastName'],
        ':phone'     => $data['phone'],
        ':username'  => $data['username'],
        ':password'  => password_hash($data['password'], PASSWORD_DEFAULT),
        ':role' => $adminCount === 0 ? 'admin' : 'customer'
    ]);

    echo json_encode([
        "success" => true,
        "message" => "เพิ่มข้อมูลเรียบร้อย"
    ]);

} catch (PDOException $e) {
    error_log("Customer registration error: " . $e->getMessage());
    http_response_code(500);
    $message = (int)($e->errorInfo[1] ?? 0) === 1813
        ? "ฐานข้อมูลมีไฟล์ตารางลูกค้าค้างอยู่ กรุณาสำรองข้อมูลและเลือกฐานข้อมูลใหม่ก่อนลงทะเบียน"
        : "ไม่สามารถลงทะเบียนได้ กรุณาตรวจสอบฐานข้อมูล";
    echo json_encode([
        "success" => false,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
}
