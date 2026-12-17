<?php
require_once __DIR__ . '/../backoffice_layout.php';
$portal = defined('CURRENT_PORTAL') ? CURRENT_PORTAL : 'staff';
$staff = require_portal_user($portal, 'settings');
$pdo = db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'shop';

    if ($formType === 'profile') {
        $fullName = trim($_POST['my_full_name'] ?? '');
        $phone = trim($_POST['my_phone'] ?? '');
        $newPass = $_POST['my_new_password'] ?? '';

        if ($fullName === '') {
            $err = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif ($phone !== '' && !preg_match('/^[0-9]{9,10}$/', $phone)) {
            $err = 'เบอร์โทรติดต่อต้องเป็นตัวเลข 9-10 หลักเท่านั้น';
        } else {
            $pdo->prepare("UPDATE users SET full_name=?, phone=? WHERE id=?")->execute([$fullName, $phone, $staff['id']]);
            if ($newPass !== '') {
                if (mb_strlen($newPass) < 8) {
                    $err = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษรขึ้นไป';
                } else {
                    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")
                        ->execute([password_hash($newPass, PASSWORD_DEFAULT), $staff['id']]);
                }
            }
        if ($err === '') {
            $msg = 'บันทึกการตั้งค่าบัญชีผู้ใช้ของคุณเรียบร้อยแล้ว';
        }
        }
    } elseif ($formType === 'quick_toggle') {
        $isAjax = (($_POST['ajax'] ?? '') === '1');
        $newOpen = isset($_POST['shop_open']) && $_POST['shop_open'] === '1' ? '1' : '0';
        $newAuto = isset($_POST['auto_schedule']) && $_POST['auto_schedule'] === '1' ? '1' : '0';
        $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $upsert->execute(['shop_open', $newOpen]);
        $upsert->execute(['auto_schedule', $newAuto]);
        $freshStatus = get_shop_status(get_settings(true));
        if ($isAjax) {
            json_out([
                'ok' => true,
                'status' => $freshStatus,
                'message' => $freshStatus['is_open']
                    ? 'อัปเดตสถานะเป็นเปิดร้านเรียบร้อยแล้ว'
                    : ($freshStatus['reason'] === 'schedule'
                        ? 'เปิดโหมดอัตโนมัติแล้ว (ขณะนี้อยู่นอกเวลาทำการ)'
                        : 'อัปเดตสถานะเป็นปิดร้านเรียบร้อยแล้ว'),
            ]);
        }
        $msg = 'อัปเดตสถานะร้านเรียบร้อยแล้ว';
    } elseif ($formType === 'schedule') {
        $openTime = trim($_POST['open_time'] ?? '08:00');
        $closeTime = trim($_POST['close_time'] ?? '17:00');
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $openTime) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $closeTime)) {
            $err = 'กรุณาระบุเวลาเปิด-ปิดร้านให้ถูกต้อง (รูปแบบ HH:MM)';
        } else {
            $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
            $upsert->execute(['shop_open', isset($_POST['shop_open']) ? '1' : '0']);
            $upsert->execute(['open_time', $openTime]);
            $upsert->execute(['close_time', $closeTime]);
            $upsert->execute(['auto_schedule', (($_POST['auto_schedule'] ?? '0') === '1') ? '1' : '0']);
            $upsert->execute(['closed_message', mb_substr(trim($_POST['closed_message'] ?? ''), 0, 160)]);
            $msg = 'บันทึกสถานะร้านและเวลาทำการเรียบร้อยแล้ว';
        }
    } else {
        $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");

        $upsert->execute(['shop_subtitle', trim($_POST['shop_subtitle'] ?? 'สวัสดี สั่งเครื่องดื่มได้เลย')]);
        $upsert->execute(['shop_announcement', trim($_POST['shop_announcement'] ?? '')]);
        $upsert->execute(['prep_time_min', (string)max(1, (int)($_POST['prep_time_min'] ?? 5))]);

        if (is_admin()) {
            $ppId = trim($_POST['promptpay_id'] ?? PROMPTPAY_ID);
            if (!preg_match('/^[0-9]{10,15}$/', $ppId)) {
                $err = 'เลข PromptPay รับเงินต้องเป็นตัวเลข 10-15 หลักเท่านั้น';
            } else {
                $upsert->execute(['promptpay_id', $ppId]);
            }
            $upsert->execute(['shop_name', trim($_POST['shop_name'] ?? 'เด็กคอมคอฟฟี่')]);
            $upsert->execute(['shop_brand_en', trim($_POST['shop_brand_en'] ?? 'dekcomcoffee')]);
            $upsert->execute(['account_name', trim($_POST['account_name'] ?? ACCOUNT_NAME)]);
            $upsert->execute(['order_ttl_min', (string)max(5, (int)($_POST['order_ttl_min'] ?? 15))]);
            $upsert->execute(['allow_guest_order', isset($_POST['allow_guest_order']) ? '1' : '0']);
            $upsert->execute(['demo_payment_enabled', isset($_POST['demo_payment_enabled']) ? '1' : '0']);
        }
        if ($err === '') {
            $msg = 'บันทึกการตั้งค่าร้านเรียบร้อยแล้ว';
        }
    }
}

