<?php
require_once __DIR__ . '/../backoffice_auth.php';
require_once __DIR__ . '/../paynoi.php';
date_default_timezone_set('Asia/Bangkok');

$portal = defined('CURRENT_PORTAL') ? CURRENT_PORTAL : 'staff';
init_portal_session($portal);
$staff = current_staff();
if (!$staff) {
    json_out(['error' => 'Unauthorized'], 401);
}

$pdo = db();
$isAdminPortal = is_admin();
$todayDate = date('Y-m-d');

function notif_format_time(?string $dt): array
{
    if (!$dt) return ['relative' => '-', 'thai' => '-'];
    $ts = strtotime($dt);
    if (!$ts) return ['relative' => (string)$dt, 'thai' => (string)$dt];
    static $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $thai = sprintf('%d %s %02d · %s น.', (int)date('j', $ts), $months[(int)date('n', $ts)] ?? '', ((int)date('Y', $ts) + 543) % 100, date('H:i', $ts));
    $diff = time() - $ts;
    if ($diff < 60) {
        $rel = 'เมื่อสักครู่';
    } elseif ($diff < 3600) {
        $rel = floor($diff / 60) . ' นาทีที่แล้ว';
    } elseif ($diff < 86400) {
        $rel = floor($diff / 3600) . ' ชั่วโมงที่แล้ว';
    } elseif ($diff < 172800) {
        $rel = 'เมื่อวาน · ' . date('H:i', $ts) . ' น.';
    } else {
        $rel = $thai;
    }
    return ['relative' => $rel, 'thai' => $thai];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    $notifId = (int)($_POST['id'] ?? 0);
    if ($notifId > 0) {
        $st = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=?");
        $st->execute([$notifId]);
    } else {
        $pdo->exec("UPDATE notifications SET is_read=1 WHERE is_read=0");
    }
    $stUnreadAfter = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND DATE(created_at) = ?");
    $stUnreadAfter->execute([$todayDate]);
    $unreadAfter = (int)$stUnreadAfter->fetchColumn();
    $lowStockAfter = $isAdminPortal ? (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1 AND stock <= low_stock_threshold")->fetchColumn() : 0;
    json_out([
        'ok' => true,
        'unread_count' => $unreadAfter,
        'badge_count' => $unreadAfter + $lowStockAfter,
    ]);
}

// Live Order Search endpoint (Admin & Staff with orders permission)
if (($_GET['action'] ?? '') === 'search') {
    if (!has_perm('orders')) {
        json_out(['results' => []]);
    }
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        json_out(['results' => []]);
    }
    $like = '%' . $q . '%';
    $st = $pdo->prepare("
        SELECT o.id, o.code, o.customer_name, o.customer_phone, o.pay_amount, o.status, o.fulfillment_status, o.created_at,
               (SELECT GROUP_CONCAT(CONCAT(name,' ×',qty) SEPARATOR ', ') FROM order_items WHERE order_id=o.id) AS items_text
        FROM orders o
        WHERE o.code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?
        ORDER BY o.id DESC
        LIMIT 8
    ");
    $st->execute([$like, $like, $like]);
    $rows = $st->fetchAll();
    $results = [];
    foreach ($rows as $r) {
        $results[] = [
            'code' => (string)$r['code'],
            'customer_name' => (string)($r['customer_name'] ?: 'ลูกค้าหน้าร้าน'),
            'pay_amount' => number_format((float)$r['pay_amount'], 2),
            'status' => (string)$r['status'],
            'fulfillment_status' => (string)$r['fulfillment_status'],
            'items_text' => (string)($r['items_text'] ?? ''),
        ];
    }
    json_out(['results' => $results]);
}

paynoi_match();

$stUnread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND DATE(created_at) = ?");
$stUnread->execute([$todayDate]);
$unread = (int)$stUnread->fetchColumn();
$queueCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND fulfillment_status IN ('waiting','preparing')")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1 AND stock <= low_stock_threshold")->fetchColumn();
$problemCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE (status='pending' AND slip_status='uploaded') OR status='late'")->fetchColumn();
$stItems = $pdo->prepare("SELECT id, order_id, order_code, notif_type, title, message, is_read, created_at FROM notifications WHERE DATE(created_at) = ? ORDER BY id DESC LIMIT 15");
$stItems->execute([$todayDate]);
$rawItems = $stItems->fetchAll();
$items = [];
foreach ($rawItems as $row) {
    $tf = notif_format_time((string)$row['created_at']);
    $row['is_read'] = (int)$row['is_read'];
    $row['time_relative'] = $tf['relative'];
    $row['time_thai'] = $tf['thai'];
    $items[] = $row;
}

$lowStockItems = [];
if ($isAdminPortal && $lowStockCount > 0) {
    $lowStockItems = $pdo->query("SELECT id, name, stock FROM products WHERE active=1 AND stock <= low_stock_threshold ORDER BY stock ASC LIMIT 3")->fetchAll();
}

$badgeCount = $isAdminPortal
    ? ($unread + $lowStockCount)
    : $unread;

json_out([
    'role' => $isAdminPortal ? 'admin' : 'staff',
    'unread_count' => $unread,
    'queue_count' => $queueCount,
    'low_stock_count' => $lowStockCount,
    'problem_count' => $problemCount,
    'badge_count' => $badgeCount,
    'low_stock_items' => $lowStockItems,
    'items' => $items,
]);
