<?php
require_once __DIR__ . '/../backoffice_layout.php';
require_once __DIR__ . '/../paynoi.php';

$portal = defined('CURRENT_PORTAL') ? CURRENT_PORTAL : 'staff';
$staff = require_portal_user($portal, 'orders');
$pdo = db();
$t = $_GET['t'] ?? 'orders';
$filter = $_GET['f'] ?? 'all';
$codeSearch = trim($_GET['code'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['sync'])) {
        @paynoi_pull();
        paynoi_match();
    }
    if (isset($_POST['id'], $_POST['act'])) {
        $oid = (int)$_POST['id'];
        $act = $_POST['act'];
        if ($act === 'confirm' && has_perm('payments')) {
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id=?");
            $ord->execute([$oid]);
            if ($row = $ord->fetch()) {
                $pdo->prepare("UPDATE orders SET status='paid', slip_status=IF(slip_status='uploaded','verified',slip_status), paid_at=COALESCE(paid_at, NOW()) WHERE id=?")->execute([$oid]);
                deduct_order_stock($pdo, $oid, $row['code']);
                create_paid_notification($pdo, $oid, $row['code'], (float)$row['pay_amount'], (string)$row['customer_name'], 'paid');
            }
        } elseif ($act === 'reject_slip' && has_perm('payments')) {
            $pdo->prepare("UPDATE orders SET slip_status='rejected' WHERE id=?")->execute([$oid]);
        } elseif ($act === 'cancel') {
            $pdo->prepare("UPDATE orders SET status='cancelled', fulfillment_status='cancelled' WHERE id=?")->execute([$oid]);
        } elseif (in_array($act, ['waiting', 'preparing', 'ready', 'completed'], true)) {
            $pdo->prepare("UPDATE orders SET fulfillment_status=? WHERE id=?")->execute([$act, $oid]);
        }
    }
    header('Location: orders.php?t=' . urlencode($t) . '&f=' . urlencode($filter) . ($codeSearch ? '&code=' . urlencode($codeSearch) : ''));
    exit;
}

paynoi_match();

$verifyCnt = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','late')")->fetchColumn();
$queueCnt = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND fulfillment_status IN ('waiting','preparing','ready')")->fetchColumn();

$badge = ['pending' => 'warning text-dark', 'paid' => 'success', 'late' => 'info text-dark', 'expired' => 'secondary', 'cancelled' => 'dark'];
$th = ['pending' => 'รอชำระเงิน', 'paid' => 'ชำระเงินแล้ว', 'late' => 'โอนหลังหมดเวลา', 'expired' => 'หมดเวลา', 'cancelled' => 'ยกเลิก'];
$fulTh = ['waiting' => 'รอคิวชง', 'preparing' => 'กำลังชง', 'ready' => 'พร้อมรับสินค้า', 'completed' => 'รับสินค้าแล้ว', 'cancelled' => 'ยกเลิก'];
$fulBadge = ['waiting' => 'secondary', 'preparing' => 'warning text-dark', 'ready' => 'success', 'completed' => 'success', 'cancelled' => 'dark'];

admin_header('คำสั่งซื้อ & ตรวจสอบชำระเงิน', 'orders');
?>

