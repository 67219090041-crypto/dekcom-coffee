<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_users.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: manage_users.php");
    exit;
}

try {
    $conn->beginTransaction();

    // ลบประวัติแจ้งปัญหาของผู้เช่า
    $stmt = $conn->prepare("DELETE FROM reports WHERE user_id = ?");
    $stmt->execute([$id]);

    // ยกเลิกการผูกห้องกับผู้เช่า
    $stmt = $conn->prepare(
        "UPDATE users SET room_id = NULL WHERE id = ? AND role = 'tenant'"
    );
    $stmt->execute([$id]);

    // ลบบัญชีผู้เช่า
    $stmt = $conn->prepare(
        "DELETE FROM users WHERE id = ? AND role = 'tenant'"
    );
    $stmt->execute([$id]);

    $conn->commit();

} catch (PDOException $e) {
    $conn->rollBack();
}

header("Location: manage_users.php");
exit;
?>