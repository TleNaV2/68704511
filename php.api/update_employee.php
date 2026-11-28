<?php
include 'condb.php';
include 'auth.php';
requireAuthenticatedUser();

$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($data['emp_id']) ||
    !isset($data['firstName']) ||
    !isset($data['lastName']) ||
    !isset($data['phone']) ||
    !isset($data['username'])
) {
    echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบ"]);
    exit;
}

try {
    $exists = $conn->prepare("SELECT emp_id FROM employee WHERE emp_id = :id");
    $exists->execute([':id' => $data['emp_id']]);
    if (!$exists->fetchColumn()) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลพนักงาน"]);
        exit;
    }

    $params = [
        ':id'        => $data['emp_id'],
        ':firstName' => $data['firstName'],
        ':lastName'  => $data['lastName'],
        ':phone'     => $data['phone'],
        ':username'  => $data['username']
    ];

    $sql = "UPDATE employee
            SET firstName = :firstName, lastName = :lastName, phone = :phone,
                username = :username";

    if (!empty($data['password'])) {
        $sql .= ", password = :password";
        $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
    }

    $sql .= " WHERE emp_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode(["success" => true, "message" => "แก้ไขข้อมูลพนักงานเรียบร้อย"]);
} catch (PDOException $e) {
    error_log("Employee update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "ไม่สามารถแก้ไขข้อมูลพนักงานได้"]);
}