<div class="pos-toolbar-strip">
  <ul class="nav pos-tab-list gap-2" role="tablist">
    <li class="nav-item">
      <a class="pos-tab-link <?= $t === 'orders' ? 'is-active' : 'is-idle' ?>" href="?t=orders">
        <i class="bi bi-cup-hot" aria-hidden="true"></i>
        <span>คิวออเดอร์หน้าร้าน</span>
      </a>
    </li>
    <?php if (has_perm('payments')): ?>
      <li class="nav-item">
        <a class="pos-tab-link <?= $t === 'payments' ? 'is-active' : 'is-idle' ?>" href="?t=payments">
          <i class="bi bi-cash-coin" aria-hidden="true"></i>
          <span>ประวัติยอดเงินเข้า</span>
        </a>
      </li>
    <?php endif; ?>
  </ul>

  <form method="get" class="pos-search-form" id="posSearchForm" role="search">
    <input type="hidden" name="t" value="<?= h($t) ?>">
    <div class="pos-search-field">
      <i class="bi bi-search pos-search-icon" aria-hidden="true"></i>
      <label for="ordersCodeSearch" class="visually-hidden">ค้นหารหัสออเดอร์หรือชื่อลูกค้า</label>
      <input id="ordersCodeSearch" name="code" type="text" class="form-control pos-search-input" placeholder="ค้นหารหัสออเดอร์ / ชื่อลูกค้า" value="<?= h($codeSearch) ?>" autocomplete="off">
      <button type="button" id="ordersCodeClearBtn" class="pos-search-clear <?= $codeSearch === '' ? 'd-none' : '' ?>" aria-label="ล้างคำค้นหา" title="ล้างคำค้นหา">
        <i class="bi bi-x-lg" aria-hidden="true"></i>
      </button>
    </div>
    <button type="submit" class="pos-search-btn">ค้นหา</button>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('ordersCodeSearch');
  const clr = document.getElementById('ordersCodeClearBtn');
  const frm = document.getElementById('posSearchForm');
  if (!inp || !clr) return;
  const hadQuery = inp.value.trim() !== '';
  inp.addEventListener('input', () => {
    clr.classList.toggle('d-none', inp.value.trim() === '');
  });
  clr.addEventListener('click', () => {
    inp.value = '';
    clr.classList.add('d-none');
    if (hadQuery && frm) {
      frm.submit();
    } else {
      inp.focus();
    }
  });
});
</script>

