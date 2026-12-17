<?php
require __DIR__ . '/includes/layout.php';
$member = current_member();
if (!$member) {
    header('Location: login.php');
    exit;
}

$pdo = db();
$msg = '';
$err = '';
$errField = '';
$postedAct = '';
$formFullName = $member['full_name'];
$formPhone = $member['phone'];
$formEmail = $member['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $postedAct = $act;
    if ($act === 'update_profile') {
        $rawFullName = trim($_POST['full_name'] ?? '');
        $formFullName = $rawFullName;
        $fullName = $rawFullName !== '' ? $rawFullName : $member['username'];
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $formPhone = $phone;
        $formEmail = $email;

        if ($phone !== '' && !preg_match('/^[0-9]{9,10}$/', $phone)) {
            $err = 'หมายเลขโทรศัพท์ต้องเป็นตัวเลข 9-10 หลักเท่านั้น';
            $errField = 'phone';
        } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email))) {
            $err = 'กรุณากรอกอีเมลให้อยู่ในรูปแบบที่ถูกต้อง เช่น name@example.com';
            $errField = 'email';
        } else {
            $pdo->prepare("UPDATE users SET full_name=?, phone=?, email=? WHERE id=? AND role='member'")
                ->execute([$fullName, $phone, $email, $member['id']]);
            $msg = 'อัปเดตข้อมูลส่วนตัวเรียบร้อยแล้ว';
            $stM = $pdo->prepare("SELECT id, username, full_name, phone, email, role, active FROM users WHERE id=?");
            $stM->execute([$member['id']]);
            $member = $stM->fetch();
            $formFullName = $member['full_name'];
            $formPhone = $member['phone'];
            $formEmail = $member['email'];
        }
    } elseif ($act === 'change_pass') {
        $oldP = $_POST['old_password'] ?? '';
        $newP = $_POST['new_password'] ?? '';
        $chk = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
        $chk->execute([$member['id']]);
        $hash = (string)$chk->fetchColumn();
        if (!password_verify($oldP, $hash)) {
            $err = 'รหัสผ่านเดิมไม่ถูกต้อง';
            $errField = 'old_password';
        } elseif (mb_strlen($newP) < 8) {
            $err = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษรขึ้นไป';
            $errField = 'new_password';
        } else {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")
                ->execute([password_hash($newP, PASSWORD_DEFAULT), $member['id']]);
            $msg = 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว';
        }
    }
}

$keepEditOpen = ($_SERVER['REQUEST_METHOD'] === 'POST' && $err !== '');

// Active / unfinished orders for top banner (includes pending payment & paid in-progress)
$stActive = $pdo->prepare("
    SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(name,' (หวาน ',sweetness,') ×',qty) SEPARATOR ', ') FROM order_items WHERE order_id=o.id) AS items_text
    FROM orders o
    WHERE o.member_id=?
      AND (o.status='pending' OR (o.status='paid' AND o.fulfillment_status IN ('waiting','preparing','ready')))
    ORDER BY o.id DESC
    LIMIT 10
");
$stActive->execute([$member['id']]);
$activeOrders = $stActive->fetchAll();

// Order history: paid orders only (excludes cancelled / expired / unpaid pending)
$st = $pdo->prepare("
    SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(name,' (หวาน ',sweetness,') ×',qty) SEPARATOR ', ') FROM order_items WHERE order_id=o.id) AS items_text
    FROM orders o
    WHERE o.member_id=? AND o.status='paid'
    ORDER BY o.id DESC
    LIMIT 60
");
$st->execute([$member['id']]);
$orders = $st->fetchAll();

