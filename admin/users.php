<?php
define('CURRENT_PORTAL', 'admin');
require __DIR__ . '/../includes/backoffice_layout.php';
$staff = require_portal_user('admin', 'users');
$pdo = db();
$tab = $_GET['tab'] ?? 'staff';
$q = trim($_GET['q'] ?? '');
$msg = '';
$err = '';

$permLabels = [
    'dashboard' => 'เข้าหน้า Dashboard ภาพรวม',
    'reports' => 'ดูยอดขายรายสัปดาห์ & รายเดือน (กราฟการเงิน)',
    'products' => 'เพิ่ม / แก้ไขเมนูสินค้าและรูปภาพ',
    'stock' => 'เช็คและปรับสต๊อกสินค้า',
    'orders' => 'ดูรายการคำสั่งซื้อและเปลี่ยนสถานะชง',
    'payments' => 'ตรวจสอบการชำระเงิน / ยืนยันสลิป',
    'settings' => 'เข้าหน้าตั้งค่าร้าน (ส่วนพนักงาน)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'create_user') {
        $u = trim($_POST['username'] ?? '');
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? 'staff', ['staff', 'member', 'admin'], true) ? $_POST['role'] : 'staff';

        $perms = null;
        if ($role !== 'member') {
            $pArr = [];
            foreach (array_keys($permLabels) as $pk) {
                $pArr[$pk] = $role === 'admin' ? true : !empty($_POST['perms'][$pk]);
            }
            $perms = json_encode($pArr);
        }

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $u)) {
            $err = 'รหัสผู้ใช้ (iduser / Username) ต้องเป็นภาษาอังกฤษหรือตัวเลข 3-30 ตัวอักษร';
        } elseif ($phone !== '' && !preg_match('/^[0-9]{9,10}$/', $phone)) {
            $err = 'เบอร์โทรต้องเป็นตัวเลข 9-10 หลักเท่านั้น';
        } elseif ($name === '' || mb_strlen($pass) < 8) {
            $err = 'กรุณากรอกชื่อ-นามสกุล และรหัสผ่านอย่างน้อย 8 ตัวอักษรขึ้นไป';
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username=?");
            $chk->execute([$u]);
            if ($chk->fetch()) {
                $err = "รหัสผู้ใช้ \"{$u}\" ถูกใช้งานแล้วในระบบ";
            } else {
                $pdo->prepare("INSERT INTO users (username, full_name, phone, email, password_hash, role, permissions, active) VALUES (?,?,?,?,?,?,?,1)")
                    ->execute([$u, $name, $phone, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $perms]);
                $msg = "สร้างบัญชี {$u} ({$role}) เรียบร้อยแล้ว";
            }
        }
        $tab = $role === 'member' ? 'members' : 'staff';
    }

    if ($act === 'update_perms') {
        $uid = (int)$_POST['id'];
        $perms = [];
        foreach (array_keys($permLabels) as $pk) {
            $perms[$pk] = !empty($_POST['perms'][$pk]);
        }
        $pdo->prepare("UPDATE users SET permissions=? WHERE id=? AND role='staff'")->execute([json_encode($perms), $uid]);
        $msg = 'บันทึกการกำหนดสิทธิ์พนักงานเรียบร้อยแล้ว';
        $tab = 'staff';
    }

    if ($act === 'change_role') {
        $uid = (int)$_POST['id'];
        $newRole = $_POST['new_role'] ?? '';
        if ($uid === (int)$staff['id']) {
            $err = 'ไม่สามารถเปลี่ยนระดับสิทธิ์ของบัญชีตัวเองได้';
        } elseif (in_array($newRole, ['admin', 'staff', 'member'], true)) {
            $defPerms = $newRole === 'member' ? null : json_encode(default_permissions($newRole));
            $pdo->prepare("UPDATE users SET role=?, permissions=? WHERE id=?")->execute([$newRole, $defPerms, $uid]);
            $msg = 'เปลี่ยนประเภทสิทธิ์ผู้ใช้เรียบร้อยแล้ว';
        }
        $tab = $_POST['back_tab'] ?? 'staff';
    }

    if ($act === 'toggle_active') {
        $uid = (int)$_POST['id'];
        if ($uid === (int)$staff['id']) {
            $err = 'ไม่สามารถระงับบัญชีตัวเองได้';
        } else {
            $pdo->prepare("UPDATE users SET active = 1 - active WHERE id=?")->execute([$uid]);
            $msg = 'อัปเดตสถานะการใช้งานบัญชีเรียบร้อยแล้ว';
        }
        $tab = $_POST['back_tab'] ?? 'staff';
    }

    if ($act === 'reset_pass') {
        $uid = (int)$_POST['id'];
        $np = $_POST['new_password'] ?? '';
        if (mb_strlen($np) >= 8) {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($np, PASSWORD_DEFAULT), $uid]);
            $msg = 'รีเซ็ตรหัสผ่านเรียบร้อยแล้ว';
        } else {
            $err = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษรขึ้นไป';
        }
        $tab = $_POST['back_tab'] ?? 'staff';
    }

    if ($act === 'delete_user') {
        $uid = (int)$_POST['id'];
        if ($uid === (int)$staff['id']) {
            $err = 'ไม่สามารถลบบัญชีตัวเองได้';
        } else {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            $msg = 'ลบบัญชีผู้ใช้เรียบร้อยแล้ว';
        }
        $tab = $_POST['back_tab'] ?? 'staff';
    }
}

