<?php
require_once __DIR__ . '/../backoffice_layout.php';
$portal = defined('CURRENT_PORTAL') ? CURRENT_PORTAL : 'staff';
$staff = require_portal_user($portal, 'dashboard');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_perm('stock')) {
    if (isset($_POST['restock_id'], $_POST['add_qty'])) {
        $pid = (int)$_POST['restock_id'];
        $add = (int)$_POST['add_qty'];
        if ($add !== 0) {
            $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock + ?) WHERE id=?")->execute([$add, $pid]);
            $stAfter = $pdo->prepare("SELECT stock FROM products WHERE id=?");
            $stAfter->execute([$pid]);
            $after = (int)$stAfter->fetchColumn();
            log_stock_change($pdo, $pid, $add, $after, 'เติม/ปรับสต๊อกหน้า Dashboard', (int)$staff['id']);
        }
        header('Location: index.php?stock_saved=1');
        exit;
    }
    if (isset($_POST['set_stock_id'], $_POST['exact_stock'])) {
        $pid = (int)$_POST['set_stock_id'];
        $exact = max(0, (int)$_POST['exact_stock']);
        $stOld = $pdo->prepare("SELECT stock FROM products WHERE id=?");
        $stOld->execute([$pid]);
        $old = (int)$stOld->fetchColumn();
        $pdo->prepare("UPDATE products SET stock=? WHERE id=?")->execute([$exact, $pid]);
        log_stock_change($pdo, $pid, $exact - $old, $exact, 'ตั้งค่าสต๊อกคงเหลือ', (int)$staff['id']);
        header('Location: index.php?stock_saved=1');
        exit;
    }
}

$todaySales = (float)$pdo->query("SELECT COALESCE(SUM(pay_amount),0) FROM orders WHERE status='paid' AND DATE(COALESCE(paid_at,created_at))=CURDATE()")->fetchColumn();
$todayPaidOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND DATE(COALESCE(paid_at,created_at))=CURDATE()")->fetchColumn();
$todayCancelledOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('cancelled','expired') AND DATE(created_at)=CURDATE()")->fetchColumn();
$todayCups = (int)$pdo->query("SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND DATE(COALESCE(o.paid_at,o.created_at))=CURDATE()")->fetchColumn();
$queueCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND fulfillment_status IN ('waiting','preparing')")->fetchColumn();
$readyCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND fulfillment_status='ready'")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1 AND stock <= low_stock_threshold")->fetchColumn();

$canSeeReports = has_perm('reports');
$weekSales = 0;
$monthSales = 0;
$weeklyData = [];
$monthlyData = [];
$topDrinks = [];

