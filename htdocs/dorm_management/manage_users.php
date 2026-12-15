
<?php
session_start();
require_once "database.php";

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";

// สร้าง CSRF Token
if (empty($_SESSION["users_token"])) {
    $_SESSION["users_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// จัดการการบันทึกข้อมูล
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["users_token"], $token)) {
        $_SESSION["users_message"] = "คำขอไม่ถูกต้อง กรุณาลองใหม่";
        $_SESSION["users_message_type"] = "error";
    } else {

        $action = $_POST["action"] ?? "";

        // แก้ไขข้อมูลผู้เช่า
        if ($action === "update_profile") {

            $tenant_id = filter_var(
                $_POST["tenant_id"] ?? "",
                FILTER_VALIDATE_INT
            );

            $fullname = trim($_POST["fullname"] ?? "");
            $username = trim($_POST["username"] ?? "");

            if (!$tenant_id || $fullname === "" || $username === "") {
                $_SESSION["users_message"] = "กรุณากรอกข้อมูลให้ครบถ้วน";
                $_SESSION["users_message_type"] = "error";

            } elseif (mb_strlen($fullname, "UTF-8") > 150 || strlen($username) > 100) {
                $_SESSION["users_message"] = "ข้อมูลยาวเกินกว่าที่กำหนด";
                $_SESSION["users_message_type"] = "error";

            } else {
                try {
                    // ตรวจสอบว่ามีผู้เช่ารายนี้จริง
                    $check = $conn->prepare(
                        "SELECT id FROM users
                         WHERE id = ? AND role = 'tenant'"
                    );
                    $check->execute([$tenant_id]);

                    if (!$check->fetch()) {
                        throw new Exception("ไม่พบข้อมูลผู้เช่า");
                    }

                    // ตรวจสอบชื่อผู้ใช้งานซ้ำ
                    $duplicate = $conn->prepare(
                        "SELECT id FROM users
                         WHERE username = ? AND id != ?"
                    );
                    $duplicate->execute([$username, $tenant_id]);

                    if ($duplicate->fetch()) {
                        throw new Exception("ชื่อผู้ใช้งานนี้มีคนใช้แล้ว");
                    }

                    // บันทึกข้อมูล
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET fullname = ?, username = ?
                         WHERE id = ? AND role = 'tenant'"
                    );

                    $stmt->execute([
                        $fullname,
                        $username,
                        $tenant_id
                    ]);

                    $_SESSION["users_message"] = "แก้ไขข้อมูลผู้เช่าเรียบร้อยแล้ว";
                    $_SESSION["users_message_type"] = "success";

                } catch (Exception $error) {
                    $_SESSION["users_message"] = $error->getMessage();
                    $_SESSION["users_message_type"] = "error";
                }
            }

            header("Location: manage_users.php");
            exit;
        }

        // กำหนดหรือเปลี่ยนห้องพัก
        if ($action === "assign_room") {

            $tenant_id = filter_var(
                $_POST["tenant_id"] ?? "",
                FILTER_VALIDATE_INT
            );

            $room_id = filter_var(
                $_POST["room_id"] ?? "",
                FILTER_VALIDATE_INT
            );

            if (!$tenant_id || !$room_id) {
                $_SESSION["users_message"] = "กรุณาเลือกผู้เช่าและห้องพัก";
                $_SESSION["users_message_type"] = "error";

            } else {
                try {
                    $conn->beginTransaction();

                    // ตรวจสอบผู้เช่า
                    $tenantStmt = $conn->prepare(
                        "SELECT id, room_id
                         FROM users
                         WHERE id = ? AND role = 'tenant'
                         FOR UPDATE"
                    );
                    $tenantStmt->execute([$tenant_id]);
                    $tenant = $tenantStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$tenant) {
                        throw new Exception("ไม่พบข้อมูลผู้เช่า");
                    }

                    // ตรวจสอบห้องพัก
                    $roomStmt = $conn->prepare(
                        "SELECT id, status
                         FROM rooms
                         WHERE id = ?
                         FOR UPDATE"
                    );
                    $roomStmt->execute([$room_id]);
                    $room = $roomStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$room) {
                        throw new Exception("ไม่พบห้องพักที่เลือก");
                    }

                    // ตรวจสอบว่ามีผู้เช่าคนอื่นอยู่ในห้องนี้หรือไม่
                    $occupiedStmt = $conn->prepare(
                        "SELECT id FROM users
                         WHERE room_id = ?
                         AND id != ?
                         AND role = 'tenant'
                         LIMIT 1"
                    );
                    $occupiedStmt->execute([$room_id, $tenant_id]);

                    if ($occupiedStmt->fetch()) {
                        throw new Exception("ห้องนี้มีผู้เช่าคนอื่นอยู่แล้ว");
                    }

                    // ตรวจสอบคำขอจองที่ยังรออนุมัติของผู้เช่าคนอื่น
                    $pendingStmt = $conn->prepare(
                        "SELECT id FROM bookings
                         WHERE room_id = ?
                         AND user_id != ?
                         AND status = 'รออนุมัติ'
                         LIMIT 1"
                    );
                    $pendingStmt->execute([$room_id, $tenant_id]);

                    if ($pendingStmt->fetch()) {
                        throw new Exception("ห้องนี้มีคำขอจองที่กำลังรออนุมัติ");
                    }

                    // เปลี่ยนห้องของผู้เช่า
                    $updateTenant = $conn->prepare(
                        "UPDATE users
                         SET room_id = ?
                         WHERE id = ? AND role = 'tenant'"
                    );
                    $updateTenant->execute([$room_id, $tenant_id]);

                    // อัปเดตสถานะห้องใหม่
                    $updateNewRoom = $conn->prepare(
                        "UPDATE rooms SET status = 'ไม่ว่าง' WHERE id = ?"
                    );
                    $updateNewRoom->execute([$room_id]);

                    // ปรับสถานะห้องเก่า หากมีการเปลี่ยนห้อง
                    $old_room_id = $tenant["room_id"];

                    if ($old_room_id && (int)$old_room_id !== (int)$room_id) {

                        $checkOldRoom = $conn->prepare(
                            "SELECT COUNT(*) FROM users
                             WHERE room_id = ? AND role = 'tenant'"
                        );
                        $checkOldRoom->execute([$old_room_id]);

                        if ((int)$checkOldRoom->fetchColumn() === 0) {
                            $updateOldRoom = $conn->prepare(
                                "UPDATE rooms SET status = 'ว่าง' WHERE id = ?"
                            );
                            $updateOldRoom->execute([$old_room_id]);
                        }
                    }

                    $conn->commit();

                    $_SESSION["users_message"] = "กำหนดห้องพักเรียบร้อยแล้ว";
                    $_SESSION["users_message_type"] = "success";

                } catch (Exception $error) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $_SESSION["users_message"] = $error->getMessage();
                    $_SESSION["users_message_type"] = "error";
                }
            }

            header("Location: manage_users.php");
            exit;
        }
    }

    header("Location: manage_users.php");
    exit;
}