$staffList = $pdo->query("SELECT * FROM users WHERE role IN ('admin','staff') ORDER BY role ASC, id ASC")->fetchAll();
$memSql = "SELECT u.*, (SELECT COUNT(*) FROM orders WHERE member_id=u.id AND status='paid') ord_cnt, (SELECT COALESCE(SUM(pay_amount),0) FROM orders WHERE member_id=u.id AND status='paid') ord_sum FROM users u WHERE u.role='member'";
$memParams = [];
if ($q !== '' && $tab === 'members') {
    $memSql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)";
    $memParams = ["%{$q}%", "%{$q}%", "%{$q}%"];
}
$memSql .= " ORDER BY u.id DESC";
$stMem = $pdo->prepare($memSql);
$stMem->execute($memParams);
$memberList = $stMem->fetchAll();

admin_header('จัดการพนักงาน & สมาชิก', 'users');
?>

<?php if ($msg): ?><div class="alert alert-success rounded-3 py-2 small"><i class="bi bi-check-circle me-1" aria-hidden="true"></i> <?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger rounded-3 py-2 small"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> <?= h($err) ?></div><?php endif; ?>

<ul class="nav nav-pills gap-2 mb-3">
  <li class="nav-item">
    <a class="nav-link rounded-pill <?= $tab === 'staff' ? 'active' : 'bg-white text-dark border' ?>" style="<?= $tab === 'staff' ? 'background:var(--o1)' : '' ?>" href="?tab=staff">
      <i class="bi bi-person-badge"></i> พนักงาน & กำหนดสิทธิ์ (<?= count($staffList) ?>)
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link rounded-pill <?= $tab === 'members' ? 'active' : 'bg-white text-dark border' ?>" style="<?= $tab === 'members' ? 'background:var(--o1)' : '' ?>" href="?tab=members">
      <i class="bi bi-people"></i> สมาชิก Member (<?= count($memberList) ?>)
    </a>
  </li>
</ul>

