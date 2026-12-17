<?php
require __DIR__ . '/includes/layout.php';
if (current_member()) {
    header('Location: profile.php');
    exit;
}

$err = '';
$errField = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $err = 'ชื่อผู้ใช้ต้องเป็นภาษาอังกฤษหรือตัวเลข 3-30 ตัวอักษร';
        $errField = 'username';
    } elseif (!preg_match('/^[0-9]{9,10}$/', $phone)) {
        $err = 'กรุณากรอกหมายเลขโทรศัพท์เป็นตัวเลข 9-10 หลักเท่านั้น';
        $errField = 'phone';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email)) {
        $err = 'กรุณากรอกอีเมลให้อยู่ในรูปแบบที่ถูกต้อง เช่น name@example.com';
        $errField = 'email';
    } elseif (mb_strlen($pass) < 8) {
        $err = 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษรขึ้นไป';
        $errField = 'password';
    } elseif ($pass !== $pass2) {
        $err = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
        $errField = 'password2';
    } else {
        $chk = db()->prepare("SELECT id FROM users WHERE username=?");
        $chk->execute([$username]);
        if ($chk->fetch()) {
            $err = 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว';
            $errField = 'username';
        } else {
            $st = db()->prepare("INSERT INTO users (username, full_name, phone, email, password_hash, role, active) VALUES (?,?,?,?,?,'member',1)");
            $st->execute([$username, $username, $phone, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $newMemberId = (int)db()->lastInsertId();
            session_regenerate_id(true);
            claim_guest_orders_for_member($newMemberId);
            $_SESSION['member_id'] = $newMemberId;
            header('Location: index.php');
            exit;
        }
    }
}

site_header('ลงทะเบียนสมาชิกใหม่', 'register');
?>

<div class="row justify-content-center py-3 py-lg-4">
  <div class="col-12 col-md-9 col-lg-6">
    <div class="surface-card p-4 p-md-5">
      <div class="mb-4 pb-3 border-bottom">
        <h1 class="h4 fw-bold mb-1">ลงทะเบียนสมาชิกใหม่</h1>
        <div class="small text-muted">สร้างบัญชีสมาชิกเพื่อความสะดวกในการสั่งซื้อและติดตามสถานะออเดอร์</div>
      </div>

      <?php if ($err): ?>
        <div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> <?= h($err) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="row g-3">
          <div class="col-12">
            <label for="regUsername" class="form-label small fw-semibold">ชื่อผู้ใช้งาน (Username) *</label>
            <input id="regUsername" name="username" autocomplete="username" class="form-control <?= $errField === 'username' ? 'is-invalid' : '' ?>" placeholder="เช่น somchai_01" pattern="[a-zA-Z0-9_]{3,30}" minlength="3" maxlength="30" value="<?= h($_POST['username'] ?? '') ?>" aria-describedby="regUsernameHelp<?= $errField === 'username' ? ' regUsernameErr' : '' ?>" <?= $errField === 'username' ? 'aria-invalid="true"' : '' ?> required>
            <div id="regUsernameHelp" class="field-help">ใช้ตัวอักษรภาษาอังกฤษ ตัวเลข หรือ _ ความยาว 3–30 ตัวอักษร</div>
            <?php if ($errField === 'username'): ?><div id="regUsernameErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="regPhone" class="form-label small fw-semibold">หมายเลขโทรศัพท์ *</label>
            <input id="regPhone" name="phone" type="tel" autocomplete="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{9,10}" minlength="9" maxlength="10" class="form-control <?= $errField === 'phone' ? 'is-invalid' : '' ?>" placeholder="เช่น 0812345678" title="กรอกเฉพาะตัวเลข 9-10 หลัก" value="<?= h($_POST['phone'] ?? '') ?>" <?= $errField === 'phone' ? 'aria-invalid="true" aria-describedby="regPhoneErr"' : '' ?> required>
            <?php if ($errField === 'phone'): ?><div id="regPhoneErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="regEmail" class="form-label small fw-semibold">อีเมล *</label>
            <input id="regEmail" name="email" type="email" autocomplete="email" pattern="^[^\s@]+@[^\s@]+\.[^\s@]{2,}$" class="form-control <?= $errField === 'email' ? 'is-invalid' : '' ?>" placeholder="name@example.com" title="กรุณากรอกอีเมลให้ถูกต้อง เช่น name@example.com" value="<?= h($_POST['email'] ?? '') ?>" <?= $errField === 'email' ? 'aria-invalid="true" aria-describedby="regEmailErr"' : '' ?> required>
            <?php if ($errField === 'email'): ?><div id="regEmailErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="regPassword" class="form-label small fw-semibold">รหัสผ่าน *</label>
            <div class="password-field-wrap">
              <input id="regPassword" name="password" type="password" autocomplete="new-password" minlength="8" class="form-control <?= $errField === 'password' ? 'is-invalid' : '' ?>" placeholder="อย่างน้อย 8 ตัวอักษร" aria-describedby="regPassHelp<?= $errField === 'password' ? ' regPassErr' : '' ?>" <?= $errField === 'password' ? 'aria-invalid="true"' : '' ?> required>
              <button type="button" class="password-toggle-btn" data-toggle-password="regPassword" aria-label="แสดงรหัสผ่าน" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
              </button>
            </div>
            <div id="regPassHelp" class="field-help">ตั้งรหัสผ่านอย่างน้อย 8 ตัวอักษรขึ้นไป</div>
            <?php if ($errField === 'password'): ?><div id="regPassErr" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="regPassword2" class="form-label small fw-semibold">ยืนยันรหัสผ่านอีกครั้ง *</label>
            <div class="password-field-wrap">
              <input id="regPassword2" name="password2" type="password" autocomplete="new-password" minlength="8" class="form-control <?= $errField === 'password2' ? 'is-invalid' : '' ?>" placeholder="กรอกรหัสผ่านซ้ำอีกครั้ง" <?= $errField === 'password2' ? 'aria-invalid="true" aria-describedby="regPass2Err"' : '' ?> required>
              <button type="button" class="password-toggle-btn" data-toggle-password="regPassword2" aria-label="แสดงรหัสผ่านยืนยัน" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
              </button>
            </div>
            <?php if ($errField === 'password2'): ?><div id="regPass2Err" class="invalid-feedback d-block"><?= h($err) ?></div><?php endif; ?>
          </div>
          <div class="col-12 mt-4">
            <button class="btn btn-o w-100 py-2">ยืนยันการสมัครสมาชิก</button>
          </div>
        </div>
      </form>

      <div class="text-center small mt-4 pt-3 border-top">
        มีบัญชีสมาชิกอยู่แล้ว? <a href="login.php" class="fw-semibold text-decoration-none" style="color:var(--o1)">เข้าสู่ระบบที่นี่</a>
      </div>
    </div>
  </div>
</div>

<?php site_footer(); ?>
