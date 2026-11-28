<?php
include 'condb.php';
include 'auth.php';
requireAuthenticatedUser();

$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($data['contact_id']) ||
    !isset($data['subject']) ||
    !isset($data['detail']) ||
    !isset($data['fullname']) ||
    !isset($data['email'])
) {
    echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบ"]);
    exit;
}

try {
    $exists = $conn->prepare("SELECT contact_id FROM contacts WHERE contact_id = :id");
    $exists->execute([':id' => $data['contact_id']]);
    if (!$exists->fetchColumn()) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลติดต่อ"]);
        exit;
    }

    $sql = "UPDATE contacts
            SET subject = :subject, detail = :detail, fullname = :fullname, email = :email
            WHERE contact_id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':id'       => $data['contact_id'],
        ':subject'  => $data['subject'],
        ':detail'   => $data['detail'],
        ':fullname' => $data['fullname'],
        ':email'    => $data['email']
    ]);

    echo json_encode(["success" => true, "message" => "แก้ไขข้อมูลติดต่อเรียบร้อย"]);
} catch (PDOException $e) {
    error_log("Contact update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "ไม่สามารถแก้ไขข้อมูลติดต่อได้"]);
}
