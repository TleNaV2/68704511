<?php

function startAuthSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax"
    ]);
    session_start();
}

function requireAuthenticatedUser()
{
    startAuthSession();
    if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบ"], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function ensureCustomerTable($conn)
{
    $conn->exec("CREATE TABLE IF NOT EXISTS customers (
        customer_id INT(11) NOT NULL AUTO_INCREMENT,
        firstName VARCHAR(50) NOT NULL,
        lastName VARCHAR(50) NOT NULL,
        phone VARCHAR(15) NOT NULL,
        username VARCHAR(20) NOT NULL,
        password VARCHAR(128) NOT NULL,
        role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
        PRIMARY KEY (customer_id),
        UNIQUE KEY uq_customers_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function ensureCustomerRoles($conn)
{
    ensureCustomerTable($conn);
    $roleColumn = $conn->query("SHOW COLUMNS FROM customers LIKE 'role'")->fetch(PDO::FETCH_ASSOC);
    if (!$roleColumn) {
        $conn->exec("ALTER TABLE customers ADD COLUMN role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'");
    }

    $adminCount = (int)$conn->query("SELECT COUNT(*) FROM customers WHERE role = 'admin'")->fetchColumn();
    if ($adminCount === 0) {
        $conn->exec("UPDATE customers SET role = 'admin' ORDER BY customer_id ASC LIMIT 1");
    }
}
