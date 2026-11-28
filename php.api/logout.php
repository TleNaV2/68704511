<?php
include 'condb.php';
include 'auth.php';

startAuthSession();
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}

session_destroy();
echo json_encode(["success" => true, "message" => "ออกจากระบบเรียบร้อย"], JSON_UNESCAPED_UNICODE);