<?php if ($tab === 'staff'): ?>
  <div class="row g-3">
    <!-- Create Staff iduser -->
    <div class="col-12 col-lg-4">
      <div class="panel-card">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-plus-fill me-1" style="color:var(--o1)" aria-hidden="true"></i> สร้าง iduser สำหรับพนักงาน</h2>
        <form method="post">
          <input type="hidden" name="act" value="create_user">
          <div class="mb-2">
            <label for="newStaffUser" class="form-label small fw-semibold">รหัสพนักงาน (iduser) *</label>
            <input id="newStaffUser" name="username" class="form-control" placeholder="เช่น staff02" required>
          </div>
          <div class="mb-2">
            <label for="newStaffName" class="form-label small fw-semibold">ชื่อ-นามสกุลพนักงาน *</label>
            <input id="newStaffName" name="full_name" class="form-control" placeholder="เช่น น้องบีม บาริสต้า" required>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-12">
              <label for="newStaffPhone" class="form-label small fw-semibold">เบอร์โทร</label>
              <input id="newStaffPhone" name="phone" type="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{9,10}" maxlength="10" class="form-control" placeholder="เช่น 0812345678">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold" id="lblNewRole">ระดับบัญชี</label>
              <div class="create-role-dd" id="createRoleDd">
                <input type="hidden" name="role" id="newRoleSel" value="staff">
                <button type="button" class="form-control create-role-trigger" id="createRoleTrigger" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lblNewRole">
                  <span id="createRoleVal">Staff (พนักงาน)</span>
                  <i class="bi bi-chevron-down role-dd-chev" aria-hidden="true"></i>
                </button>
                <div class="create-role-menu d-none" id="createRoleMenu" role="listbox" aria-label="เลือกระดับบัญชี">
                  <button type="button" class="role-dd-option is-selected" role="option" aria-selected="true" data-create-role="staff" data-label="Staff (พนักงาน)">
                    <span>Staff (พนักงาน)</span>
                    <i class="bi bi-check-lg role-dd-check" aria-hidden="true"></i>
                  </button>
                  <button type="button" class="role-dd-option" role="option" aria-selected="false" data-create-role="admin" data-label="Admin (ผู้ดูแล)">
                    <span>Admin (ผู้ดูแล)</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="newStaffPass" class="form-label small fw-semibold mb-0">รหัสผ่าน (อย่างน้อย 8 ตัว) *</label>
              <button type="button" id="genRandomPassBtn" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="color:var(--o1);font-size:.78rem">
                <i class="bi bi-shuffle me-1" aria-hidden="true"></i>สุ่มรหัสผ่าน
              </button>
            </div>
            <div class="password-field-wrap">
              <input id="newStaffPass" name="password" type="password" autocomplete="new-password" minlength="8" class="form-control" placeholder="อย่างน้อย 8 ตัวอักษร" required>
              <button type="button" class="password-toggle-btn" id="newStaffPassToggle" data-toggle-password="newStaffPass" aria-label="แสดงรหัสผ่าน" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <div class="mb-3 p-3 rounded-3 border" style="background:var(--o-soft);border-color:var(--o-border)!important" id="newPermBox">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
              <label class="form-label small fw-bold mb-0">กำหนดสิทธิ์การเข้าถึงเมนู</label>
              <button type="button" id="toggleAllPermsBtn" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="color:var(--o1);font-size:.78rem">เลือกทั้งหมด</button>
            </div>
            <div id="adminPermNotice" class="small fw-medium mb-2 px-2 py-1 rounded-2 d-none" style="background:#fff;border:1px solid var(--o-border);color:var(--o-dark)">
              <i class="bi bi-shield-check me-1" style="color:var(--o1)" aria-hidden="true"></i>Admin มีสิทธิ์เข้าถึงทุกเมนูโดยอัตโนมัติ
            </div>
            <?php foreach ($permLabels as $pk => $pl):
              $isStaffDef = in_array($pk, ['dashboard', 'products', 'stock', 'orders', 'payments', 'settings'], true);
            ?>
              <div class="form-check mb-1">
                <input class="form-check-input perm-chk-item" type="checkbox" name="perms[<?= $pk ?>]" id="new_<?= $pk ?>" data-staff-default="<?= $isStaffDef ? '1' : '0' ?>"
                  <?= $isStaffDef ? 'checked' : '' ?>>
                <label class="form-check-label small" for="new_<?= $pk ?>"><?= h($pl) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" id="createAccountSubmitBtn" class="btn btn-o w-100 py-2">สร้างบัญชีพนักงาน</button>
        </form>
      </div>
    </div>

    <!-- Staff & Admin Permission Control -->
    <div class="col-12 col-lg-8">
      <div class="panel-card">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-check me-1" style="color:var(--o1)" aria-hidden="true"></i> ควบคุมสิทธิ์ Users พนักงาน & Admin</h2>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($staffList as $u):
            $uPerms = json_decode((string)$u['permissions'], true) ?: default_permissions($u['role']);
            $isSelf = (int)$u['id'] === (int)$staff['id'];
          ?>
            <div class="p-3 rounded-3 border bg-white">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                  <span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : 'warning text-dark' ?> rounded-pill me-1"><?= strtoupper($u['role']) ?></span>
                  <b><?= h($u['full_name']) ?></b>
                  <span class="text-muted small">(iduser: <b><?= h($u['username']) ?></b><?= $u['phone'] ? ' · ' . h($u['phone']) : '' ?>)</span>
                </div>

                <?php if (!$isSelf):
                  $staffRoleLabel = $u['role'] === 'admin' ? 'Admin ผู้ดูแล' : 'Staff พนักงาน';
                ?>
                  <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button type="button"
                            class="role-dd-trigger"
                            data-role-dd-btn="1"
                            data-uid="<?= (int)$u['id'] ?>"
                            data-uname="<?= h($u['full_name']) ?> (@<?= h($u['username']) ?>)"
                            data-current-role="<?= h($u['role']) ?>"
                            data-back-tab="staff"
                            data-options='<?= h(json_encode([
                              ['val' => 'admin', 'label' => 'Admin ผู้ดูแล'],
                              ['val' => 'staff', 'label' => 'Staff พนักงาน'],
                              ['val' => 'member', 'label' => 'ย้ายเป็น Member'],
                            ], JSON_UNESCAPED_UNICODE)) ?>'
                            aria-haspopup="listbox"
                            aria-expanded="false">
                      <span><?= h($staffRoleLabel) ?></span>
                      <i class="bi bi-chevron-down role-dd-chev" aria-hidden="true"></i>
                    </button>

                    <form method="post" class="d-inline">
                      <input type="hidden" name="act" value="toggle_active">
                      <input type="hidden" name="back_tab" value="staff">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button type="submit"
                              class="user-status-pill <?= $u['active'] ? 'is-active' : 'is-suspended' ?>"
                              title="คลิกเพื่อ<?= $u['active'] ? 'ระงับบัญชี' : 'เปิดใช้งานบัญชี' ?>"
                              data-confirm="ต้องการ<?= $u['active'] ? 'ระงับบัญชี' : 'เปิดใช้งานบัญชี' ?> <?= h($u['full_name']) ?> (@<?= h($u['username']) ?>) ใช่หรือไม่?"
                              data-confirm-title="ยืนยันการเปลี่ยนสถานะบัญชี"
                              data-confirm-tone="<?= $u['active'] ? 'danger' : 'success' ?>"
                              data-confirm-ok="<?= $u['active'] ? 'ระงับบัญชี' : 'เปิดใช้งาน' ?>">
                        <span class="user-status-dot" aria-hidden="true"></span>
                        <span><?= $u['active'] ? 'ใช้งานปกติ' : 'ระงับบัญชี' ?></span>
                      </button>
                    </form>

                    <button type="button"
                            class="user-icon-btn"
                            title="รีเซ็ตรหัสผ่าน"
                            aria-label="รีเซ็ตรหัสผ่าน @<?= h($u['username']) ?>"
                            data-open-reset-pass="1"
                            data-uid="<?= (int)$u['id'] ?>"
                            data-uname="<?= h($u['full_name']) ?> (@<?= h($u['username']) ?>)"
                            data-back-tab="staff">
                      <i class="bi bi-key" aria-hidden="true"></i>
                    </button>

                    <form method="post" class="d-inline">
                      <input type="hidden" name="act" value="delete_user">
                      <input type="hidden" name="back_tab" value="staff">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button type="submit" class="user-icon-btn is-danger"
                              title="ลบบัญชีพนักงาน"
                              aria-label="ลบบัญชี <?= h($u['username']) ?>"
                              data-confirm="ต้องการลบบัญชีพนักงาน @<?= h($u['username']) ?> ใช่หรือไม่?"
                              data-confirm-title="ยืนยันการลบบัญชี"
                              data-confirm-tone="danger"
                              data-confirm-ok="ลบบัญชี">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                      </button>
                    </form>
                  </div>
                <?php else: ?>
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2">บัญชีของคุณ</span>
                    <button type="button"
                            class="user-icon-btn"
                            title="เปลี่ยนรหัสผ่าน"
                            aria-label="เปลี่ยนรหัสผ่าน @<?= h($u['username']) ?>"
                            data-open-reset-pass="1"
                            data-uid="<?= (int)$u['id'] ?>"
                            data-uname="<?= h($u['full_name']) ?> (@<?= h($u['username']) ?>)"
                            data-back-tab="staff">
                      <i class="bi bi-key" aria-hidden="true"></i>
                    </button>
                  </div>
                <?php endif; ?>
              </div>

              <?php if ($u['role'] === 'staff'): ?>
                <form method="post" class="mt-2 pt-2 border-top">
                  <input type="hidden" name="act" value="update_perms">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <div class="row g-1 mb-2">
                    <?php foreach ($permLabels as $pk => $pl): ?>
                      <div class="col-12 col-md-6">
                        <label class="small d-flex align-items-center gap-2">
                          <input type="checkbox" class="form-check-input mt-0" name="perms[<?= $pk ?>]" <?= !empty($uPerms[$pk]) ? 'checked' : '' ?>>
                          <span><?= h($pl) ?></span>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <button class="btn btn-sm btn-o px-3">บันทึกสิทธิ์พนักงาน</button>
                  </div>
                </form>
              <?php else: ?>
                <div class="small text-muted">บัญชี Admin มีสิทธิ์ควบคุมทุกส่วนของเว็บไซต์โดยอัตโนมัติ</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

