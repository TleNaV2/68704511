<?php
include 'condb.php';
include 'auth.php';
requireAuthenticatedUser();

header("Content-Type: application/json; charset=utf-8");

function respond($success, $message, $data = null, $statusCode = 200)
{
    http_response_code($statusCode);
    $response = ["success" => $success, "message" => $message];
    if ($data !== null) {
        $response["data"] = $data;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody()
{
    $data = json_decode(file_get_contents("php://input"), true);
    return is_array($data) ? $data : [];
}

function validDate($value)
{
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS leave_requests (
        leave_id INT(11) NOT NULL AUTO_INCREMENT,
        emp_id INT(11) NOT NULL,
        leave_type ENUM('annual', 'sick', 'personal') NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        reason TEXT NOT NULL,
        status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (leave_id),
        KEY idx_leave_requests_employee (emp_id),
        KEY idx_leave_requests_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $employeeId = filter_input(INPUT_GET, 'employee_id', FILTER_VALIDATE_INT);
        $sql = "SELECT l.leave_id, l.emp_id,
                       CONCAT(e.firstName, ' ', e.lastName) AS employee_name,
                       l.leave_type, l.start_date, l.end_date, l.reason, l.status, l.created_at
                FROM leave_requests l
                LEFT JOIN employee e ON e.emp_id = l.emp_id";

        if ($employeeId !== null && $employeeId !== false) {
            $stmt = $conn->prepare($sql . " WHERE l.emp_id = :emp_id ORDER BY l.created_at DESC, l.leave_id DESC");
            $stmt->execute([":emp_id" => $employeeId]);
        } else {
            $stmt = $conn->query($sql . " ORDER BY l.created_at DESC, l.leave_id DESC");
        }

        respond(true, "ดึงข้อมูลคำขอลาเรียบร้อย", $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = readJsonBody();
        $employeeId = isset($data['emp_id']) ? filter_var($data['emp_id'], FILTER_VALIDATE_INT) : false;
        $leaveType = isset($data['leave_type']) && is_string($data['leave_type']) ? $data['leave_type'] : '';
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;
        $reason = isset($data['reason']) && is_string($data['reason']) ? trim($data['reason']) : '';
        $allowedTypes = ['annual', 'sick', 'personal'];

        if (!$employeeId || !in_array($leaveType, $allowedTypes, true)
            || !validDate($startDate) || !validDate($endDate)
            || $startDate > $endDate || $reason === '' || strlen($reason) > 2000) {
            respond(false, "กรุณากรอกข้อมูลการลาให้ถูกต้อง", null, 400);
        }

        $employee = $conn->prepare("SELECT emp_id FROM employee WHERE emp_id = :emp_id");
        $employee->execute([":emp_id" => $employeeId]);
        if (!$employee->fetch(PDO::FETCH_ASSOC)) {
            respond(false, "ไม่พบข้อมูลพนักงาน", null, 404);
        }

        $stmt = $conn->prepare(
            "INSERT INTO leave_requests (emp_id, leave_type, start_date, end_date, reason)
             VALUES (:emp_id, :leave_type, :start_date, :end_date, :reason)"
        );
        $stmt->execute([
            ":emp_id" => $employeeId,
            ":leave_type" => $leaveType,
            ":start_date" => $startDate,
            ":end_date" => $endDate,
            ":reason" => $reason
        ]);
        respond(true, "ส่งคำขอลาเรียบร้อย", ["leave_id" => (int)$conn->lastInsertId()], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $data = readJsonBody();
        $leaveId = isset($data['leave_id']) ? filter_var($data['leave_id'], FILTER_VALIDATE_INT) : false;
        $status = isset($data['status']) && is_string($data['status']) ? $data['status'] : '';

        if (!$leaveId || !in_array($status, ['approved', 'rejected'], true)) {
            respond(false, "ข้อมูลการพิจารณาไม่ถูกต้อง", null, 400);
        }

        $stmt = $conn->prepare(
            "UPDATE leave_requests
             SET status = :status
             WHERE leave_id = :leave_id AND status = 'pending'"
        );
        $stmt->execute([":status" => $status, ":leave_id" => $leaveId]);
        if ($stmt->rowCount() === 0) {
            respond(false, "ไม่พบคำขอลาที่ยังรอพิจารณา", null, 404);
        }
        respond(true, "บันทึกผลพิจารณาเรียบร้อย");
    }

    header("Allow: GET, POST, PATCH, OPTIONS");
    respond(false, "ไม่รองรับคำขอนี้", null, 405);
} catch (PDOException $e) {
    error_log("Leave API database error: " . $e->getMessage());
    respond(false, "เกิดข้อผิดพลาดในการจัดการคำขอลา", null, 500);
}