$s = get_settings(true);
$shopStatus = get_shop_status($s);
$stMe = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stMe->execute([$staff['id']]);
$me = $stMe->fetch() ?: $staff;

admin_header(is_admin() ? 'ตั้งค่าระบบร้านค้า' : 'ตั้งค่าหน้าร้าน & บัญชีส่วนตัว', 'settings');
?>

<?php if ($err): ?><div class="alert alert-danger rounded-3 py-2 small"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> <?= h($err) ?></div><?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-lg-6 d-flex flex-column gap-4">
    <form method="post" class="panel-card" id="shopScheduleForm">
      <input type="hidden" name="form_type" value="schedule">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-shop me-1" style="color:var(--o1)" aria-hidden="true"></i> สถานะร้านและเวลาทำการ</h2>
        <span id="shopStatusLiveBadge" class="shop-status-badge <?= $shopStatus['is_open'] ? 'is-open' : 'is-closed' ?>" role="status" aria-live="polite">
          <span class="shop-status-dot" aria-hidden="true"></span>
          <span id="shopStatusLiveText"><?= h($shopStatus['badge_text']) ?></span>
        </span>
      </div>

      <div class="mb-3">
        <div class="small fw-semibold text-dark mb-2">โหมดควบคุมการเปิด-ปิดร้าน</div>
        <div class="shop-mode-group" role="radiogroup" aria-label="โหมดควบคุมการเปิด-ปิดร้าน">
          <label class="shop-mode-opt <?= !$shopStatus['auto_schedule'] ? 'is-selected' : '' ?>" for="modeManualRadio">
            <input type="radio" name="auto_schedule" id="modeManualRadio" value="0" <?= !$shopStatus['auto_schedule'] ? 'checked' : '' ?>>
            <i class="bi bi-toggles" aria-hidden="true"></i>
            <span>กำหนดเปิด-ปิดด้วยตนเอง</span>
          </label>
          <label class="shop-mode-opt <?= $shopStatus['auto_schedule'] ? 'is-selected' : '' ?>" for="modeAutoRadio">
            <input type="radio" name="auto_schedule" id="modeAutoRadio" value="1" <?= $shopStatus['auto_schedule'] ? 'checked' : '' ?>>
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <span>เปิด-ปิดอัตโนมัติตามเวลา</span>
          </label>
        </div>
      </div>

      <div class="shop-switch-box mb-3" id="shopSwitchBox">
        <div class="form-check form-switch d-flex align-items-center gap-2 mb-0 ps-0">
          <input class="form-check-input shop-status-switch m-0" type="checkbox" role="switch" name="shop_open" id="shopOpenSw" <?= $shopStatus['manual_open'] ? 'checked' : '' ?>>
          <label class="form-check-label fw-bold text-dark" for="shopOpenSw" id="shopSwitchLabel">
            <?= $shopStatus['auto_schedule'] ? 'อนุญาตรับออเดอร์ตามตารางเวลา (ปิดเพื่อพักร้านฉุกเฉิน)' : 'สถานะเปิด-ปิดร้าน' ?>
          </label>
        </div>
        <div class="small mt-2 <?= ($shopStatus['auto_schedule'] && !$shopStatus['within_schedule'] && $shopStatus['manual_open']) ? 'text-danger fw-medium' : 'text-muted' ?>" id="shopSwitchDesc">
          <?php if (!$shopStatus['manual_open']): ?>
            ปิดร้านด้วยตนเองอยู่ · ลูกค้าจะยังดูเมนูได้แต่ไม่สามารถกดสั่งซื้อได้
          <?php elseif ($shopStatus['auto_schedule']): ?>
            <?php if ($shopStatus['within_schedule']): ?>
              เปิดใช้งานตามเวลาทำการ <?= h($shopStatus['hours_label']) ?> · ขณะนี้อยู่ในเวลาเปิดร้าน
            <?php else: ?>
              เปิดใช้งานตามเวลาทำการ <?= h($shopStatus['hours_label']) ?> · ขณะนี้อยู่นอกเวลา (ระบบปิดรับออเดอร์อัตโนมัติ)
            <?php endif; ?>
          <?php else: ?>
            เปิดร้านด้วยตนเองอยู่ · หากปิดร้าน ลูกค้าจะยังดูเมนูได้แต่ไม่สามารถกดสั่งซื้อได้
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label small fw-semibold" id="lblOpenTime">เวลาเปิดร้าน</label>
          <div class="time-dd" data-time-dd="open_time">
            <input type="hidden" id="setOpenTime" name="open_time" value="<?= h($shopStatus['open_time']) ?>">
            <button type="button" class="time-dd-trigger form-control" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lblOpenTime">
              <span class="time-dd-val"><?= h($shopStatus['open_time']) ?> น.</span>
              <i class="bi bi-clock time-dd-icon" aria-hidden="true"></i>
            </button>
            <div class="time-dd-menu d-none" role="listbox" aria-label="เลือกเวลาเปิดร้าน"></div>
          </div>
        </div>
        <div class="col-6">
          <label class="form-label small fw-semibold" id="lblCloseTime">เวลาปิดร้าน</label>
          <div class="time-dd" data-time-dd="close_time">
            <input type="hidden" id="setCloseTime" name="close_time" value="<?= h($shopStatus['close_time']) ?>">
            <button type="button" class="time-dd-trigger form-control" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lblCloseTime">
              <span class="time-dd-val"><?= h($shopStatus['close_time']) ?> น.</span>
              <i class="bi bi-clock time-dd-icon" aria-hidden="true"></i>
            </button>
            <div class="time-dd-menu d-none" role="listbox" aria-label="เลือกเวลาปิดร้าน"></div>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label for="setClosedMessage" class="form-label small fw-semibold">ข้อความแจ้งลูกค้าเมื่อปิดร้าน (ไม่บังคับ)</label>
        <input id="setClosedMessage" name="closed_message" type="text" maxlength="160" class="form-control" placeholder="เช่น ขออภัย ร้านปิดชั่วคราว" value="<?= h($shopStatus['custom_closed_message']) ?>">
      </div>

      <button type="submit" class="btn btn-o w-100 py-2">
        <i class="bi bi-clock-history me-1" aria-hidden="true"></i> บันทึกเวลาทำการ
      </button>
    </form>

    <form method="post" class="panel-card">
      <input type="hidden" name="form_type" value="shop">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-megaphone me-1" style="color:var(--o1)" aria-hidden="true"></i> ข้อความหน้าร้าน & เวลาชง</h2>

      <div class="row g-2 mb-3">
        <div class="col-md-8">
          <label for="setShopSubtitle" class="form-label small fw-semibold">ข้อความทักทายหน้าร้าน</label>
          <input id="setShopSubtitle" name="shop_subtitle" class="form-control" value="<?= h($s['shop_subtitle'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label for="setPrepTime" class="form-label small fw-semibold">เวลาชงต่อแก้ว (นาที)</label>
          <input id="setPrepTime" name="prep_time_min" type="number" min="1" max="60" class="form-control" value="<?= h($s['prep_time_min'] ?? '5') ?>">
        </div>
      </div>

      <div class="mb-3">
        <label for="setShopAnnouncement" class="form-label small fw-semibold">ประกาศแจ้งลูกค้าหน้าร้าน</label>
        <textarea id="setShopAnnouncement" name="shop_announcement" class="form-control" rows="2"><?= h($s['shop_announcement'] ?? '') ?></textarea>
      </div>

      <?php if (!is_admin()): ?>
        <button class="btn btn-o w-100 py-2">บันทึกการตั้งค่าหน้าร้าน</button>
      <?php endif; ?>

      <?php if (is_admin()): ?>
        <hr class="my-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-qr-code me-1" style="color:var(--o1)" aria-hidden="true"></i> ตั้งค่าแบรนด์ & QR PromptPay (เฉพาะ Admin)</h2>

        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label for="setShopName" class="form-label small fw-semibold">ชื่อร้าน (ภาษาไทย)</label>
            <input id="setShopName" name="shop_name" class="form-control" value="<?= h($s['shop_name'] ?? 'เด็กคอมคอฟฟี่') ?>">
          </div>
          <div class="col-md-6">
            <label for="setBrandEn" class="form-label small fw-semibold">ชื่อร้านภาษาอังกฤษ (Brand)</label>
            <input id="setBrandEn" name="shop_brand_en" class="form-control" value="<?= h($s['shop_brand_en'] ?? 'dekcomcoffee') ?>">
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label for="setPromptpayId" class="form-label small fw-semibold">เลข PromptPay รับเงิน</label>
            <input id="setPromptpayId" name="promptpay_id" type="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{10,15}" maxlength="15" class="form-control" placeholder="ตัวเลข 10, 13 หรือ 15 หลัก" value="<?= h($s['promptpay_id'] ?? PROMPTPAY_ID) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="setAccountName" class="form-label small fw-semibold">ชื่อบัญชีพร้อมเพย์</label>
            <input id="setAccountName" name="account_name" class="form-control" value="<?= h($s['account_name'] ?? ACCOUNT_NAME) ?>">
          </div>
        </div>

        <div class="mb-3">
          <label for="setOrderTtl" class="form-label small fw-semibold">เวลาหมดอายุ QR ชำระเงิน (นาที)</label>
          <input id="setOrderTtl" name="order_ttl_min" type="number" min="5" max="60" class="form-control" value="<?= h($s['order_ttl_min'] ?? '15') ?>">
        </div>

        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" name="allow_guest_order" id="guestSw" <?= ($s['allow_guest_order'] ?? '1') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label small fw-semibold" for="guestSw">อนุญาตให้ลูกค้าทั่วไปสั่งโดยไม่ต้องล็อกอินสมาชิก</label>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" name="demo_payment_enabled" id="demoSw" <?= ($s['demo_payment_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label small fw-semibold" for="demoSw">เปิดปุ่มจำลองชำระเงินสำเร็จ (ใช้เฉพาะทดสอบระบบเท่านั้น ควรปิดเมื่อเปิดหน้าร้านจริง)</label>
        </div>

        <button class="btn btn-o w-100 py-2">บันทึกการตั้งค่าร้านทั้งหมด</button>
      <?php endif; ?>
    </form>
  </div>

  <div class="col-12 col-lg-6 d-flex flex-column gap-4">
    <form method="post" class="panel-card">
      <input type="hidden" name="form_type" value="profile">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-gear me-1" style="color:var(--o1)" aria-hidden="true"></i> ตั้งค่าบัญชีส่วนตัว (<?= h($me['username']) ?>)</h2>

      <div class="mb-2">
        <label for="setMyUsername" class="form-label small fw-semibold">รหัสผู้ใช้</label>
        <input id="setMyUsername" class="form-control bg-light" value="<?= h($me['username']) ?> (<?= strtoupper($me['role']) ?>)" disabled>
      </div>
      <div class="mb-2">
        <label for="setMyFullName" class="form-label small fw-semibold">ชื่อ-นามสกุลที่แสดงบนระบบ *</label>
        <input id="setMyFullName" name="my_full_name" autocomplete="name" class="form-control" value="<?= h($me['full_name']) ?>" required>
      </div>
      <div class="mb-2">
        <label for="setMyPhone" class="form-label small fw-semibold">เบอร์โทรติดต่อ</label>
        <input id="setMyPhone" name="my_phone" type="tel" autocomplete="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{9,10}" maxlength="10" class="form-control" placeholder="กรอกตัวเลข เช่น 0812345678" value="<?= h($me['phone']) ?>">
      </div>
      <div class="mb-3">
        <label for="setMyNewPass" class="form-label small fw-semibold">เปลี่ยนรหัสผ่านใหม่ (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</label>
        <div class="password-field-wrap">
          <input id="setMyNewPass" name="my_new_password" type="password" autocomplete="new-password" minlength="8" class="form-control" placeholder="กรอกรหัสผ่านใหม่อย่างน้อย 8 ตัวอักษร">
          <button type="button" class="password-toggle-btn" data-toggle-password="setMyNewPass" aria-label="แสดงรหัสผ่านใหม่" aria-pressed="false">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <button class="btn btn-o w-100 py-2">บันทึกข้อมูลส่วนตัว</button>
    </form>

    <?php if (!is_admin()): ?>
      <div class="panel-card" style="background:var(--o-soft)">
        <h2 class="h6 fw-bold mb-2"><i class="bi bi-shield-lock" style="color:var(--o1)" aria-hidden="true"></i> ข้อมูลการรับเงินของร้าน (ดูอย่างเดียว)</h2>
        <div class="small text-muted mb-1">ชื่อร้าน: <b><?= h($s['shop_name']) ?> (<?= h($s['shop_brand_en']) ?>)</b></div>
        <div class="small text-muted mb-1">พร้อมเพย์รับเงิน: <b><?= h($s['promptpay_id']) ?></b></div>
        <div class="small text-muted">ชื่อบัญชี: <b><?= h($s['account_name']) ?></b></div>
        <div class="text-muted mt-2" style="font-size:.78rem">* การแก้ไขเลขบัญชี PromptPay และชื่อแบรนด์สงวนสิทธิ์เฉพาะผู้ดูแลร้าน (Admin)</div>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1080">
  <div id="boSettingsToast" class="toast align-items-center text-bg-success border-0 shadow-lg rounded-3" role="status" aria-live="polite" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body d-flex align-items-center gap-2 fw-medium">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span id="boSettingsToastMsg"><?= h($msg) ?></span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="ปิดการแจ้งเตือน"></button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const toastEl = document.getElementById('boSettingsToast');
  const toastMsgEl = document.getElementById('boSettingsToastMsg');
  const showToast = (text) => {
    if (!toastEl || !toastMsgEl || !text) return;
    toastMsgEl.textContent = text;
    if (window.bootstrap && bootstrap.Toast) {
      bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3200 }).show();
    }
  };
  if (toastMsgEl && toastMsgEl.textContent.trim() !== '') {
    showToast(toastMsgEl.textContent.trim());
  }

  const sw = document.getElementById('shopOpenSw');
  const modeManual = document.getElementById('modeManualRadio');
  const modeAuto = document.getElementById('modeAutoRadio');
  const openIn = document.getElementById('setOpenTime');
  const closeIn = document.getElementById('setCloseTime');
  const badge = document.getElementById('shopStatusLiveBadge');
  const badgeText = document.getElementById('shopStatusLiveText');
  const swLabel = document.getElementById('shopSwitchLabel');
  const swDesc = document.getElementById('shopSwitchDesc');
  const topbarPill = document.querySelector('.topbar-store-pill');

  const syncModeUI = () => {
    const autoOn = modeAuto ? modeAuto.checked : false;
    document.querySelectorAll('.shop-mode-opt').forEach((lbl) => {
      const inp = lbl.querySelector('input[type="radio"]');
      lbl.classList.toggle('is-selected', !!(inp && inp.checked));
    });
    if (swLabel) {
      swLabel.textContent = autoOn
        ? 'อนุญาตรับออเดอร์ตามตารางเวลา (ปิดเพื่อพักร้านฉุกเฉิน)'
        : 'สถานะเปิด-ปิดร้าน';
    }
  };

  const applyStatusUI = (st) => {
    if (!badge || !badgeText) return;
    badge.className = 'shop-status-badge ' + (st.is_open ? 'is-open' : 'is-closed');
    badgeText.textContent = st.badge_text;

    if (topbarPill) {
      topbarPill.classList.toggle('is-open', !!st.is_open);
      topbarPill.classList.toggle('is-closed', !st.is_open);
      const pillLabel = topbarPill.querySelector('span:last-child');
      if (pillLabel) pillLabel.textContent = st.is_open ? 'เปิดร้าน' : 'ปิดร้าน';
      topbarPill.title = st.badge_text + ' · เวลาทำการ ' + st.hours_label;
    }

    if (swDesc) {
      if (!st.manual_open) {
        swDesc.className = 'small mt-2 text-muted';
        swDesc.textContent = 'ปิดร้านด้วยตนเองอยู่ · ลูกค้าจะยังดูเมนูได้แต่ไม่สามารถกดสั่งซื้อได้';
      } else if (st.auto_schedule) {
        if (st.within_schedule) {
          swDesc.className = 'small mt-2 text-success fw-medium';
          swDesc.textContent = 'เปิดใช้งานตามเวลาทำการ ' + st.hours_label + ' · ขณะนี้อยู่ในเวลาเปิดร้าน';
        } else {
          swDesc.className = 'small mt-2 text-danger fw-medium';
          swDesc.textContent = 'เปิดใช้งานตามเวลาทำการ ' + st.hours_label + ' · ขณะนี้อยู่นอกเวลา (ระบบปิดรับออเดอร์อัตโนมัติ)';
        }
      } else {
        swDesc.className = 'small mt-2 text-muted';
        swDesc.textContent = 'เปิดร้านด้วยตนเองอยู่ · หากปิดร้าน ลูกค้าจะยังดูเมนูได้แต่ไม่สามารถกดสั่งซื้อได้';
      }
    }
  };

  const computeLocalStatus = () => {
    const manualOpen = sw ? sw.checked : true;
    const autoOn = modeAuto ? modeAuto.checked : false;
    const openT = (openIn && openIn.value) || '08:00';
    const closeT = (closeIn && closeIn.value) || '17:00';
    const hoursLabel = openT + ' – ' + closeT + ' น.';
    const now = new Date();
    const bkk = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hour12: false }).format(now);
    let within = true;
    if (openT !== closeT) {
      within = openT < closeT ? (bkk >= openT && bkk < closeT) : (bkk >= openT || bkk < closeT);
    }
    const isOpen = manualOpen && (!autoOn || within);
    const badgeTextVal = !manualOpen ? 'ปิดร้าน' : (autoOn && !within ? 'ปิดร้าน (นอกเวลาทำการ)' : 'เปิดร้านอยู่');
    return {
      is_open: isOpen,
      manual_open: manualOpen,
      auto_schedule: autoOn,
      within_schedule: within,
      hours_label: hoursLabel,
      badge_text: badgeTextVal,
    };
  };

  const quickSyncToServer = () => {
    const fd = new FormData();
    fd.append('form_type', 'quick_toggle');
    fd.append('ajax', '1');
    fd.append('shop_open', sw && sw.checked ? '1' : '0');
    fd.append('auto_schedule', modeAuto && modeAuto.checked ? '1' : '0');
    fetch('settings.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((data) => {
        if (data && data.ok && data.status) {
          applyStatusUI(data.status);
          if (data.message) showToast(data.message);
        }
      })
      .catch(() => {});
  };

  if (sw) {
    sw.addEventListener('change', () => {
      syncModeUI();
      applyStatusUI(computeLocalStatus());
      quickSyncToServer();
    });
  }

  [modeManual, modeAuto].forEach((r) => {
    if (!r) return;
    r.addEventListener('change', () => {
      syncModeUI();
      applyStatusUI(computeLocalStatus());
      quickSyncToServer();
    });
  });

  [openIn, closeIn].forEach((el) => {
    if (!el) return;
    el.addEventListener('change', () => {
      applyStatusUI(computeLocalStatus());
    });
  });

  // Custom Time Dropdowns (30-min slots 00:00–23:30 matching sweetness popover design)
  const baseTimeSlots = [];
  for (let h = 0; h < 24; h++) {
    const hh = String(h).padStart(2, '0');
    baseTimeSlots.push(hh + ':00', hh + ':30');
  }

  const closeAllTimeDropdowns = () => {
    document.querySelectorAll('.time-dd').forEach((dd) => {
      const m = dd.querySelector('.time-dd-menu');
      const t = dd.querySelector('.time-dd-trigger');
      if (m) m.classList.add('d-none');
      if (t) {
        t.classList.remove('is-open');
        t.setAttribute('aria-expanded', 'false');
      }
    });
  };

  document.querySelectorAll('.time-dd').forEach((dd) => {
    const hidden = dd.querySelector('input[type="hidden"]');
    const trigger = dd.querySelector('.time-dd-trigger');
    const valSpan = dd.querySelector('.time-dd-val');
    const menu = dd.querySelector('.time-dd-menu');
    if (!hidden || !trigger || !valSpan || !menu) return;

    const renderOptions = () => {
      const currentVal = hidden.value || '08:00';
      const slots = baseTimeSlots.includes(currentVal)
        ? baseTimeSlots
        : [...baseTimeSlots, currentVal].sort();

      menu.innerHTML = slots.map((slot) => {
        const isSel = slot === currentVal;
        return `<button type="button" class="time-dd-option ${isSel ? 'is-selected' : ''}" role="option" aria-selected="${isSel ? 'true' : 'false'}" data-time-val="${slot}">
          <span>${slot} น.</span>
          ${isSel ? '<i class="bi bi-check-lg time-dd-check" aria-hidden="true"></i>' : ''}
        </button>`;
      }).join('');
    };

    renderOptions();

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = menu.classList.contains('d-none');
      closeAllTimeDropdowns();
      if (!willOpen) return;

      renderOptions();
      menu.classList.remove('d-none');
      trigger.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');

      const activeOpt = menu.querySelector('.time-dd-option.is-selected');
      if (activeOpt) {
        menu.scrollTop = Math.max(0, activeOpt.offsetTop - (menu.clientHeight / 2) + (activeOpt.offsetHeight / 2));
      }
    });

    menu.addEventListener('click', (e) => {
      const opt = e.target.closest('.time-dd-option');
      if (!opt) return;
      const newVal = opt.getAttribute('data-time-val') || '08:00';
      hidden.value = newVal;
      valSpan.textContent = newVal + ' น.';
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      closeAllTimeDropdowns();
    });
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.time-dd')) {
      closeAllTimeDropdowns();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllTimeDropdowns();
    }
  });
});
</script>

<?php admin_footer(); ?>