<?php else: ?>
  <div class="panel-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-people me-1" style="color:var(--o1)" aria-hidden="true"></i> จัดการสมาชิกและสิทธิ์ Member</h2>
      <form method="get" class="pos-search-form" id="memberSearchForm" role="search">
        <input type="hidden" name="tab" value="members">
        <div class="pos-search-field member-search-field">
          <i class="bi bi-search pos-search-icon" aria-hidden="true"></i>
          <label for="memberSearchInput" class="visually-hidden">ค้นหาชื่อสมาชิก Username หรือเบอร์โทร</label>
          <input id="memberSearchInput" name="q" type="text" class="form-control pos-search-input" placeholder="ค้นหาชื่อ / Username / เบอร์โทร" value="<?= h($q) ?>" autocomplete="off">
          <button type="button" id="memberSearchClearBtn" class="pos-search-clear <?= $q === '' ? 'd-none' : '' ?>" aria-label="ล้างคำค้นหา" title="ล้างคำค้นหา">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <button type="submit" class="pos-search-btn">ค้นหา</button>
      </form>
    </div>

    <?php if (!$memberList): ?>
      <div class="text-muted text-center py-4">ไม่พบรายชื่อสมาชิก</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr class="small text-muted">
              <th>ชื่อสมาชิก / Username</th>
              <th>ข้อมูลติดต่อ</th>
              <th>ประวัติสั่งซื้อ</th>
              <th>ระดับสิทธิ์</th>
              <th>สถานะบัญชี</th>
              <th class="text-end">จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($memberList as $m): ?>
              <tr>
                <td>
                  <b><?= h($m['full_name']) ?></b>
                  <div class="small text-muted">@<?= h($m['username']) ?></div>
                </td>
                <td class="small">
                  <div><?= h($m['phone'] ?: '-') ?></div>
                  <div class="text-muted"><?= h($m['email'] ?: '') ?></div>
                </td>
                <td>
                  <div><b><?= (int)$m['ord_cnt'] ?></b> ออเดอร์</div>
                  <div class="small fw-semibold" style="color:var(--o1)">฿<?= baht($m['ord_sum']) ?></div>
                </td>
                <td>
                  <button type="button"
                          class="role-dd-trigger"
                          data-role-dd-btn="1"
                          data-uid="<?= (int)$m['id'] ?>"
                          data-uname="<?= h($m['full_name']) ?> (@<?= h($m['username']) ?>)"
                          data-current-role="member"
                          data-back-tab="members"
                          data-options='<?= h(json_encode([
                            ['val' => 'member', 'label' => 'Member สมาชิก'],
                            ['val' => 'staff', 'label' => 'เลื่อนเป็น Staff'],
                          ], JSON_UNESCAPED_UNICODE)) ?>'
                          aria-haspopup="listbox"
                          aria-expanded="false">
                    <span>Member สมาชิก</span>
                    <i class="bi bi-chevron-down role-dd-chev" aria-hidden="true"></i>
                  </button>
                </td>
                <td>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="act" value="toggle_active">
                    <input type="hidden" name="back_tab" value="members">
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <button type="submit"
                            class="user-status-pill <?= $m['active'] ? 'is-active' : 'is-suspended' ?>"
                            title="คลิกเพื่อ<?= $m['active'] ? 'ระงับบัญชี' : 'เปิดใช้งานบัญชี' ?>"
                            data-confirm="ต้องการ<?= $m['active'] ? 'ระงับบัญชี' : 'เปิดใช้งานบัญชี' ?> <?= h($m['full_name']) ?> (@<?= h($m['username']) ?>) ใช่หรือไม่?"
                            data-confirm-title="ยืนยันการเปลี่ยนสถานะบัญชี"
                            data-confirm-tone="<?= $m['active'] ? 'danger' : 'success' ?>"
                            data-confirm-ok="<?= $m['active'] ? 'ระงับบัญชี' : 'เปิดใช้งาน' ?>">
                      <span class="user-status-dot" aria-hidden="true"></span>
                      <span><?= $m['active'] ? 'ใช้งานปกติ' : 'ระงับบัญชี' ?></span>
                    </button>
                  </form>
                </td>
                <td class="text-end">
                  <div class="d-inline-flex gap-2 align-items-center">
                    <button type="button"
                            class="user-icon-btn"
                            title="รีเซ็ตรหัสผ่าน"
                            aria-label="รีเซ็ตรหัสผ่าน @<?= h($m['username']) ?>"
                            data-open-reset-pass="1"
                            data-uid="<?= (int)$m['id'] ?>"
                            data-uname="<?= h($m['full_name']) ?> (@<?= h($m['username']) ?>)"
                            data-back-tab="members">
                      <i class="bi bi-key" aria-hidden="true"></i>
                    </button>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="act" value="delete_user">
                      <input type="hidden" name="back_tab" value="members">
                      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                      <button type="submit" class="user-icon-btn is-danger"
                              title="ลบสมาชิก"
                              aria-label="ลบสมาชิก @<?= h($m['username']) ?>"
                              data-confirm="ต้องการลบสมาชิก <?= h($m['full_name']) ?> (@<?= h($m['username']) ?>) ใช่หรือไม่?"
                              data-confirm-title="ยืนยันการลบสมาชิก"
                              data-confirm-tone="danger"
                              data-confirm-ok="ลบสมาชิก">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- Floating Custom Role Dropdown Popover (Never Clipped by table-responsive) -->