if ($canSeeReports) {
    $thaiMonthsShort = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $weekSales = (float)$pdo->query("SELECT COALESCE(SUM(pay_amount),0) FROM orders WHERE status='paid' AND COALESCE(paid_at,created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetchColumn();
    $monthSales = (float)$pdo->query("SELECT COALESCE(SUM(pay_amount),0) FROM orders WHERE status='paid' AND YEAR(COALESCE(paid_at,created_at))=YEAR(CURDATE()) AND MONTH(COALESCE(paid_at,created_at))=MONTH(CURDATE())")->fetchColumn();

    $wRows = $pdo->query("SELECT DATE(COALESCE(paid_at,created_at)) d, COALESCE(SUM(pay_amount),0) s FROM orders WHERE status='paid' AND COALESCE(paid_at,created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(COALESCE(paid_at,created_at))")->fetchAll(PDO::FETCH_KEY_PAIR);
    $wCups = $pdo->query("SELECT DATE(COALESCE(o.paid_at,o.created_at)) d, COALESCE(SUM(oi.qty),0) c FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND COALESCE(o.paid_at,o.created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(COALESCE(o.paid_at,o.created_at))")->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $weeklyData[] = [
            'label' => date('d/m', strtotime($d)),
            'value' => (float)($wRows[$d] ?? 0),
            'cups' => (int)($wCups[$d] ?? 0),
        ];
    }

    $mRows = $pdo->query("SELECT DATE_FORMAT(COALESCE(paid_at,created_at),'%Y-%m') m, COALESCE(SUM(pay_amount),0) s FROM orders WHERE status='paid' AND COALESCE(paid_at,created_at) >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(COALESCE(paid_at,created_at),'%Y-%m')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $mCups = $pdo->query("SELECT DATE_FORMAT(COALESCE(o.paid_at,o.created_at),'%Y-%m') m, COALESCE(SUM(oi.qty),0) c FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND COALESCE(o.paid_at,o.created_at) >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(COALESCE(o.paid_at,o.created_at),'%Y-%m')")->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = 5; $i >= 0; $i--) {
        $tsM = strtotime("-{$i} months");
        $m = date('Y-m', $tsM);
        $mLabel = ($thaiMonthsShort[(int)date('n', $tsM)] ?? '') . ' ' . (((int)date('Y', $tsM) + 543) % 100);
        $monthlyData[] = [
            'label' => $mLabel,
            'value' => (float)($mRows[$m] ?? 0),
            'cups' => (int)($mCups[$m] ?? 0),
        ];
    }

    $topDrinks = $pdo->query("
        SELECT oi.name, SUM(oi.qty) AS total_cups, SUM(oi.qty * oi.price) AS total_rev
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE o.status='paid'
          AND YEARWEEK(COALESCE(o.paid_at, o.created_at), 1) = YEARWEEK(CURDATE(), 1)
        GROUP BY oi.name
        ORDER BY total_cups DESC, total_rev DESC
        LIMIT 5
    ")->fetchAll();
}

$stockView = $_GET['stock_view'] ?? 'all';
$stockProducts = $stockView === 'low'
    ? $pdo->query("SELECT * FROM products WHERE stock <= low_stock_threshold ORDER BY stock ASC, id ASC")->fetchAll()
    : $pdo->query("SELECT * FROM products ORDER BY stock ASC, sort ASC, id ASC")->fetchAll();

$recentOrders = $pdo->query("SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(name,' (',sweetness,') ×',qty) SEPARATOR ', ') FROM order_items WHERE order_id=o.id) it FROM orders o ORDER BY id DESC LIMIT 8")->fetchAll();

admin_header(is_admin() ? 'แดชบอร์ดผู้ดูแลระบบ (Admin)' : 'แดชบอร์ดพนักงาน (Staff)', 'dashboard');
?>

<?php if (isset($_GET['stock_saved'])): ?>
  <div class="alert alert-success rounded-3 py-2 small"><i class="bi bi-check-circle-fill"></i> อัปเดตสต๊อกสินค้าเรียบร้อยแล้ว</div>
<?php endif; ?>

<section class="bo-hero-card" aria-label="สรุปภาพรวมและทางลัดประจำวัน">
  <div class="bo-hero-top">
    <div class="d-flex flex-wrap align-items-center gap-2 min-width-0">
      <span class="badge rounded-pill px-3 py-2" style="background:var(--o-soft);color:var(--o-dark);border:1px solid #f3c6b1">
        <i class="bi bi-cup-hot-fill me-1" style="color:var(--o1)" aria-hidden="true"></i>
        <?= $queueCount > 0 ? "รอชง {$queueCount} ออเดอร์" : 'ไม่มีคิวรอชงในขณะนี้' ?>
        <?= $readyCount > 0 ? " · พร้อมรับ {$readyCount} คิว" : '' ?>
      </span>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <?php if (has_perm('orders')): ?>
        <a href="orders.php?f=queue" class="btn btn-sm <?= is_admin() ? 'btn-outline-o' : 'btn-o' ?> rounded-pill bo-action-btn">
          <i class="bi bi-cup-hot" aria-hidden="true"></i>
          <span>เปิดคิวชง</span>
        </a>
      <?php endif; ?>
      <?php if (has_perm('products')): ?>
        <a href="products.php?act=add" class="btn btn-sm <?= is_admin() ? 'btn-o' : 'btn-outline-o' ?> rounded-pill bo-action-btn">
          <i class="bi bi-plus-lg" aria-hidden="true"></i>
          <span>เพิ่มสินค้าใหม่</span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="bo-stats-strip">
    <div class="bo-stat-tile">
      <span class="bo-stat-label"><?= $canSeeReports ? 'ยอดขายวันนี้ (เดือนนี้ ฿' . baht($monthSales) . ')' : 'ยอดรับชำระวันนี้' ?></span>
      <span class="bo-stat-val is-brand">฿<?= baht($todaySales) ?></span>
    </div>
    <div class="bo-stat-tile">
      <span class="bo-stat-label">ออเดอร์สำเร็จวันนี้ / คิวรอชง</span>
      <span class="bo-stat-val">
        <?= $todayPaidOrders ?>
        <small class="fw-normal text-muted">
          (คิว <?= $queueCount ?> · พร้อมรับ <?= $readyCount ?><?= $todayCancelledOrders > 0 ? " · ยกเลิก {$todayCancelledOrders}" : '' ?>)
        </small>
      </span>
    </div>
    <div class="bo-stat-tile">
      <span class="bo-stat-label">จำนวนแก้วที่ขายได้วันนี้</span>
      <span class="bo-stat-val"><?= $todayCups ?> <small class="fw-normal text-muted">แก้ว</small></span>
    </div>
    <div class="bo-stat-tile">
      <span class="bo-stat-label">สินค้าใกล้หมดสต๊อก</span>
      <span class="bo-stat-val <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowStockCount ?> <small class="fw-normal text-muted">เมนู</small></span>
    </div>
  </div>
</section>

<?php if ($canSeeReports): ?>
  <div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
      <div class="panel-card h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-fill me-1" style="color:var(--o1)" aria-hidden="true"></i> ยอดขายรายสัปดาห์ (7 วันล่าสุด)</h2>
          <span class="badge rounded-pill" style="background:var(--o-soft);color:var(--o-dark)">รวม ฿<?= baht($weekSales) ?></span>
        </div>
        <canvas id="weeklyChart" height="175" role="img" aria-label="กราฟยอดขายรายสัปดาห์ 7 วันล่าสุด"></canvas>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="panel-card h-100">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0 text-nowrap"><i class="bi bi-graph-up me-1" style="color:var(--o1)" aria-hidden="true"></i> ยอดขาย 6 เดือนล่าสุด</h2>
          <span class="badge bg-success bg-opacity-10 text-success rounded-pill text-nowrap">เดือนนี้ ฿<?= baht($monthSales) ?></span>
        </div>
        <canvas id="monthlyChart" height="195" role="img" aria-label="กราฟยอดขาย 6 เดือนล่าสุด"></canvas>
      </div>
    </div>
    <div class="col-12 col-lg-3">
      <div class="panel-card h-100">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0"><i class="bi bi-trophy-fill" style="color:var(--o1)" aria-hidden="true"></i> เมนูขายดี</h2>
          <span class="badge rounded-pill" style="background:var(--o-soft);color:var(--o-dark)">สัปดาห์นี้</span>
        </div>
        <?php if (!$topDrinks): ?>
          <div class="text-muted small py-4 text-center">
            <i class="bi bi-cup-straw fs-3 d-block mb-2 opacity-50" style="color:var(--o1)" aria-hidden="true"></i>
            ยังไม่มีข้อมูลการขายในสัปดาห์นี้
          </div>
        <?php else:
          $maxTopCups = max(1, (int)$topDrinks[0]['total_cups']);
          foreach ($topDrinks as $idx => $td):
            $pct = (int)round(((int)$td['total_cups'] / $maxTopCups) * 100);
        ?>
            <div class="py-2 <?= $idx < count($topDrinks) - 1 ? 'border-bottom' : '' ?> small">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <div class="text-truncate">
                  <b class="me-1" style="color:var(--o1)">#<?= $idx + 1 ?></b>
                  <span class="fw-semibold"><?= h($td['name']) ?></span>
                </div>
                <span class="badge rounded-pill bg-light text-dark border flex-shrink-0"><?= (int)$td['total_cups'] ?> แก้ว</span>
              </div>
              <div class="top-drink-bar" aria-hidden="true">
                <div class="top-drink-bar-fill" style="width:<?= $pct ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3 dash-bottom-row">
  <div class="col-12 col-xl-7">
    <div class="panel-card h-100 dash-equal-card">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-box-seam-fill" style="color:var(--o1)" aria-hidden="true"></i> เช็คและจัดการสต๊อกสินค้า</h2>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="index.php?stock_view=all" class="btn btn-sm rounded-pill stock-filter-btn <?= $stockView === 'all' ? 'btn-o' : 'stock-filter-idle' ?>">ทั้งหมด</a>
          <a href="index.php?stock_view=low" class="btn btn-sm rounded-pill stock-filter-btn <?= $stockView === 'low' ? 'btn-o' : 'stock-filter-idle' ?>">ใกล้หมด (<?= $lowStockCount ?>)</a>
        </div>
      </div>

      <div class="table-responsive dash-stock-scroll">
        <table class="table table-sm align-middle mb-0 w-100">
          <thead class="table-light table-sticky-head">
            <tr>
              <th>เมนูเครื่องดื่ม</th>
              <th>ราคา</th>
              <th>คงเหลือ</th>
              <th>เติม / ปรับสต๊อก</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$stockProducts): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">ไม่มีรายการสินค้าใกล้หมดสต๊อก</td></tr>
            <?php endif; ?>
            <?php foreach ($stockProducts as $p):
              $isLow = (int)$p['stock'] <= (int)$p['low_stock_threshold'];
              $hasImg = !empty($p['image']) && file_exists(PROJECT_ROOT . '/' . $p['image']);
            ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($hasImg): ?>
                      <?= render_picture($p['image'], $p['name'], 36, 36, ['class' => 'rounded-3', 'loading' => 'lazy', 'style' => 'width:36px;height:36px;object-fit:cover'], '../') ?>
                    <?php else: ?>
                      <span class="prod-fallback-thumb" style="width:36px;height:36px" aria-hidden="true"><i class="bi bi-cup-hot-fill"></i></span>
                    <?php endif; ?>
                    <div>
                      <div class="fw-semibold lh-sm"><?= h($p['name']) ?></div>
                      <div class="text-muted" style="font-size:.75rem"><?= h($p['category']) ?></div>
                    </div>
                  </div>
                </td>
                <td class="fw-semibold" style="color:var(--o1)">฿<?= baht_int($p['price']) ?></td>
                <td>
                  <span class="badge rounded-pill bg-<?= (int)$p['stock'] <= 0 ? 'danger' : ($isLow ? 'warning text-dark' : 'success bg-opacity-10 text-success') ?>">
                    <?= (int)$p['stock'] ?> แก้ว
                  </span>
                </td>
                <td>
                  <?php if (has_perm('stock')): ?>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                      <form method="post" class="d-inline-flex align-items-center gap-1">
                        <input type="hidden" name="restock_id" value="<?= (int)$p['id'] ?>">
                        <button name="add_qty" value="10" class="btn btn-sm btn-outline-success rounded-pill stock-ctrl-btn" aria-label="เติมสต๊อก <?= h($p['name']) ?> เพิ่ม 10 แก้ว">+10</button>
                        <button name="add_qty" value="30" class="btn btn-sm btn-outline-primary rounded-pill stock-ctrl-btn" aria-label="เติมสต๊อก <?= h($p['name']) ?> เพิ่ม 30 แก้ว">+30</button>
                      </form>
                      <form method="post" class="d-inline-flex align-items-center">
                        <input type="hidden" name="set_stock_id" value="<?= (int)$p['id'] ?>">
                        <input type="hidden" name="exact_stock" value="0">
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill stock-ctrl-btn" <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?> aria-label="ตั้งสต๊อก <?= h($p['name']) ?> เป็นหมด (0)">หมด (0)</button>
                      </form>
                      <form method="post" class="d-inline-flex align-items-center gap-1">
                        <input type="hidden" name="set_stock_id" value="<?= (int)$p['id'] ?>">
                        <input type="number" name="exact_stock" value="<?= (int)$p['stock'] ?>" min="0" class="form-control form-control-sm rounded-pill text-center stock-ctrl-input" aria-label="กำหนดจำนวนสต๊อกคงเหลือของ <?= h($p['name']) ?>">
                        <button class="btn btn-sm btn-light border rounded-pill stock-ctrl-btn">ตั้ง</button>
                      </form>
                    </div>
                  <?php else: ?>
                    <span class="text-muted small">ดูอย่างเดียว</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="panel-card h-100 dash-equal-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history" style="color:var(--o1)" aria-hidden="true"></i> คำสั่งซื้อล่าสุด</h2>
        <?php if (has_perm('orders')): ?>
          <a href="orders.php" class="btn btn-sm rounded-pill stock-filter-btn stock-filter-idle">
            <span>จัดการออเดอร์ทั้งหมด</span>
            <i class="bi bi-chevron-right ms-1" style="font-size:.72rem" aria-hidden="true"></i>
          </a>
        <?php endif; ?>
      </div>
      <?php
      $ordStatusTh = [
          'paid' => ['label' => 'ชำระแล้ว', 'cls' => 'bg-success'],
          'pending' => ['label' => 'รอโอน', 'cls' => 'bg-warning text-dark'],
          'late' => ['label' => 'โอนช้า', 'cls' => 'bg-info text-dark'],
          'expired' => ['label' => 'หมดเวลา', 'cls' => 'bg-secondary'],
          'cancelled' => ['label' => 'ยกเลิกแล้ว', 'cls' => 'bg-danger bg-opacity-10 text-danger'],
      ];
      ?>
      <!-- Mobile Card View for Recent Orders (< 768px) -->
      <div class="d-md-none d-flex flex-column gap-2">
        <?php foreach ($recentOrders as $o):
          $stBadge = $ordStatusTh[$o['status']] ?? ['label' => $o['status'], 'cls' => 'bg-secondary'];
        ?>
          <div class="bo-mobile-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
              <div>
                <a href="orders.php?code=<?= h($o['code']) ?>" class="fw-bold text-decoration-none" style="color:var(--o1)">#<?= h($o['code']) ?></a>
                <div class="text-muted" style="font-size:.74rem"><?= h($o['customer_name'] ?: 'ลูกค้าหน้าร้าน') ?> · <?= h(bo_thai_dt($o['created_at'])) ?></div>
              </div>
              <span class="fw-bold" style="color:var(--o1)">฿<?= baht($o['pay_amount']) ?></span>
            </div>
            <div class="small text-dark mb-2"><?= h($o['it']) ?></div>
            <div class="d-flex justify-content-between align-items-center pt-1 border-top">
              <?php if ($o['status'] === 'pending' && ($o['slip_status'] ?? 'none') === 'uploaded'): ?>
                <span class="badge bg-info text-dark rounded-pill">รอตรวจสลิป</span>
              <?php else: ?>
                <span class="badge <?= $stBadge['cls'] ?> rounded-pill"><?= h($stBadge['label']) ?></span>
              <?php endif; ?>
              <a href="orders.php?code=<?= h($o['code']) ?>" class="btn btn-sm btn-light border rounded-pill px-3">เปิดดู</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="table-responsive d-none d-md-block">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>รหัส</th><th>รายการ</th><th>ยอด</th><th>สถานะ</th></tr></thead>
          <tbody>
            <?php foreach ($recentOrders as $o):
              $stBadge = $ordStatusTh[$o['status']] ?? ['label' => $o['status'], 'cls' => 'bg-secondary'];
            ?>
              <tr>
                <td>
                  <a href="orders.php?code=<?= h($o['code']) ?>" class="fw-bold text-decoration-none" style="color:var(--o1)">#<?= h($o['code']) ?></a>
                  <div class="text-muted" style="font-size:.72rem"><?= h($o['customer_name'] ?: 'ลูกค้าหน้าร้าน') ?> · <?= h(bo_thai_dt($o['created_at'])) ?></div>
                </td>
                <td class="small"><?= h($o['it']) ?></td>
                <td class="fw-semibold">฿<?= baht($o['pay_amount']) ?></td>
                <td>
                  <?php if ($o['status'] === 'pending' && ($o['slip_status'] ?? 'none') === 'uploaded'): ?>
                    <span class="badge bg-info text-dark rounded-pill">รอตรวจสลิป</span>
                  <?php else: ?>
                    <span class="badge <?= $stBadge['cls'] ?> rounded-pill"><?= h($stBadge['label']) ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if ($canSeeReports): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?= js_data('dashboardData', ['weekly' => $weeklyData, 'monthly' => $monthlyData]) ?>
<?php endif; ?>

<?php admin_footer(); ?>