// รับข้อความแจ้งเตือน
if (isset($_SESSION["users_message"])) {
    $message = $_SESSION["users_message"];
    $messageType = $_SESSION["users_message_type"] ?? "success";

    unset(
        $_SESSION["users_message"],
        $_SESSION["users_message_type"]
    );
}

// ค้นหาผู้เช่า
$search = trim($_GET["search"] ?? "");

// ดึงข้อมูลห้องพัก
$room_stmt = $conn->query(
    "SELECT id, room_number, status
     FROM rooms
     ORDER BY room_number ASC"
);
$rooms = $room_stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลผู้เช่า
$sql = "
    SELECT users.id, users.username, users.fullname,
           users.created_at, users.room_id, rooms.room_number
    FROM users
    LEFT JOIN rooms ON users.room_id = rooms.id
    WHERE users.role = 'tenant'
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            users.fullname LIKE ?
            OR users.username LIKE ?
            OR rooms.room_number LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";
    $params = [$keyword, $keyword, $keyword];
}

$sql .= " ORDER BY users.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ผู้เช่าที่กำลังแก้ไข
$edit_id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข้อมูลผู้เช่า | DMRP</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .users-alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .users-alert.success {
            background: #e8f8ee;
            color: #18743b;
        }

        .users-alert.error {
            background: #fff0f0;
            color: #bd3030;
        }

        .users-search {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .users-search input {
            flex: 1;
            min-width: 180px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
        }

        .users-search button,
        .users-search a {
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: #263b59;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .users-search a {
            background: #777;
        }

        .tenant-edit-panel {
            background: #f5f7fb;
            padding: 18px;
            border-radius: 12px;
            margin-top: 18px;
        }

        .tenant-edit-panel h4 {
            margin: 0 0 15px;
        }

        .tenant-edit-panel label {
            display: block;
            margin: 10px 0 6px;
            font-weight: 600;
        }

        .tenant-edit-panel input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #d8dce5;
            border-radius: 9px;
            font-size: 14px;
        }

        .tenant-edit-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .tenant-edit-button,
        .tenant-cancel-button {
            padding: 10px 17px;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .tenant-edit-button {
            background: #263b59;
            color: white;
        }

        .tenant-cancel-button {
            background: #e4e7ed;
            color: #333;
        }

        .tenant-action-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .tenant-edit-link {
            display: inline-block;
            padding: 9px 15px;
            border-radius: 9px;
            background: #e9efff;
            color: #294d9b;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .tenant-room-controls select {
            min-width: 0;
        }

        @media (max-width: 600px) {
            .users-search {
                flex-direction: column;
            }

            .users-search input,
            .users-search button,
            .users-search a {
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }

            .tenant-room-controls {
                flex-direction: column;
            }

            .tenant-room-controls select,
            .tenant-room-controls button {
                width: 100%;
            }
        }
    </style>
</head>

<body class="tenant-home">

<div class="tenant-layout">

    <aside class="tenant-sidebar">

        <div class="tenant-brand">
            <div class="brand-icon">DMRP</div>
            <div>
                <h2>DMRP</h2>
                <span>Dormitory Management</span>
            </div>
        </div>

        <p class="sidebar-label">เมนูผู้ดูแลระบบ</p>

        <nav class="tenant-nav">
            <a href="admin_dashboard.php">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="manage_rooms.php">
                <span>▦</span> จัดการห้องพัก
            </a>

            <a href="manage_bookings.php">
                <span>☷</span> จัดการคำขอจองห้องพัก
            </a>

            <a href="manage_users.php" class="active">
                <span>♙</span> จัดการผู้เช่า
            </a>

            <a href="manage_bills.php">
                <span>฿</span> จัดการบิลค่าน้ำค่าไฟ
            </a>

            <a href="manage_payments.php">
                <span>✓</span> ตรวจสอบการชำระเงิน
            </a>

            <a href="payment_history.php">
                <span>☷</span> ประวัติการชำระเงิน
            </a>

            <a href="manage_reports.php">
                <span>＋</span> จัดการปัญหาที่แจ้ง
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="tenant-logout">
                <span>↪</span> ออกจากระบบ
            </a>
        </div>

    </aside>

    <main class="tenant-main">

        <header class="tenant-topbar">
            <div>
                <h1>จัดการข้อมูลผู้เช่า</h1>
                <p>ตรวจสอบข้อมูลและกำหนดห้องพักให้ผู้เช่า</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= e(mb_substr($_SESSION["fullname"] ?? "A", 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= e($_SESSION["fullname"] ?? "ผู้ดูแลระบบ") ?></strong>
                    <span>ผู้ดูแลระบบ</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP TENANT MANAGEMENT</span>
                <h2>จัดการข้อมูลผู้เช่า</h2>
                <p>ดูข้อมูลบัญชีผู้เช่า กำหนดห้องพัก และจัดการบัญชีผู้ใช้งาน</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>รายชื่อผู้เช่าทั้งหมด</h2>
                    <p>พบผู้เช่า <?= count($users) ?> คน</p>
                </div>
            </div>

            <?php if ($message !== ""): ?>
                <div class="users-alert <?= e($messageType) ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <!-- ค้นหาผู้เช่า -->
            <form method="GET" action="manage_users.php" class="users-search">
                <input
                    type="text"
                    name="search"
                    placeholder="ค้นหาชื่อผู้เช่า ชื่อผู้ใช้งาน หรือเลขห้อง..."
                    value="<?= e($search) ?>"
                >

                <button type="submit">ค้นหา</button>

                <?php if ($search !== ""): ?>
                    <a href="manage_users.php">ล้างการค้นหา</a>
                <?php endif; ?>
            </form>

            <?php if (count($users) > 0): ?>

                <div class="tenant-management-list">

                    <?php foreach ($users as $user): ?>

                        <div class="tenant-management-card">

                            <div class="tenant-card-header">
                                <div class="tenant-card-avatar">
                                    <?= e(mb_substr($user["fullname"], 0, 1, "UTF-8")) ?>
                                </div>

                                <div>
                                    <h3><?= e($user["fullname"]) ?></h3>
                                    <span>ผู้เช่า #<?= e($user["id"]) ?></span>
                                </div>
                            </div>

                            <div class="tenant-card-info">

                                <div>
                                    <span>ชื่อผู้ใช้งาน</span>
                                    <strong><?= e($user["username"]) ?></strong>
                                </div>

                                <div>
                                    <span>วันที่สมัคร</span>
                                    <strong><?= e($user["created_at"]) ?></strong>
                                </div>

                                <div>
                                    <span>ห้องพักปัจจุบัน</span>
                                    <strong>
                                        <?= $user["room_number"]
                                            ? "ห้อง " . e($user["room_number"])
                                            : "ยังไม่ได้กำหนดห้อง" ?>
                                    </strong>
                                </div>

                            </div>

                            <!-- ฟอร์มกำหนดห้อง -->
                            <form method="POST" action="manage_users.php"
                                  class="tenant-room-form">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION["users_token"]) ?>">

                                <input type="hidden" name="action"
                                       value="assign_room">

                                <input type="hidden" name="tenant_id"
                                       value="<?= e($user["id"]) ?>">

                                <label>กำหนดห้องพักให้ผู้เช่า</label>

                                <div class="tenant-room-controls">

                                    <select name="room_id" required>
                                        <option value="">-- เลือกห้องพัก --</option>

                                        <?php foreach ($rooms as $room): ?>

                                            <?php
                                            $isCurrentRoom =
                                                (int)$user["room_id"] === (int)$room["id"];

                                            $isUnavailable =
                                                $room["status"] !== "ว่าง"
                                                && !$isCurrentRoom;
                                            ?>

                                            <option
                                                value="<?= e($room["id"]) ?>"
                                                <?= $isCurrentRoom ? "selected" : "" ?>
                                                <?= $isUnavailable ? "disabled" : "" ?>
                                            >
                                                ห้อง <?= e($room["room_number"]) ?>
                                                <?= $isCurrentRoom ? "(ห้องปัจจุบัน)" : "" ?>
                                                <?= $isUnavailable ? "(ไม่ว่าง)" : "" ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" class="tenant-save-button">
                                        บันทึกห้องพัก
                                    </button>

                                </div>
                            </form>

                            <!-- ฟอร์มแก้ไขข้อมูล -->
                            <?php if ((int)$edit_id === (int)$user["id"]): ?>

                                <div class="tenant-edit-panel">

                                    <h4>แก้ไขข้อมูลผู้เช่า</h4>

                                    <form method="POST" action="manage_users.php">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["users_token"]) ?>">

                                        <input type="hidden" name="action"
                                               value="update_profile">

                                        <input type="hidden" name="tenant_id"
                                               value="<?= e($user["id"]) ?>">

                                        <label>ชื่อ - นามสกุล</label>
                                        <input
                                            type="text"
                                            name="fullname"
                                            value="<?= e($user["fullname"]) ?>"
                                            maxlength="150"
                                            required
                                        >

                                        <label>ชื่อผู้ใช้งาน</label>
                                        <input
                                            type="text"
                                            name="username"
                                            value="<?= e($user["username"]) ?>"
                                            maxlength="100"
                                            required
                                        >

                                        <div class="tenant-edit-actions">
                                            <button type="submit"
                                                    class="tenant-edit-button">
                                                บันทึกข้อมูล
                                            </button>

                                            <a href="manage_users.php"
                                               class="tenant-cancel-button">
                                                ยกเลิก
                                            </a>
                                        </div>

                                    </form>
                                </div>

                            <?php endif; ?>

                            <div class="tenant-card-footer">

                                <div class="tenant-action-row">

                                    <a href="manage_users.php?edit=<?= urlencode($user["id"]) ?>"
                                       class="tenant-edit-link">
                                        แก้ไขข้อมูล
                                    </a>

                                    <a href="reset_password.php?id=<?= urlencode($user["id"]) ?>"
                                       class="tenant-reset-button">
                                        รีเซ็ตรหัสผ่าน
                                    </a>

                                </div>

                                <form method="POST" action="delete_user.php"
                                      onsubmit="return confirm('ยืนยันการลบบัญชีผู้เช่านี้หรือไม่?');">

                                    <input type="hidden" name="id"
                                           value="<?= e($user["id"]) ?>">

                                    <button type="submit" class="tenant-delete-button">
                                        ลบบัญชีผู้เช่า
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="tenant-empty-state">
                    <h3>ไม่พบข้อมูลผู้เช่า</h3>
                    <p>
                        <?= $search !== ""
                            ? "ลองตรวจสอบคำค้นหาอีกครั้ง"
                            : "เมื่อมีผู้เช่าสมัครสมาชิก ข้อมูลจะแสดงที่นี่" ?>
                    </p>
                </div>

            <?php endif; ?>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Admin Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