<div id="roleDdPopover" class="role-dd-popover d-none" role="listbox" aria-label="เลือกระดับสิทธิ์"></div>

<!-- Role Change Confirmation Modal -->
<div class="modal fade" id="roleConfirmModal" tabindex="-1" aria-labelledby="roleConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
    <form method="post" class="modal-content border-0 shadow-lg" style="border-radius:18px">
      <input type="hidden" name="act" value="change_role">
      <input type="hidden" name="id" id="rcUserId">
      <input type="hidden" name="new_role" id="rcNewRole">
      <input type="hidden" name="back_tab" id="rcBackTab" value="<?= h($tab) ?>">
      <div class="modal-header border-bottom px-4 py-3">
        <h2 class="modal-title h6 fw-bold mb-0" id="roleConfirmTitle">
          <i class="bi bi-shield-exclamation me-1" style="color:var(--o1)" aria-hidden="true"></i> ยืนยันการเปลี่ยนระดับสิทธิ์
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
      </div>
      <div class="modal-body px-4 py-3">
        <p class="small text-muted mb-2">คุณต้องการเปลี่ยนระดับสิทธิ์ของบัญชีต่อไปนี้ใช่หรือไม่?</p>
        <div class="p-3 rounded-3 small" style="background:var(--o-soft);border:1px solid var(--o-border)">
          <div class="fw-bold text-dark mb-1" id="rcUserLabel"></div>
          <div>เปลี่ยนสิทธิ์เป็น: <strong style="color:var(--o1)" id="rcRoleLabel"></strong></div>
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-3 pt-0 d-flex gap-2">
        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-o rounded-pill px-4">ยืนยันเปลี่ยนสิทธิ์</button>
      </div>
    </form>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-labelledby="resetPassTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
    <form method="post" class="modal-content border-0 shadow-lg" style="border-radius:18px">
      <input type="hidden" name="act" value="reset_pass">
      <input type="hidden" name="id" id="rpUserId">
      <input type="hidden" name="back_tab" id="rpBackTab" value="<?= h($tab) ?>">
      <div class="modal-header border-bottom px-4 py-3">
        <h2 class="modal-title h6 fw-bold mb-0" id="resetPassTitle">
          <i class="bi bi-key me-1" style="color:var(--o1)" aria-hidden="true"></i> รีเซ็ตรหัสผ่านผู้ใช้
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
      </div>
      <div class="modal-body px-4 py-3">
        <div class="small text-muted mb-3">ตั้งรหัสผ่านใหม่สำหรับ: <b class="text-dark" id="rpUserLabel"></b></div>
        <label for="rpNewPassword" class="form-label small fw-semibold">รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร) *</label>
        <div class="password-field-wrap">
          <input id="rpNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" class="form-control" placeholder="กรอกรหัสผ่านใหม่ 8 ตัวขึ้นไป" required>
          <button type="button" class="password-toggle-btn" data-toggle-password="rpNewPassword" aria-label="แสดงรหัสผ่านใหม่" aria-pressed="false">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-3 pt-0 d-flex gap-2">
        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-o rounded-pill px-4">บันทึกรหัสผ่านใหม่</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Member search clear button
  const mInp = document.getElementById('memberSearchInput');
  const mClr = document.getElementById('memberSearchClearBtn');
  const mFrm = document.getElementById('memberSearchForm');
  if (mInp && mClr) {
    const hadQ = mInp.value.trim() !== '';
    mInp.addEventListener('input', () => mClr.classList.toggle('d-none', mInp.value.trim() === ''));
    mClr.addEventListener('click', () => {
      mInp.value = '';
      mClr.classList.add('d-none');
      if (hadQ && mFrm) mFrm.submit();
      else mInp.focus();
    });
  }

  // Custom Floating Role Dropdown + Confirmation Modal
  const pop = document.getElementById('roleDdPopover');
  let activeTrigger = null;

  const closeRolePop = () => {
    if (pop) {
      pop.classList.add('d-none');
      pop.innerHTML = '';
    }
    if (activeTrigger) {
      activeTrigger.classList.remove('is-open');
      activeTrigger.setAttribute('aria-expanded', 'false');
      activeTrigger = null;
    }
  };

  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-role-dd-btn="1"]');
    if (btn && pop) {
      ev.stopPropagation();
      if (activeTrigger === btn) {
        closeRolePop();
        return;
      }
      closeRolePop();
      activeTrigger = btn;
      btn.classList.add('is-open');
      btn.setAttribute('aria-expanded', 'true');

      const curRole = btn.getAttribute('data-current-role') || '';
      const opts = JSON.parse(btn.getAttribute('data-options') || '[]');
      pop.innerHTML = opts.map((o) => {
        const isSel = o.val === curRole;
        return `<button type="button" class="role-dd-option ${isSel ? 'is-selected' : ''}" role="option" aria-selected="${isSel ? 'true' : 'false'}" data-val="${o.val}" data-label="${o.label}">
          <span>${o.label}</span>
          ${isSel ? '<i class="bi bi-check-lg role-dd-check" aria-hidden="true"></i>' : ''}
        </button>`;
      }).join('');

      pop.classList.remove('d-none');
      const rect = btn.getBoundingClientRect();
      const popW = Math.max(rect.width, 178);
      pop.style.width = popW + 'px';
      const popH = pop.offsetHeight || 110;
      const spaceBelow = window.innerHeight - rect.bottom;
      const topPos = spaceBelow < popH + 12 ? Math.max(8, rect.top - popH - 6) : rect.bottom + 6;
      const leftPos = Math.min(window.innerWidth - popW - 8, Math.max(8, rect.left));
      pop.style.top = topPos + 'px';
      pop.style.left = leftPos + 'px';
      return;
    }

    const opt = ev.target.closest('.role-dd-option');
    if (opt && activeTrigger) {
      ev.stopPropagation();
      const newVal = opt.getAttribute('data-val') || '';
      const newLbl = opt.getAttribute('data-label') || newVal;
      const curVal = activeTrigger.getAttribute('data-current-role') || '';
      const uid = activeTrigger.getAttribute('data-uid') || '';
      const uname = activeTrigger.getAttribute('data-uname') || '';
      const backTab = activeTrigger.getAttribute('data-back-tab') || 'members';
      closeRolePop();

      if (newVal && newVal !== curVal) {
        document.getElementById('rcUserId').value = uid;
        document.getElementById('rcNewRole').value = newVal;
        document.getElementById('rcBackTab').value = backTab;
        document.getElementById('rcUserLabel').textContent = uname;
        document.getElementById('rcRoleLabel').textContent = newLbl;
        const modalEl = document.getElementById('roleConfirmModal');
        if (modalEl && window.bootstrap && bootstrap.Modal) {
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
      }
      return;
    }

    if (pop && !pop.contains(ev.target)) {
      closeRolePop();
    }
  });

  window.addEventListener('scroll', closeRolePop, true);
  window.addEventListener('resize', closeRolePop);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeRolePop();
  });

  // Reset Password Modal trigger
  document.addEventListener('click', (ev) => {
    const rpBtn = ev.target.closest('[data-open-reset-pass="1"]');
    if (!rpBtn) return;
    document.getElementById('rpUserId').value = rpBtn.getAttribute('data-uid') || '';
    document.getElementById('rpBackTab').value = rpBtn.getAttribute('data-back-tab') || 'members';
    document.getElementById('rpUserLabel').textContent = rpBtn.getAttribute('data-uname') || '';
    const pwIn = document.getElementById('rpNewPassword');
    if (pwIn) {
      pwIn.value = '';
      pwIn.type = 'password';
    }
    const modalEl = document.getElementById('resetPassModal');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
      setTimeout(() => pwIn?.focus(), 220);
    }
  });

  // Create Staff / Admin Form: Custom Role Dropdown, Permissions Sync & Random Password
  const createRoleDd = document.getElementById('createRoleDd');
  const createRoleInput = document.getElementById('newRoleSel');
  const createRoleTrigger = document.getElementById('createRoleTrigger');
  const createRoleVal = document.getElementById('createRoleVal');
  const createRoleMenu = document.getElementById('createRoleMenu');
  const toggleAllBtn = document.getElementById('toggleAllPermsBtn');
  const adminPermNotice = document.getElementById('adminPermNotice');
  const createSubmitBtn = document.getElementById('createAccountSubmitBtn');
  const permCheckboxes = Array.from(document.querySelectorAll('#newPermBox .perm-chk-item'));

  const syncToggleAllLabel = () => {
    if (!toggleAllBtn || permCheckboxes.length === 0) return;
    const allChecked = permCheckboxes.every((c) => c.checked);
    toggleAllBtn.textContent = allChecked ? 'ยกเลิกทั้งหมด' : 'เลือกทั้งหมด';
  };

  const applyCreateRole = (role) => {
    const isAdmin = role === 'admin';
    if (createRoleInput) createRoleInput.value = role;
    if (createSubmitBtn) {
      createSubmitBtn.textContent = isAdmin ? 'สร้างบัญชีผู้ดูแลระบบ' : 'สร้างบัญชีพนักงาน';
    }
    if (adminPermNotice) {
      adminPermNotice.classList.toggle('d-none', !isAdmin);
    }
    if (toggleAllBtn) {
      toggleAllBtn.classList.toggle('d-none', isAdmin);
    }
    permCheckboxes.forEach((chk) => {
      if (isAdmin) {
        chk.checked = true;
        chk.disabled = true;
      } else {
        chk.disabled = false;
        chk.checked = chk.getAttribute('data-staff-default') === '1';
      }
    });
    syncToggleAllLabel();
  };

  if (createRoleDd && createRoleTrigger && createRoleMenu) {
    const closeCreateRoleMenu = () => {
      createRoleMenu.classList.add('d-none');
      createRoleTrigger.classList.remove('is-open');
      createRoleTrigger.setAttribute('aria-expanded', 'false');
    };

    createRoleTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = createRoleMenu.classList.contains('d-none');
      closeCreateRoleMenu();
      if (willOpen) {
        createRoleMenu.classList.remove('d-none');
        createRoleTrigger.classList.add('is-open');
        createRoleTrigger.setAttribute('aria-expanded', 'true');
      }
    });

    createRoleMenu.addEventListener('click', (e) => {
      const opt = e.target.closest('[data-create-role]');
      if (!opt) return;
      const role = opt.getAttribute('data-create-role') || 'staff';
      const lbl = opt.getAttribute('data-label') || 'Staff (พนักงาน)';
      if (createRoleVal) createRoleVal.textContent = lbl;

      createRoleMenu.querySelectorAll('[data-create-role]').forEach((b) => {
        const sel = b === opt;
        b.classList.toggle('is-selected', sel);
        b.setAttribute('aria-selected', sel ? 'true' : 'false');
        const oldCheck = b.querySelector('.role-dd-check');
        if (sel && !oldCheck) {
          b.insertAdjacentHTML('beforeend', '<i class="bi bi-check-lg role-dd-check" aria-hidden="true"></i>');
        } else if (!sel && oldCheck) {
          oldCheck.remove();
        }
      });

      applyCreateRole(role);
      closeCreateRoleMenu();
    });

    document.addEventListener('click', (e) => {
      if (!createRoleDd.contains(e.target)) closeCreateRoleMenu();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeCreateRoleMenu();
    });
  }

  toggleAllBtn?.addEventListener('click', () => {
    const allChecked = permCheckboxes.every((c) => c.checked);
    permCheckboxes.forEach((c) => {
      if (!c.disabled) c.checked = !allChecked;
    });
    syncToggleAllLabel();
  });

  permCheckboxes.forEach((c) => c.addEventListener('change', syncToggleAllLabel));
  syncToggleAllLabel();

  const genPassBtn = document.getElementById('genRandomPassBtn');
  const newPassInput = document.getElementById('newStaffPass');
  const newPassToggle = document.getElementById('newStaffPassToggle');
  genPassBtn?.addEventListener('click', () => {
    if (!newPassInput) return;
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    let out = '';
    const arr = new Uint32Array(10);
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(arr);
      for (let i = 0; i < 10; i++) out += chars[arr[i] % chars.length];
    } else {
      for (let i = 0; i < 10; i++) out += chars[Math.floor(Math.random() * chars.length)];
    }
    newPassInput.value = out;
    newPassInput.type = 'text';
    if (newPassToggle) {
      newPassToggle.setAttribute('aria-pressed', 'true');
      newPassToggle.setAttribute('aria-label', 'ซ่อนรหัสผ่าน');
      const ic = newPassToggle.querySelector('i');
      if (ic) ic.className = 'bi bi-eye-slash';
    }
    newPassInput.focus();
    newPassInput.select();
  });
});
</script>

<?php admin_footer(); ?>
