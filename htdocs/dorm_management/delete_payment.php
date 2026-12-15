
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: payment_history.php");
    exit;
}

$bill_id = filter_var($_POST["bill_id"] ?? "", FILTER_VALIDATE_INT);

if (!$bill_id) {
    header("Location: payment_history.php");
    exit;
}

// ค้นหาสลิปของรายการที่ต้องการลบ
$stmt = $conn->prepare("
    SELECT slip_image
    FROM bills
    WHERE id = ? AND status = 'ชำระแล้ว'
");
$stmt->execute([$bill_id]);
$bill = $stmt->fetch(PDO::FETCH_ASSOC);

if ($bill) {
    $delete = $conn->prepare("
        DELETE FROM bills
        WHERE id = ? AND status = 'ชำระแล้ว'
    ");
    $delete->execute([$bill_id]);

    // ลบไฟล์สลิปของรายการนั้นด้วย
    if ($delete->rowCount() > 0 && !empty($bill["slip_image"])) {
        $filename = basename($bill["slip_image"]);
        $path = __DIR__ . "/uploads/slips/" . $filename;

        if (is_file($path)) {
            unlink($path);
        }
    }
}

header("Location: payment_history.php");
exit;