// Member lifetime stats (paid orders)
$stCups = $pdo->prepare("
    SELECT COALESCE(SUM(oi.qty), 0)
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.member_id=? AND o.status='paid'
");
$stCups->execute([$member['id']]);
$totalCups = (int)$stCups->fetchColumn();

$stFav = $pdo->prepare("
    SELECT oi.name, SUM(oi.qty) AS c
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.member_id=? AND o.status='paid'
    GROUP BY oi.name
    ORDER BY c DESC, oi.name ASC
    LIMIT 1
");
$stFav->execute([$member['id']]);
$favDrink = $stFav->fetch();

// Fetch reorder payloads for listed orders (clamped to currently active products & stock)
$reorderByOrder = [];
if ($orders) {
    $oids = array_map(fn($x) => (int)$x['id'], $orders);
    $ph = implode(',', array_fill(0, count($oids), '?'));
    $itSt = $pdo->prepare("
        SELECT oi.order_id, oi.product_id, oi.sweetness, oi.qty,
               p.name AS cur_name, p.price AS cur_price, p.stock AS cur_stock, p.active AS cur_active
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id IN ($ph) AND p.active = 1 AND p.stock > 0
    ");
    $itSt->execute($oids);
    foreach ($itSt->fetchAll() as $ir) {
        $oid = (int)$ir['order_id'];
        $reorderByOrder[$oid][] = [
            'id' => (int)$ir['product_id'],
            'name' => (string)$ir['cur_name'],
            'price' => (float)$ir['cur_price'],
            'sweetness' => (string)$ir['sweetness'],
            'qty' => min((int)$ir['qty'], (int)$ir['cur_stock']),
            'stock' => (int)$ir['cur_stock'],
        ];
    }
}

$thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$fmtThaiDt = function (string $dt) use ($thaiMonths): string {
    $ts = strtotime($dt);
    if (!$ts) return $dt;
    $d = (int)date('j', $ts);
    $m = $thaiMonths[(int)date('n', $ts)] ?? '';
    $y = ((int)date('Y', $ts) + 543) % 100;
    return sprintf('%d %s %02d · %s น.', $d, $m, $y, date('H:i', $ts));
};

$nowDate = date('Y-m-d');
$nowWeek = date('o-W');
$nowMonth = date('Y-m');

$totalSpent = 0.0;
$periodCounts = ['today' => 0, 'week' => 0, 'month' => 0, 'all' => count($orders)];
$periodTotals = ['today' => 0.0, 'week' => 0.0, 'month' => 0.0, 'all' => 0.0];

foreach ($orders as &$o) {
    $ts = strtotime((string)$o['created_at']) ?: 0;
    $isToday = $ts && date('Y-m-d', $ts) === $nowDate;
    $isWeek = $ts && date('o-W', $ts) === $nowWeek;
    $isMonth = $ts && date('Y-m', $ts) === $nowMonth;
    $o['_today'] = $isToday;
    $o['_week'] = $isWeek;
    $o['_month'] = $isMonth;
    $o['_thai_dt'] = $fmtThaiDt((string)$o['created_at']);

    $amt = (float)$o['pay_amount'];
    $totalSpent += $amt;
    $periodTotals['all'] += $amt;
    if ($isToday) {
        $periodCounts['today']++;
        $periodTotals['today'] += $amt;
    }
    if ($isWeek) {
        $periodCounts['week']++;
        $periodTotals['week'] += $amt;
    }
    if ($isMonth) {
        $periodCounts['month']++;
        $periodTotals['month'] += $amt;
    }
}
unset($o);

$payTh = ['pending' => 'รอชำระเงิน', 'paid' => 'ชำระแล้ว', 'late' => 'โอนช้า', 'expired' => 'หมดเวลา', 'cancelled' => 'ยกเลิก'];
$fulTh = ['waiting' => 'รอคิว', 'preparing' => 'กำลังชง', 'ready' => 'พร้อมรับสินค้า', 'completed' => 'รับแล้ว', 'cancelled' => 'ยกเลิก'];
$fulCls = ['waiting' => 'secondary', 'preparing' => 'warning text-dark', 'ready' => 'success', 'completed' => 'success', 'cancelled' => 'dark'];

site_header('ข้อมูลบัญชีสมาชิก', 'profile');
?>

<div class="mx-auto" style="max-width:1060px">
  <?php if ($msg): ?>
    <div class="alert alert-success py-2 small mb-3 rounded-3" role="status" aria-live="polite">
      <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i> <?= h($msg) ?>
    </div>
  <?php endif; ?>
  <?php if ($err && !$keepEditOpen): ?>
    <div class="alert alert-danger py-2 small mb-3 rounded-3" role="alert">
      <i class="bi bi-exclamation-circle-fill me-1" aria-hidden="true"></i> <?= h($err) ?>
    </div>
  <?php endif; ?>

  <!-- Active Order Banner (only shown when member has unfinished orders) -->
  <?php if (!empty($activeOrders)):
    $lead = $activeOrders[0];
    $isReadyLead = $lead['status'] === 'paid' && $lead['fulfillment_status'] === 'ready';
    $isPendingLead = $lead['status'] === 'pending';
  ?>
    <section class="profile-active-banner <?= $isReadyLead ? 'is-ready' : ($isPendingLead ? 'is-pending' : '') ?> mb-3" aria-label="ออเดอร์ที่กำลังดำเนินการ">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 min-width-0">
          <span class="profile-active-icon" aria-hidden="true">
            <i class="bi <?= $isReadyLead ? 'bi-bell-fill' : ($isPendingLead ? 'bi-qr-code-scan' : 'bi-cup-hot-fill') ?>"></i>
          </span>
          <div class="min-width-0">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="fw-bold">ออเดอร์กำลังดำเนินการ #<?= h($lead['code']) ?></span>
              <span class="badge rounded-pill <?= $isReadyLead ? 'bg-success' : ($isPendingLead ? 'bg-warning text-dark' : 'bg-light text-dark border') ?>">
                <?= $isPendingLead
                  ? (($lead['slip_status'] ?? 'none') === 'uploaded' ? 'รอตรวจสลิป' : 'รอชำระเงิน')
                  : ($fulTh[$lead['fulfillment_status']] ?? $lead['fulfillment_status']) ?>
              </span>
              <?php if (count($activeOrders) > 1): ?>
                <span class="small opacity-75">(+<?= count($activeOrders) - 1 ?> รายการ)</span>
              <?php endif; ?>
            </div>
            <div class="small text-truncate opacity-90"><?= h($lead['items_text']) ?></div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <?php if ($isPendingLead): ?>
            <a href="pay.php?c=<?= h($lead['code']) ?>" class="btn btn-sm btn-o px-3 rounded-pill">
              <i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i> ชำระเงินทันที
            </a>
          <?php else: ?>
            <a href="track.php?c=<?= h($lead['code']) ?><?= $isReadyLead ? '&ticket=1' : '' ?>" class="btn btn-sm <?= $isReadyLead ? 'btn-success' : 'btn-o' ?> px-3 rounded-pill">
              <i class="bi <?= $isReadyLead ? 'bi-ticket-detailed-fill' : 'bi-geo-alt-fill' ?> me-1" aria-hidden="true"></i>
              <?= $isReadyLead ? 'เปิดบัตรคิวรับของ' : 'ติดตามสถานะ' ?>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- Compact Profile & Stats Card (Above the Fold) -->
  <section class="surface-card profile-hero-card mb-3" aria-label="ข้อมูลสมาชิกและสถิติการสั่งซื้อ">
    <div class="profile-top-row">
      <div class="d-flex align-items-center gap-3 min-width-0">
        <div class="profile-avatar-mark" aria-hidden="true">
          <i class="bi bi-person-fill"></i>
        </div>
        <div class="min-width-0">
          <h1 class="h5 fw-bold mb-0 text-truncate"><?= h($member['full_name']) ?></h1>
          <div class="small text-muted text-truncate">
            @<?= h($member['username']) ?> · โทร <?= h($member['phone'] ?: '-') ?>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
        <button type="button" class="btn btn-sm btn-outline-o rounded-pill profile-action-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
          <i class="bi bi-sliders" aria-hidden="true"></i>
          <span>แก้ไขข้อมูล / รหัสผ่าน</span>
        </button>
        <a href="logout.php" class="btn btn-sm btn-outline-danger rounded-pill profile-action-btn">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span>ออกจากระบบ</span>
        </a>
      </div>
    </div>

    <div class="profile-stats-strip">
      <div class="profile-stat-item">
        <span class="profile-stat-label">ยอดใช้จ่ายสะสม</span>
        <span class="profile-stat-val price">฿<?= baht($totalSpent) ?></span>
      </div>
      <div class="profile-stat-item">
        <span class="profile-stat-label">จำนวนแก้วที่สั่งทั้งหมด</span>
        <span class="profile-stat-val"><?= $totalCups ?> <small class="fw-normal text-muted">แก้ว</small></span>
      </div>
      <div class="profile-stat-item">
        <span class="profile-stat-label">เมนูที่สั่งบ่อยที่สุด</span>
        <span class="profile-stat-val text-truncate" title="<?= $favDrink ? h($favDrink['name']) : '' ?>">
          <?= $favDrink ? h($favDrink['name']) . ' <small class="fw-normal text-muted">(' . (int)$favDrink['c'] . ' แก้ว)</small>' : '<span class="text-muted fw-normal">ยังไม่มีข้อมูล</span>' ?>
        </span>
      </div>
    </div>
  </section>

  <!-- Order History Card with Period Filter Tabs -->
  <section class="surface-card p-3 p-md-4" aria-label="ประวัติคำสั่งซื้อของฉัน">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h2 class="h5 fw-bold mb-0">ประวัติคำสั่งซื้อของฉัน</h2>
        <div id="periodSummaryText" class="small text-muted">
          ทั้งหมด: <?= $periodCounts['all'] ?> ออเดอร์ · ยอดรวม ฿<?= baht($periodTotals['all']) ?>
        </div>
      </div>
      <a href="index.php" class="btn btn-o btn-sm rounded-pill px-3">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> สั่งเครื่องดื่มใหม่
      </a>
    </div>

    <!-- Period Filter Pill Tabs (Instant Client-Side Filter) -->
    <div class="profile-period-tabs mb-3" id="profilePeriodTabs" role="tablist" aria-label="กรองประวัติคำสั่งซื้อตามช่วงเวลา">
      <button type="button" class="cat-pill" role="tab" aria-selected="false" data-period="today">
        วันนี้ <span class="cat-pill-count">(<?= $periodCounts['today'] ?>)</span>
      </button>
      <button type="button" class="cat-pill" role="tab" aria-selected="false" data-period="week">
        สัปดาห์นี้ <span class="cat-pill-count">(<?= $periodCounts['week'] ?>)</span>
      </button>
      <button type="button" class="cat-pill" role="tab" aria-selected="false" data-period="month">
        เดือนนี้ <span class="cat-pill-count">(<?= $periodCounts['month'] ?>)</span>
      </button>
      <button type="button" class="cat-pill active" role="tab" aria-selected="true" data-period="all">
        ทั้งหมด <span class="cat-pill-count">(<?= $periodCounts['all'] ?>)</span>
      </button>
    </div>

    <!-- Dynamic Period Empty State -->
    <div id="periodEmptyState" class="profile-empty-box text-center py-4 px-3 <?= $orders ? 'd-none' : '' ?>" role="status" aria-live="polite">
      <i class="bi bi-cup-straw fs-2 d-block mb-2" style="color:var(--o1)" aria-hidden="true"></i>
      <div class="fw-semibold text-dark mb-1" id="periodEmptyTitle">ยังไม่มีประวัติคำสั่งซื้อในระบบ</div>
      <div class="small text-muted mb-3">เลือกเมนูโปรด ปรับระดับความหวาน แล้วสั่งล่วงหน้าได้เลย</div>
      <a href="index.php" class="btn btn-sm btn-o rounded-pill px-4">
        <i class="bi bi-grid me-1" aria-hidden="true"></i> ไปหน้าเมนูเครื่องดื่ม
      </a>
    </div>

    <?php if ($orders): ?>
      <!-- Mobile Card View (< 768px) -->
      <div class="d-md-none d-flex flex-column gap-2" id="profileOrdersMobile">
        <?php foreach ($orders as $o):
          $reItems = $reorderByOrder[(int)$o['id']] ?? [];
          $isDone = $o['fulfillment_status'] === 'completed';
        ?>
          <article class="profile-order-card"
            data-order-item="1"
            data-today="<?= $o['_today'] ? '1' : '0' ?>"
            data-week="<?= $o['_week'] ? '1' : '0' ?>"
            data-month="<?= $o['_month'] ? '1' : '0' ?>"
            data-paid="1"
            data-amount="<?= number_format((float)$o['pay_amount'], 2, '.', '') ?>">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
              <div>
                <b style="color:var(--o1)">#<?= h($o['code']) ?></b>
                <div class="small text-muted" style="font-size:.78rem"><?= h($o['_thai_dt']) ?></div>
              </div>
              <span class="price fw-bold">฿<?= baht($o['pay_amount']) ?></span>
            </div>
            <div class="small text-dark mb-2"><?= h($o['items_text']) ?></div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
              <div class="d-flex flex-wrap gap-1">
                <span class="badge bg-success">ชำระแล้ว</span>
                <span class="badge bg-<?= $fulCls[$o['fulfillment_status']] ?? 'secondary' ?>">
                  <?= $fulTh[$o['fulfillment_status']] ?? $o['fulfillment_status'] ?>
                </span>
              </div>
              <div class="d-flex gap-2">
                <?php if (!empty($reItems)): ?>
                  <button type="button" class="btn btn-sm btn-outline-o rounded-pill px-3 reorder-btn"
                    data-reorder="<?= h(json_encode($reItems, JSON_UNESCAPED_UNICODE)) ?>"
                    data-order-label="<?= h($o['items_text']) ?>">
                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>สั่งซ้ำ
                  </button>
                <?php endif; ?>
                <?php if ($isDone): ?>
                  <a href="track.php?c=<?= h($o['code']) ?>" class="btn btn-sm btn-light border rounded-pill px-3">ดูใบเสร็จ</a>
                <?php else: ?>
                  <a href="track.php?c=<?= h($o['code']) ?>" class="btn btn-sm btn-o rounded-pill px-3">ติดตามสถานะ</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <!-- Desktop Table View (>= 768px) -->
      <div class="table-responsive d-none d-md-block" id="profileOrdersTableWrap">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th class="py-2">หมายเลขออเดอร์</th>
              <th class="py-2">รายการเครื่องดื่ม</th>
              <th class="py-2">ยอดชำระ</th>
              <th class="py-2">การชำระ</th>
              <th class="py-2">สถานะสินค้า</th>
              <th class="py-2 text-end">ดำเนินการ</th>
            </tr>
          </thead>
          <tbody id="profileOrdersTbody">
            <?php foreach ($orders as $o):
              $reItems = $reorderByOrder[(int)$o['id']] ?? [];
              $isDone = $o['fulfillment_status'] === 'completed';
            ?>
              <tr data-order-item="1"
                  data-today="<?= $o['_today'] ? '1' : '0' ?>"
                  data-week="<?= $o['_week'] ? '1' : '0' ?>"
                  data-month="<?= $o['_month'] ? '1' : '0' ?>"
                  data-paid="1"
                  data-amount="<?= number_format((float)$o['pay_amount'], 2, '.', '') ?>">
                <td class="py-2">
                  <b style="color:var(--o1)">#<?= h($o['code']) ?></b>
                  <div class="small text-muted" style="font-size:.76rem"><?= h($o['_thai_dt']) ?></div>
                </td>
                <td class="small py-2"><?= h($o['items_text']) ?></td>
                <td class="price py-2">฿<?= baht($o['pay_amount']) ?></td>
                <td class="py-2">
                  <span class="badge bg-success">ชำระแล้ว</span>
                </td>
                <td class="py-2">
                  <span class="badge bg-<?= $fulCls[$o['fulfillment_status']] ?? 'secondary' ?>">
                    <?= $fulTh[$o['fulfillment_status']] ?? $o['fulfillment_status'] ?>
                  </span>
                </td>
                <td class="text-end py-2">
                  <div class="d-inline-flex gap-2">
                    <?php if (!empty($reItems)): ?>
                      <button type="button" class="btn btn-sm btn-outline-o rounded-pill px-3 reorder-btn"
                        data-reorder="<?= h(json_encode($reItems, JSON_UNESCAPED_UNICODE)) ?>"
                        data-order-label="<?= h($o['items_text']) ?>">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>สั่งซ้ำ
                      </button>
                    <?php endif; ?>
                    <?php if ($isDone): ?>
                      <a href="track.php?c=<?= h($o['code']) ?>" class="btn btn-sm btn-light border rounded-pill px-3">ดูใบเสร็จ</a>
                    <?php else: ?>
                      <a href="track.php?c=<?= h($o['code']) ?>" class="btn btn-sm btn-o rounded-pill px-3">ติดตามสถานะ</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<!-- Edit Profile & Password Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalTitle" aria-hidden="true" data-auto-open="<?= $keepEditOpen ? '1' : '0' ?>">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:18px">
      <div class="modal-header border-bottom px-4 py-3">
        <h2 class="modal-title h6 fw-bold mb-0" id="editProfileModalTitle">
          <i class="bi bi-sliders me-1" style="color:var(--o1)" aria-hidden="true"></i> แก้ไขข้อมูลส่วนตัวและรหัสผ่าน
        </h2>
        <button type="button" class="btn-close modal-close-btn" data-bs-dismiss="modal" aria-label="ปิด"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-4">
          <div class="col-lg-7">
            <form method="post">
              <input type="hidden" name="act" value="update_profile">
              <h3 class="h6 fw-bold mb-3">ข้อมูลสมาชิก</h3>
              <?php if ($err && $postedAct === 'update_profile'): ?>
                <div role="alert" class="alert alert-danger py-2 small mb-3"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> <?= h($err) ?></div>
              <?php endif; ?>
              <div class="row g-3">
                <div class="col-12">
                  <label for="profFullName" class="form-label small fw-semibold">ชื่อที่ใช้แสดง</label>
                  <input id="profFullName" name="full_name" autocomplete="name" class="form-control" value="<?= h($formFullName) ?>">
                </div>
                <div class="col-md-6">
                  <label for="profPhone" class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                  <input id="profPhone" name="phone" type="tel" autocomplete="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{9,10}" maxlength="10" class="form-control <?= $errField === 'phone' ? 'is-invalid' : '' ?>" placeholder="เช่น 0812345678" value="<?= h($formPhone) ?>" <?= $errField === 'phone' ? 'aria-invalid="true" aria-describedby="profPhoneErr"' : '' ?>>
                  <?php if ($errField === 'phone'): ?><div id="profPhoneErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label for="profEmail" class="form-label small fw-semibold">อีเมล</label>
                  <input id="profEmail" name="email" type="email" autocomplete="email" pattern="^[^\s@]+@[^\s@]+\.[^\s@]{2,}$" class="form-control <?= $errField === 'email' ? 'is-invalid' : '' ?>" placeholder="name@example.com" value="<?= h($formEmail) ?>" <?= $errField === 'email' ? 'aria-invalid="true" aria-describedby="profEmailErr"' : '' ?>>
                  <?php if ($errField === 'email'): ?><div id="profEmailErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
                </div>
                <div class="col-12">
                  <button class="btn btn-o px-4">บันทึกข้อมูลส่วนตัว</button>
                </div>
              </div>
            </form>
          </div>
          <div class="col-lg-5 border-lg-start">
            <form method="post">
              <input type="hidden" name="act" value="change_pass">
              <h3 class="h6 fw-bold mb-3">เปลี่ยนรหัสผ่าน</h3>
              <?php if ($err && $postedAct === 'change_pass'): ?>
                <div role="alert" class="alert alert-danger py-2 small mb-3"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> <?= h($err) ?></div>
              <?php endif; ?>
              <div class="mb-3">
                <label for="profOldPass" class="form-label small fw-semibold">รหัสผ่านปัจจุบัน</label>
                <div class="password-field-wrap">
                  <input id="profOldPass" name="old_password" type="password" autocomplete="current-password" class="form-control <?= $errField === 'old_password' ? 'is-invalid' : '' ?>" <?= $errField === 'old_password' ? 'aria-invalid="true" aria-describedby="profOldPassErr"' : '' ?> required>
                  <button type="button" class="password-toggle-btn" data-toggle-password="profOldPass" aria-label="แสดงรหัสผ่านปัจจุบัน" aria-pressed="false">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                  </button>
                </div>
                <?php if ($errField === 'old_password'): ?><div id="profOldPassErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
              </div>
              <div class="mb-3">
                <label for="profNewPass" class="form-label small fw-semibold">รหัสผ่านใหม่ (8 ตัวอักษรขึ้นไป)</label>
                <div class="password-field-wrap">
                  <input id="profNewPass" name="new_password" type="password" autocomplete="new-password" minlength="8" class="form-control <?= $errField === 'new_password' ? 'is-invalid' : '' ?>" placeholder="อย่างน้อย 8 ตัวอักษร" <?= $errField === 'new_password' ? 'aria-invalid="true" aria-describedby="profNewPassErr"' : '' ?> required>
                  <button type="button" class="password-toggle-btn" data-toggle-password="profNewPass" aria-label="แสดงรหัสผ่านใหม่" aria-pressed="false">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                  </button>
                </div>
                <?php if ($errField === 'new_password'): ?><div id="profNewPassErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
              </div>
              <button class="btn btn-outline-o w-100">อัปเดตรหัสผ่าน</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 1-Click Reorder Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3 p-md-4" style="z-index:var(--z-toast)" id="profileToastWrap" aria-live="polite" aria-atomic="true"></div>

<?php site_footer(); ?>
