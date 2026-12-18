<?php
require_once __DIR__ . '/backoffice_auth.php';

if (!function_exists('bo_thai_dt')) {
  function bo_thai_dt(?string $dt): string
  {
    if (!$dt) return '-';
    $ts = strtotime($dt);
    if (!$ts) return (string)$dt;
    static $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $d = (int)date('j', $ts);
    $m = $months[(int)date('n', $ts)] ?? '';
    $y = ((int)date('Y', $ts) + 543) % 100;
    return sprintf('%d %s %02d · %s น.', $d, $m, $y, date('H:i', $ts));
  }
}

function admin_header(string $title, string $active = 'dashboard'): void
{
  $staff = current_staff();
  $isAdminPortal = is_admin();
  $roleLabel = $isAdminPortal ? 'ผู้ดูแลระบบ (Admin)' : 'พนักงานร้าน (Staff)';
  $portalTitleSuffix = $isAdminPortal ? 'Admin Console' : 'Staff Workspace';
  $shopName = setting('shop_name', 'เด็กคอมคอฟฟี่');
  $shopStatus = get_shop_status();
  $shopOpen = $shopStatus['is_open'];
  $stUnreadTop = db()->prepare("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND DATE(created_at) = ?");
  $stUnreadTop->execute([date('Y-m-d')]);
  $unreadCount = (int)$stUnreadTop->fetchColumn();
  $pendingPayCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE (status='pending' AND slip_status='uploaded') OR status='late'")->fetchColumn();
  $queueTopCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status='paid' AND fulfillment_status IN ('waiting','preparing')")->fetchColumn();
  $lowStockTopCount = (int)db()->query("SELECT COUNT(*) FROM products WHERE active=1 AND stock <= low_stock_threshold")->fetchColumn();
  $ordersSidebarCount = $queueTopCount + $pendingPayCount;
  $bellBadgeCount = $isAdminPortal ? ($unreadCount + $lowStockTopCount) : $unreadCount;
?>
  <!doctype html>
  <html lang="th">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <script>
      (function() {
        try {
          if (localStorage.getItem('dekcom_theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
          }
        } catch (_) {}
      })();
    </script>
    <title><?= h($title) ?> | <?= h($portalTitleSuffix) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?= css_asset('tokens.css', '../') ?>
    <?= css_asset('common.css', '../') ?>
    <?= css_asset('admin.css', '../') ?>
    <noscript>
      <style>
        #pageLoader {
          display: none !important
        }
      </style>
    </noscript>
  </head>

  <body>
    <script>
      try {
        if (sessionStorage.getItem('dekcom_seen_loader') === '1') {
          document.documentElement.classList.add('dc-loader-skip');
        }
        if (window.innerWidth >= 992 && localStorage.getItem('dekcom_sidebar_collapsed') === '1') {
          document.body.classList.add('sidebar-collapsed');
        }
      } catch (_) {}
    </script>
    <a href="#adminMainContent" class="skip-link">ข้ามไปยังเนื้อหาหลัก</a>
    <div id="topRouteProgress" class="top-route-progress" aria-hidden="true"></div>
    <div id="pageLoader" class="page-loader" role="status" aria-live="polite" aria-label="กำลังโหลดระบบหลังบ้าน">
      <div class="page-loader-spinner" aria-hidden="true">
        <div class="page-loader-ring"></div>
        <?= render_picture('assets/logo/logodekcom.jpg', '', 96, 96, ['class' => 'page-loader-logo', 'fetchpriority' => 'high'], '../') ?>
      </div>
      <div class="page-loader-title"><?= h($shopName) ?> · <?= h($portalTitleSuffix) ?></div>
      <div class="page-loader-sub">กำลังโหลดข้อมูลร้าน...</div>
      <div class="page-loader-bar" aria-hidden="true">
        <div class="page-loader-bar-fill"></div>
      </div>
    </div>
    <div class="admin-layout">
      <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

      <aside class="admin-sidebar" id="adminSidebar" aria-label="แถบเมนูระบบหลังบ้าน">
        <div class="admin-sidebar-inner">
          <div class="sidebar-logo">
            <div class="sidebar-brand-group">
              <!-- ใส่หรือแก้ไขรูปโลโก้แถบเมนูหลังบ้านในโค้ดตรงนี้ -->
              <?= render_picture('assets/logo/logodekcom.jpg', '', 56, 56, ['class' => 'sidebar-logo-img'], '../') ?>
              <div class="text-truncate">
                <div class="fw-bold lh-sm text-dark text-truncate"><?= h($shopName) ?></div>
                <div class="mt-1">
                  <span class="portal-role-pill <?= $isAdminPortal ? 'portal-role-admin' : 'portal-role-staff' ?>">
                    <?= $isAdminPortal ? 'ADMIN PORTAL' : 'STAFF PORTAL' ?>
                  </span>
                </div>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-light border rounded-3 d-lg-none" id="sidebarCloseMobileBtn" aria-label="ซ่อนแถบเมนู" title="ซ่อนแถบเมนู">
              <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
          </div>

          <div class="sidebar-section-label"><?= $isAdminPortal ? 'เมนูผู้ดูแลระบบ (Admin)' : 'เมนูปฏิบัติงานพนักงาน (Staff)' ?></div>
          <nav class="sidebar-nav mb-3" aria-label="เมนูหลักระบบหลังบ้าน">
            <?php if (has_perm('dashboard')): ?>
              <a href="index.php" class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>" <?= $active === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                <span class="sidebar-link-text">ภาพรวม & คลังสต๊อก</span>
              </a>
            <?php endif; ?>
            <?php if (has_perm('products') || has_perm('stock')): ?>
              <a href="products.php" class="sidebar-link <?= $active === 'products' ? 'active' : '' ?>" <?= $active === 'products' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <span class="sidebar-link-text">จัดการรายการสินค้า</span>
                <span id="sidebarProductsBadge" class="sidebar-live-badge is-stock <?= $lowStockTopCount > 0 ? '' : 'd-none' ?>" title="สินค้าใกล้หมดสต๊อก" aria-label="สินค้าใกล้หมดสต๊อก <?= $lowStockTopCount ?> เมนู"><?= $lowStockTopCount ?></span>
              </a>
            <?php endif; ?>
            <?php if (has_perm('orders')): ?>
              <a href="orders.php" class="sidebar-link <?= $active === 'orders' ? 'active' : '' ?>" <?= $active === 'orders' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span class="sidebar-link-text">คำสั่งซื้อ & การชำระเงิน</span>
                <span id="sidebarOrdersBadge" class="sidebar-live-badge is-orders <?= $ordersSidebarCount > 0 ? '' : 'd-none' ?>" title="ออเดอร์รอชงหรือรอตรวจ" aria-label="ออเดอร์ที่กำลังดำเนินการ <?= $ordersSidebarCount ?> รายการ"><?= $ordersSidebarCount ?></span>
              </a>
            <?php endif; ?>
            <?php if ($isAdminPortal): ?>
              <a href="users.php" class="sidebar-link <?= $active === 'users' ? 'active' : '' ?>" <?= $active === 'users' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-people" aria-hidden="true"></i>
                <span class="sidebar-link-text">พนักงาน & สมาชิก</span>
              </a>
            <?php endif; ?>
            <?php if (has_perm('settings')): ?>
              <a href="settings.php" class="sidebar-link <?= $active === 'settings' ? 'active' : '' ?>" <?= $active === 'settings' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-gear" aria-hidden="true"></i>
                <span class="sidebar-link-text"><?= $isAdminPortal ? 'ตั้งค่าระบบร้านค้า' : 'ตั้งค่าหน้าร้าน & บัญชี' ?></span>
              </a>
            <?php endif; ?>
          </nav>

          <div class="sidebar-section-label">ทางลัดระบบ</div>
          <nav class="sidebar-nav" aria-label="ทางลัดระบบหลังบ้าน">
            <a href="../index.php" target="_blank" rel="noopener noreferrer" class="sidebar-link">
              <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
              <span class="sidebar-link-text">เปิดดูหน้าเว็บไซต์ลูกค้า</span>
            </a>
          </nav>
        </div>

        <div class="sidebar-footer admin-sidebar-inner">
          <div class="sidebar-footer-user min-width-0">
            <div class="fw-bold text-truncate d-flex align-items-center gap-2" style="color:var(--o-dark)">
              <i class="bi bi-person-circle" style="font-size:1rem" aria-hidden="true"></i>
              <span class="text-truncate"><?= h($staff['username']) ?></span>
            </div>
            <div class="text-truncate mt-1" style="font-size:.76rem;color:var(--muted)"><?= h($roleLabel) ?></div>
          </div>
          <a href="logout.php" class="sidebar-logout-btn" title="ออกจากระบบ" aria-label="ออกจากระบบ">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </aside>

      <main class="admin-main">
        <div class="admin-topbar">
          <div class="topbar-left">
            <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="ซ่อนแถบเมนูด้านซ้าย" title="เปิด / ปิดแถบเมนูด้านซ้าย" aria-expanded="true" aria-controls="adminSidebar">
              <i class="bi bi-list" id="sidebarToggleIcon" aria-hidden="true"></i>
            </button>
            <h1 class="page-title-heading"><?= h($title) ?></h1>
            <a href="<?= has_perm('settings') ? 'settings.php' : 'index.php' ?>" class="topbar-store-pill d-none d-sm-inline-flex <?= $shopOpen ? 'is-open' : 'is-closed' ?>" title="<?= h($shopStatus['badge_text'] . ' · เวลาทำการ ' . $shopStatus['hours_label']) ?>">
              <span class="topbar-store-dot" aria-hidden="true"></span>
              <span><?= $shopOpen ? 'เปิดร้าน' : 'ปิดร้าน' ?></span>
            </a>
          </div>

          <div class="topbar-right">
            <?php if (has_perm('orders')): ?>
              <div class="topbar-search-wrap d-none d-xl-block">
                <form action="orders.php" method="get" class="topbar-search" role="search" autocomplete="off">
                  <i class="bi bi-search text-muted" aria-hidden="true"></i>
                  <label for="adminTopSearchInput" class="visually-hidden">ค้นหาออเดอร์หรือชื่อลูกค้า</label>
                  <input id="adminTopSearchInput" name="code" placeholder="ค้นหาออเดอร์ / ลูกค้า" value="<?= h($_GET['code'] ?? '') ?>" autocomplete="off">
                </form>
                <div id="topSearchResults" class="topbar-search-dropdown d-none" role="listbox" aria-label="ผลการค้นหาออเดอร์"></div>
              </div>

              <button type="button" class="topbar-icon-btn d-xl-none" id="mobileTopSearchBtn" aria-label="เปิดช่องค้นหาออเดอร์" aria-expanded="false" aria-controls="mobileSearchDrawer">
                <i class="bi bi-search" aria-hidden="true"></i>
              </button>
            <?php endif; ?>

            <button type="button" class="topbar-icon-btn theme-toggle-btn" data-theme-toggle="1" aria-label="สลับโหมดมืด/สว่าง" title="สลับโหมดมืด/สว่าง">
              <i class="bi bi-moon-stars" data-theme-icon="1" aria-hidden="true"></i>
            </button>

            <div class="dropdown">
              <button type="button" class="notif-btn" id="notifBellBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="การแจ้งเตือนระบบ" title="การแจ้งเตือนระบบ">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span class="notif-badge <?= $bellBadgeCount > 0 ? '' : 'd-none' ?>" id="notifCountBadge" aria-live="polite"><?= $bellBadgeCount ?></span>
              </button>
              <div class="dropdown-menu dropdown-menu-end p-3 shadow-lg border" style="width:min(350px, calc(100vw - 24px));border-radius:14px" id="notifDropdown">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                  <div class="d-flex align-items-center gap-2">
                    <b class="small"><?= $isAdminPortal ? 'แจ้งเตือนวันนี้' : 'แจ้งเตือนคิววันนี้' ?></b>
                    <span class="badge rounded-pill" style="background:var(--o-soft);color:var(--o1);font-size:.68rem">ประจำวัน</span>
                  </div>
                  <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="color:var(--o1)" id="markReadBtn">อ่านทั้งหมด</button>
                </div>
                <div id="notifList" class="small" style="max-height:290px;overflow-y:auto">
                  <div class="text-muted text-center py-2">กำลังโหลดข้อมูล...</div>
                </div>
              </div>
            </div>

            <div class="dropdown">
              <button type="button" class="user-pill" data-bs-toggle="dropdown" aria-expanded="false" aria-label="เมนูบัญชีผู้ใช้">
                <i class="bi bi-person-badge fs-5" style="color:var(--o1)" aria-hidden="true"></i>
                <div class="d-none d-md-flex flex-column text-start user-pill-meta">
                  <span class="user-pill-name text-truncate"><?= h($staff['full_name']) ?></span>
                  <span class="user-pill-sub text-truncate">@<?= h($staff['username']) ?> · <?= $isAdminPortal ? 'Admin' : 'Staff' ?></span>
                </div>
                <i class="bi bi-chevron-down user-pill-chevron d-none d-md-inline" aria-hidden="true"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border p-2" style="min-width:210px;border-radius:14px">
                <li class="px-2 py-1 d-md-none border-bottom mb-1">
                  <div class="fw-bold small text-dark text-truncate"><?= h($staff['full_name']) ?></div>
                  <div class="text-muted" style="font-size:.74rem">@<?= h($staff['username']) ?> · <?= $isAdminPortal ? 'Admin' : 'Staff' ?></div>
                </li>
                <li>
                  <button type="button" class="dropdown-item rounded-3 py-2 small d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#boAccountModal">
                    <i class="bi bi-sliders" style="color:var(--o1)" aria-hidden="true"></i> แก้ไขข้อมูล / รหัสผ่าน
                  </button>
                </li>
                <?php if (has_perm('settings')): ?>
                  <li>
                    <a class="dropdown-item rounded-3 py-2 small d-flex align-items-center gap-2" href="settings.php">
                      <i class="bi bi-gear" style="color:var(--o1)" aria-hidden="true"></i> ตั้งค่าร้านค้า
                    </a>
                  </li>
                <?php endif; ?>
                <li>
                  <hr class="dropdown-divider my-1">
                </li>
                <li>
                  <a class="dropdown-item rounded-3 py-2 small text-danger d-flex align-items-center gap-2" href="logout.php">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> ออกจากระบบ
                  </a>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <?php if (has_perm('orders')): ?>
          <!-- Collapsible Mobile Search Bar (< 1200px) -->
          <div class="mobile-search-bar d-xl-none d-none" id="mobileSearchDrawer">
            <div class="position-relative">
              <form action="orders.php" method="get" class="topbar-search w-100" role="search" autocomplete="off">
                <i class="bi bi-search text-muted" aria-hidden="true"></i>
                <label for="mobileTopSearchInput" class="visually-hidden">ค้นหาออเดอร์หรือชื่อลูกค้า</label>
                <input id="mobileTopSearchInput" name="code" placeholder="ค้นหาออเดอร์ / ลูกค้า" value="<?= h($_GET['code'] ?? '') ?>" autocomplete="off">
                <button type="button" class="btn btn-sm border-0 p-1 text-muted" id="mobileTopSearchClose" aria-label="ปิดช่องค้นหา">
                  <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
              </form>
              <div id="mobileSearchResults" class="topbar-search-dropdown d-none" role="listbox" aria-label="ผลการค้นหาออเดอร์"></div>
            </div>
          </div>
        <?php endif; ?>

        <div class="admin-content" id="adminMainContent">
          <div class="position-fixed bottom-0 end-0 p-3 p-md-4" style="z-index:var(--z-toast)" id="toastContainer" aria-live="polite" aria-atomic="false"></div>
        <?php
      }

      function admin_footer(): void
      {
        $staff = current_staff();
        ?>
        </div>
      </main>
    </div>

    <!-- Shared Edit Profile & Password Modal for Admin & Staff -->
    <?php if ($staff): ?>
      <div class="modal fade" id="boAccountModal" tabindex="-1" aria-labelledby="boAccountModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:480px">
          <div class="modal-content border-0 shadow-lg" style="border-radius:var(--radius-xl)">
            <div class="modal-header border-bottom px-4 py-3">
              <h2 class="modal-title h6 fw-bold mb-0" id="boAccountModalTitle">
                <i class="bi bi-sliders me-1" style="color:var(--o1)" aria-hidden="true"></i> แก้ไขข้อมูลส่วนตัว / รหัสผ่าน
              </h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
            </div>
            <form method="post" action="settings.php" class="modal-body p-4">
              <input type="hidden" name="form_type" value="profile">
              <div class="mb-3">
                <label for="boModalUsername" class="form-label small fw-semibold">รหัสผู้ใช้งาน</label>
                <input id="boModalUsername" class="form-control bg-light" value="<?= h($staff['username']) ?> (<?= strtoupper($staff['role']) ?>)" disabled>
              </div>
              <div class="mb-3">
                <label for="boModalFullName" class="form-label small fw-semibold">ชื่อ-นามสกุลที่แสดงบนระบบ *</label>
                <input id="boModalFullName" name="my_full_name" autocomplete="name" class="form-control" value="<?= h($staff['full_name']) ?>" required>
              </div>
              <div class="mb-3">
                <label for="boModalPhone" class="form-label small fw-semibold">เบอร์โทรติดต่อ</label>
                <input id="boModalPhone" name="my_phone" type="tel" autocomplete="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]{9,10}" maxlength="10" class="form-control" placeholder="เช่น 0812345678" value="<?= h($staff['phone'] ?? '') ?>">
              </div>
              <div class="mb-4">
                <label for="boModalNewPass" class="form-label small fw-semibold">เปลี่ยนรหัสผ่านใหม่ (เว้นว่างหากไม่เปลี่ยน)</label>
                <div class="password-field-wrap">
                  <input id="boModalNewPass" name="my_new_password" type="password" autocomplete="new-password" minlength="8" class="form-control" placeholder="อย่างน้อย 8 ตัวอักษร">
                  <button type="button" class="password-toggle-btn" data-toggle-password="boModalNewPass" aria-label="แสดงรหัสผ่านใหม่" aria-pressed="false">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                  </button>
                </div>
              </div>
              <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-o rounded-pill px-4">บันทึกข้อมูลส่วนตัว</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Shared Accessible Confirmation Dialog for Backoffice Actions -->
    <div class="modal fade" id="dcConfirmModal" tabindex="-1" aria-labelledby="dcConfirmTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content border-0 shadow-lg" style="border-radius:var(--radius-xl)">
          <div class="modal-header border-0 pb-1 px-4 pt-4">
            <div class="d-flex align-items-center gap-2">
              <span id="dcConfirmIconWrap" class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:40px;height:40px;background:var(--color-danger-soft);color:var(--color-danger);font-size:1.2rem" aria-hidden="true">
                <i class="bi bi-exclamation-triangle-fill" id="dcConfirmIcon"></i>
              </span>
              <h2 class="modal-title h6 fw-bold mb-0" id="dcConfirmTitle">ยืนยันการดำเนินการ</h2>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่างยืนยัน"></button>
          </div>
          <div class="modal-body px-4 py-3">
            <p class="mb-0 text-secondary" id="dcConfirmMessage"></p>
          </div>
          <div class="modal-footer border-0 px-4 pb-4 pt-1 gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" id="dcConfirmCancelBtn">ยกเลิก</button>
            <button type="button" class="btn btn-o px-4" id="dcConfirmOkBtn">ยืนยัน</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <?= js_asset('common.js', '../') ?>
    <?= js_asset('admin.js', '../') ?>
  </body>

  </html>
<?php
      }
