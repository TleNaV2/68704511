<?php
include 'condb.php';
include 'auth.php';
startAuthSession();

header("Content-Type: application/json; charset=utf-8");

$data = json_decode(file_get_contents("php://input"), true);

$username = is_array($data) && isset($data['username']) && is_string($data['username'])
    ? trim($data['username'])
    : '';
$password = is_array($data) && isset($data['password']) && is_string($data['password'])
    ? $data['password']
    : '';

if ($username === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "กรอกข้อมูลไม่ครบ"
    ]);
    exit;
}

try {
    ensureCustomerRoles($conn);
    $stmt = $conn->prepare(
        "SELECT customer_id, firstName, lastName, username, password, role
         FROM customers WHERE username = :username"
    );
    $stmt->execute([":username" => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "ไม่พบผู้ใช้งาน"
        ]);
        exit;
    }

    $storedPassword = (string)$user['password'];
    $passwordMatches = password_verify($password, $storedPassword);

    if (!$passwordMatches && hash_equals($storedPassword, $password)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare(
            "UPDATE customers SET password = :password WHERE customer_id = :customer_id"
        );
        $update->execute([
            ":password" => $newHash,
            ":customer_id" => $user['customer_id']
        ]);
        $passwordMatches = true;
    }

    if (!$passwordMatches) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "รหัสผ่านไม่ถูกต้อง"
        ]);
        exit;
    }

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "บัญชีนี้ไม่มีสิทธิ์ผู้ดูแลระบบ"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION["user"] = [
        "id" => (int)$user["customer_id"],
        "name" => $user["firstName"] . " " . $user["lastName"],
        "username" => $user["username"],
        "role" => $user["role"]
    ];

    echo json_encode([
        "success" => true,
        "message" => "Login สำเร็จ",
        "user" => [
            "id" => $user['customer_id'],
            "name" => $user['firstName'] . " " . $user['lastName'],
            "username" => $user['username']
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log("Login database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "เกิดข้อผิดพลาดในการเข้าสู่ระบบ"
    ]);
}