<?php if ($t === 'orders'): ?>
  <?php
  $where = [];
  $params = [];
  if ($codeSearch !== '') {
      $where[] = "(o.code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR u.username LIKE ?)";
      $params = ["%{$codeSearch}%", "%{$codeSearch}%", "%{$codeSearch}%", "%{$codeSearch}%"];
  }
  if ($filter === 'verify') {
      $where[] = "(o.status IN ('pending','late'))";
  } elseif ($filter === 'queue') {
      $where[] = "(o.status='paid' AND o.fulfillment_status IN ('waiting','preparing','ready'))";
  } elseif ($filter === 'done') {
      $where[] = "(o.fulfillment_status='completed')";
  }
  $sql = "SELECT o.*, u.username AS member_username,
          (SELECT GROUP_CONCAT(CONCAT(name,' (หวาน ',sweetness,') ×',qty) SEPARATOR '||') FROM order_items WHERE order_id=o.id) it,
          (SELECT sha256 FROM slips WHERE order_id=o.id ORDER BY id DESC LIMIT 1) slip_sha
          FROM orders o
          LEFT JOIN users u ON u.id = o.member_id "
          . ($where ? " WHERE " . implode(' AND ', $where) : '')
          . " ORDER BY o.id DESC LIMIT 150";
  $st = $pdo->prepare($sql);
  $st->execute($params);
  $orderRows = $st->fetchAll();

  $nowDate = date('Y-m-d');
  $nowWeek = date('o-W');
  $nowMonth = date('Y-m');
  $pCnt = ['today' => 0, 'week' => 0, 'month' => 0, 'all' => count($orderRows)];
  $pSum = ['today' => 0.0, 'week' => 0.0, 'month' => 0.0, 'all' => 0.0];
  foreach ($orderRows as &$or) {
      $ts = strtotime((string)$or['created_at']) ?: 0;
      $or['_today'] = $ts && date('Y-m-d', $ts) === $nowDate;
      $or['_week'] = $ts && date('o-W', $ts) === $nowWeek;
      $or['_month'] = $ts && date('Y-m', $ts) === $nowMonth;
      $or['_thai_dt'] = bo_thai_dt((string)$or['created_at']);
      $paidAmt = $or['status'] === 'paid' ? (float)$or['pay_amount'] : 0.0;
      $pSum['all'] += $paidAmt;
      if ($or['_today']) { $pCnt['today']++; $pSum['today'] += $paidAmt; }
      if ($or['_week'])  { $pCnt['week']++;  $pSum['week'] += $paidAmt; }
      if ($or['_month']) { $pCnt['month']++; $pSum['month'] += $paidAmt; }
  }
  unset($or);
  ?>

  <div class="panel-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div class="bo-period-tabs" id="boPeriodTabs" role="tablist" aria-label="กรองออเดอร์ตามช่วงเวลา">
        <button type="button" class="bo-pill-tab" role="tab" aria-selected="false" data-bo-period="today">
          วันนี้ <span class="tab-cnt">(<?= $pCnt['today'] ?>)</span>
        </button>
        <button type="button" class="bo-pill-tab" role="tab" aria-selected="false" data-bo-period="week">
          สัปดาห์นี้ <span class="tab-cnt">(<?= $pCnt['week'] ?>)</span>
        </button>
        <button type="button" class="bo-pill-tab" role="tab" aria-selected="false" data-bo-period="month">
          เดือนนี้ <span class="tab-cnt">(<?= $pCnt['month'] ?>)</span>
        </button>
        <button type="button" class="bo-pill-tab active" role="tab" aria-selected="true" data-bo-period="all">
          ทั้งหมด <span class="tab-cnt">(<?= $pCnt['all'] ?>)</span>
        </button>
      </div>
      <div id="boPeriodSummaryText" class="small text-muted fw-medium">
        ทั้งหมด: <?= $pCnt['all'] ?> ออเดอร์ · ยอดชำระแล้ว <b style="color:var(--o1)">฿<?= baht($pSum['all']) ?></b>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 pt-2 border-top" id="boStatusFilterBar" role="navigation" aria-label="กรองออเดอร์ตามสถานะ">
      <?php
      $filters = [
          'all' => 'ทุกสถานะ',
          'verify' => 'รอตรวจสลิป / ยอดโอน' . ($verifyCnt > 0 ? " ({$verifyCnt})" : ''),
          'queue' => 'คิวชงเครื่องดื่ม' . ($queueCnt > 0 ? " ({$queueCnt})" : ''),
          'done' => 'รับสินค้าเสร็จสิ้น',
      ];
      foreach ($filters as $fk => $fl):
        $isAct = ($filter === $fk);
        $href = '?t=orders&f=' . $fk . ($codeSearch !== '' ? '&code=' . urlencode($codeSearch) : '');
      ?>
        <a href="<?= $href ?>" class="bo-status-chip <?= $isAct ? 'active' : '' ?>" <?= $isAct ? 'aria-current="page"' : '' ?>><?= h($fl) ?></a>
      <?php endforeach; ?>
    </div>
    <script>
    document.getElementById('boStatusFilterBar')?.addEventListener('click', (ev) => {
      const chip = ev.target.closest('.bo-status-chip');
      if (!chip) return;
      document.querySelectorAll('#boStatusFilterBar .bo-status-chip').forEach((c) => {
        c.classList.remove('active');
        c.removeAttribute('aria-current');
      });
      chip.classList.add('active');
      chip.setAttribute('aria-current', 'page');
    });
    </script>
  </div>

  <div id="boPeriodEmptyState" class="panel-card text-center text-muted py-5 <?= $orderRows ? 'd-none' : '' ?>" role="status" aria-live="polite">
    <i class="bi bi-receipt fs-2 d-block mb-2" style="color:var(--o1)" aria-hidden="true"></i>
    <div class="fw-semibold text-dark mb-1" id="boPeriodEmptyTitle">ไม่พบรายการคำสั่งซื้อตามเงื่อนไขที่เลือก</div>
    <div class="small">ลองเปลี่ยนช่วงเวลาหรือเลือกดูทุกสถานะ</div>
  </div>

  <?php if ($orderRows): ?>
    <div class="pos-order-grid" id="boOrdersGrid">
      <?php foreach ($orderRows as $o):
        $slipFile = '';
        if (!empty($o['slip_image']) && file_exists(PROJECT_ROOT . '/' . $o['slip_image'])) {
            $slipFile = '../' . $o['slip_image'];
        } elseif (!empty($o['slip_sha'])) {
            foreach (['jpg', 'png', 'webp'] as $ext) {
                if (file_exists(PROJECT_ROOT . '/storage/slips/' . $o['slip_sha'] . '.' . $ext)) {
                    $slipFile = '../storage/slips/' . $o['slip_sha'] . '.' . $ext;
                    break;
                }
            }
        }
        $isReadyCard = $o['status'] === 'paid' && $o['fulfillment_status'] === 'ready';
        $isVerifyCard = $o['status'] === 'pending' && ($o['slip_status'] ?? 'none') === 'uploaded';
        $isEndedOrder = in_array($o['fulfillment_status'], ['completed', 'cancelled'], true) || in_array($o['status'], ['expired', 'cancelled'], true);
        $itemLines = array_filter(explode('||', (string)$o['it']));
        $receiptPayload = [
            'code' => $o['code'],
            'date' => $o['_thai_dt'],
            'customer' => $o['customer_name'] ?: 'ลูกค้าทั่วไป',
            'phone' => $o['customer_phone'] ?: '-',
            'payStatus' => $th[$o['status']] ?? $o['status'],
            'fulStatus' => $fulTh[$o['fulfillment_status']] ?? $o['fulfillment_status'],
            'baseAmt' => baht_int($o['base_amount']),
            'payAmt' => baht($o['pay_amount']),
            'note' => (string)($o['note'] ?? ''),
            'items' => array_values($itemLines),
        ];
      ?>
        <article class="pos-order-card <?= $isReadyCard ? 'is-ready' : ($isVerifyCard ? 'is-verify' : '') ?>"
          data-bo-order="1"
          data-today="<?= $o['_today'] ? '1' : '0' ?>"
          data-week="<?= $o['_week'] ? '1' : '0' ?>"
          data-month="<?= $o['_month'] ? '1' : '0' ?>"
          data-paid="<?= $o['status'] === 'paid' ? '1' : '0' ?>"
          data-amount="<?= number_format((float)$o['pay_amount'], 2, '.', '') ?>">
          <div>
            <div class="pos-order-head">
              <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <span class="pos-order-code">#<?= h($o['code']) ?></span>
                  <span class="fw-semibold text-dark"><?= h($o['customer_name'] ?: 'ลูกค้าทั่วไป') ?></span>
                  <?php if (!empty($o['member_username'])): ?>
                    <span class="badge rounded-pill" style="background:var(--o-soft);color:var(--o-dark);font-size:.72rem">@<?= h($o['member_username']) ?></span>
                  <?php endif; ?>
                </div>
                <div class="text-muted small mt-1">
                  <?= h($o['_thai_dt']) ?>
                  <?= $o['customer_phone'] ? ' · <i class="bi bi-telephone" aria-hidden="true"></i> ' . h($o['customer_phone']) : '' ?>
                </div>
              </div>
              <div class="text-end">
                <div class="fw-bold fs-5" style="color:var(--o1)">฿<?= baht($o['pay_amount']) ?></div>
                <div class="text-muted" style="font-size:.75rem">ราคาสินค้า ฿<?= baht_int($o['base_amount']) ?></div>
              </div>
            </div>

            <div class="pos-order-items my-2">
              <?php foreach ($itemLines as $line): ?>
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-cup-hot-fill" style="color:var(--o1);font-size:.82rem"></i>
                  <span class="fw-medium"><?= h($line) ?></span>
                </div>
              <?php endforeach; ?>
              <?php if ($o['note']): ?>
                <div class="small text-danger fw-medium mt-1 px-2 py-1 rounded-2 bg-danger bg-opacity-10">
                  <i class="bi bi-chat-dots me-1"></i><?= h($o['note']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="pos-order-foot">
            <div class="d-flex flex-wrap align-items-center gap-1">
              <?php if ($o['status'] === 'pending' && ($o['slip_status'] ?? 'none') === 'uploaded'): ?>
                <span class="badge bg-primary rounded-pill"><i class="bi bi-file-earmark-image me-1"></i>แนบสลิป · รอตรวจ</span>
              <?php elseif (($o['slip_status'] ?? 'none') === 'rejected' && $o['status'] !== 'paid'): ?>
                <span class="badge bg-danger rounded-pill">สลิปไม่ถูกต้อง</span>
              <?php else: ?>
                <span class="badge bg-<?= $badge[$o['status']] ?? 'secondary' ?> rounded-pill"><?= $th[$o['status']] ?? $o['status'] ?></span>
              <?php endif; ?>

              <span class="badge bg-<?= $fulBadge[$o['fulfillment_status']] ?? 'secondary' ?> rounded-pill">
                <?= $fulTh[$o['fulfillment_status']] ?? $o['fulfillment_status'] ?>
              </span>

              <?php if ($slipFile): ?>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 pos-action-btn"
                        onclick="openSlipModal('<?= h($slipFile) ?>', '<?= h($o['code']) ?>', '<?= baht($o['pay_amount']) ?>', <?= (int)$o['id'] ?>, '<?= h($o['status']) ?>')">
                  <i class="bi bi-zoom-in me-1" aria-hidden="true"></i>ดูสลิป
                </button>
              <?php endif; ?>
            </div>

            <form method="post" class="d-flex flex-wrap gap-2 justify-content-end align-items-center">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <?php if (in_array($o['status'], ['pending', 'late', 'expired'], true) && has_perm('payments')): ?>
                <button name="act" value="confirm" class="btn btn-success btn-sm rounded-pill px-3 pos-action-btn"
                        data-confirm="ยืนยันรับยอดชำระ ฿<?= baht($o['pay_amount']) ?> ของออเดอร์ #<?= h($o['code']) ?> ?"
                        data-confirm-title="ยืนยันการชำระเงิน"
                        data-confirm-tone="success"
                        data-confirm-ok="ยืนยันรับยอด">
                  <i class="bi bi-check-lg me-1" aria-hidden="true"></i>ยืนยันชำระเงิน
                </button>
              <?php endif; ?>

              <?php if ($o['status'] === 'paid'): ?>
                <?php if ($o['fulfillment_status'] === 'waiting'): ?>
                  <button name="act" value="preparing" class="btn btn-warning btn-sm rounded-pill px-3 pos-action-btn">เริ่มชงเครื่องดื่ม</button>
                <?php elseif ($o['fulfillment_status'] === 'preparing'): ?>
                  <button name="act" value="ready" class="btn btn-success btn-sm rounded-pill px-3 pos-action-btn"><i class="bi bi-bell-fill me-1" aria-hidden="true"></i>แจ้งพร้อมรับ!</button>
                <?php elseif ($o['fulfillment_status'] === 'ready'): ?>
                  <button name="act" value="completed" class="btn btn-outline-success btn-sm rounded-pill px-3 pos-action-btn"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>ลูกค้ารับแล้ว</button>
                <?php endif; ?>
              <?php endif; ?>

              <?php if (!in_array($o['status'], ['cancelled', 'paid'], true)): ?>
                <button name="act" value="cancel" class="btn btn-outline-danger btn-sm rounded-pill px-3 pos-action-btn ms-1"
                        data-confirm="ต้องการยกเลิกออเดอร์ #<?= h($o['code']) ?> ใช่หรือไม่?"
                        data-confirm-title="ยืนยันการยกเลิกออเดอร์"
                        data-confirm-tone="danger"
                        data-confirm-ok="ยกเลิกออเดอร์">ยกเลิก</button>
              <?php endif; ?>

              <?php if ($isEndedOrder): ?>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 pos-action-btn order-receipt-btn"
                        data-receipt="<?= h(json_encode($receiptPayload, JSON_UNESCAPED_UNICODE)) ?>">
                  <i class="bi bi-receipt me-1" aria-hidden="true"></i>ดูรายละเอียด / ใบเสร็จ
                </button>
              <?php endif; ?>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: ?>
  <div class="panel-card">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <?php if ($t === 'payments' && has_perm('payments')): ?>
          <?php
          $payWhere = ["o.code IS NOT NULL", "o.code <> ''"];
          $payParams = [];
          if ($codeSearch !== '') {
              $payWhere[] = "(o.code LIKE ? OR p.trans_id LIKE ?)";
              $payParams = ["%{$codeSearch}%", "%{$codeSearch}%"];
          }
          $paySql = "SELECT p.*, o.code FROM payments p INNER JOIN orders o ON o.id = p.matched_order_id WHERE "
              . implode(' AND ', $payWhere)
              . " ORDER BY p.paid_at DESC LIMIT 100";
          $paySt = $pdo->prepare($paySql);
          $paySt->execute($payParams);
          $paymentRows = $paySt->fetchAll();
          ?>
          <thead><tr><th>วันที่โอน</th><th>ยอดเงินเข้า</th><th>เลขอ้างอิง</th><th>ช่องทาง</th><th>จับคู่ออเดอร์</th></tr></thead>
          <tbody>
            <?php if ($paymentRows): ?>
              <?php foreach ($paymentRows as $p): ?>
                <tr>
                  <td><?= h(bo_thai_dt($p['paid_at'])) ?></td>
                  <td class="fw-bold" style="color:var(--o1)">฿<?= baht($p['amount']) ?></td>
                  <td class="small text-muted"><?= h($p['trans_id'] ?: '-') ?></td>
                  <td><span class="badge bg-light text-dark border rounded-pill"><?= h($p['source']) ?></span></td>
                  <td><a href="?t=orders&code=<?= h($p['code']) ?>" class="fw-bold" style="color:var(--o1)">#<?= h($p['code']) ?></a></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">ยังไม่มีประวัติยอดเงินเข้าที่จับคู่กับหมายเลขออเดอร์</td>
              </tr>
            <?php endif; ?>
          </tbody>

        <?php elseif ($t === 'logs' && is_admin()): ?>
          <thead><tr><th>เวลา</th><th>ผลลัพธ์</th><th>ข้อมูล Webhook</th></tr></thead>
          <tbody>
            <?php foreach ($pdo->query("SELECT * FROM webhook_logs ORDER BY id DESC LIMIT 100") as $l): ?>
              <tr>
                <td class="small"><?= h($l['created_at']) ?></td>
                <td><span class="badge bg-<?= $l['result'] === 'BAD_SIGNATURE' ? 'danger' : 'secondary' ?>"><?= h($l['result']) ?></span></td>
                <td class="small text-break"><?= h(mb_substr($l['body'], 0, 180)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        <?php endif; ?>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="modal fade" id="slipModal" tabindex="-1" aria-labelledby="slipModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:20px">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h6 fw-bold" id="slipModalTitle">ตรวจสอบสลิปออเดอร์ #<span id="slipCode"></span> (ยอด ฿<span id="slipAmt"></span>)</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่างตรวจสอบสลิป"></button>
      </div>
      <div class="modal-body text-center">
        <div id="slipPreviewContainer" class="mb-3"></div>
        <?php if (has_perm('payments')): ?>
          <form method="post" id="slipVerifyForm" class="d-flex gap-2 justify-content-center">
            <input type="hidden" name="id" id="slipOrderId">
            <button name="act" value="confirm" class="btn btn-success rounded-pill px-4" id="slipApproveBtn">
              <i class="bi bi-check-circle me-1"></i>อนุมัติยอดชำระเงิน
            </button>
            <button name="act" value="reject_slip" class="btn btn-outline-danger rounded-pill px-3" id="slipRejectBtn">
              สลิปไม่ถูกต้อง
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Order Receipt Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:440px">
    <div class="modal-content border-0 shadow-lg" style="border-radius:18px">
      <div class="modal-header border-bottom px-4 py-3">
        <h2 class="modal-title h6 fw-bold mb-0" id="orderDetailTitle">ใบเสร็จ / รายละเอียดออเดอร์ #<span id="odCode"></span></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่างรายละเอียด"></button>
      </div>
      <div class="modal-body p-4">
        <div class="d-flex justify-content-between small text-muted mb-2">
          <span id="odDate"></span>
          <span class="fw-semibold text-dark" id="odStatus"></span>
        </div>
        <div class="p-3 rounded-3 mb-3 small" style="background:var(--o-soft);border:1px solid #f3c6b1">
          <div>ผู้สั่ง: <b class="text-dark" id="odCustomer"></b></div>
          <div>เบอร์โทร: <span id="odPhone"></span></div>
        </div>
        <div class="small fw-bold mb-2">รายการเครื่องดื่ม</div>
        <ul class="list-unstyled small mb-3" id="odItemsList"></ul>
        <div id="odNoteBox" class="small text-danger p-2 rounded-2 bg-danger bg-opacity-10 mb-3 d-none"></div>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top fw-bold">
          <span>ยอดชำระสุทธิ</span>
          <span class="fs-5" style="color:var(--o1)" id="odPayAmt"></span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php admin_footer(); ?>
