
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_reports.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: manage_reports.php");
    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM reports
     WHERE id = ? AND status = 'ดำเนินการแล้ว'"
);

$stmt->execute([$id]);

header("Location: manage_reports.php");
exit;
?>
