<?php
require_once __DIR__ . '/auth.php';

function site_header(string $pageTitle, string $activeNav = 'home'): void
{
  $settings = get_settings();
  $member = current_member();
  $activeOrders = get_customer_active_orders();
  $readyOrders = $activeOrders['ready'];
  $waitingOrders = $activeOrders['paid_waiting'];
  $readyCount = count($readyOrders);
  $waitingCount = count($waitingOrders);
  $firstReady = $readyOrders[0] ?? null;
  $shopName = $settings['shop_name'] ?? 'เด็กคอมคอฟฟี่';
  $brandEn = $settings['shop_brand_en'] ?? 'dekcomcoffee';
  $shopStatus = get_shop_status($settings);
  $shopOpen = $shopStatus['is_open'];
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
    <title><?= h($pageTitle) ?> | <?= h($shopName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?= css_asset('tokens.css') ?>
    <?= css_asset('common.css') ?>
    <?= css_asset('style.css') ?>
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
      } catch (_) {}
    </script>
    <div id="topRouteProgress" class="top-route-progress" aria-hidden="true"></div>
    <div id="pageLoader" class="page-loader" role="status" aria-live="polite" aria-label="กำลังโหลดหน้าเว็บไซต์">
      <div class="page-loader-spinner" aria-hidden="true">
        <div class="page-loader-ring"></div>
        <?= render_picture('assets/logo/logodekcom.jpg', '', 96, 96, ['class' => 'page-loader-logo', 'fetchpriority' => 'high']) ?>
      </div>
      <div class="page-loader-title"><?= h($shopName) ?></div>
      <div class="page-loader-sub">กำลังเตรียมเมนูเครื่องดื่ม...</div>
      <div class="page-loader-bar" aria-hidden="true">
        <div class="page-loader-bar-fill"></div>
      </div>
    </div>
    <a href="#mainContent" class="skip-link">ข้ามไปยังเนื้อหาหลัก</a>

    <header class="site-navbar">
      <div class="site-container">
        <div class="navbar-inner">
          <div class="navbar-top-row">
            <a href="index.php" class="brand-link">
              <!-- ใส่หรือแก้ไขรูปโลโก้ของร้านในโค้ดตรงนี้ -->
              <span class="brand-logos-wrap">
                <?= render_picture('assets/logo/logodekcom.jpg', '', 44, 44, ['class' => 'brand-logo-img', 'fetchpriority' => 'high']) ?>
                <?= render_picture('assets/logo/logo.jpg', '', 44, 44, ['class' => 'brand-logo-img', 'fetchpriority' => 'high']) ?>
              </span>
              <div class="brand-titles">
                <div class="brand-text-th"><?= h($shopName) ?></div>
                <div class="brand-text-en"><?= h($brandEn) ?> · สั่งเครื่องดื่มออนไลน์</div>
              </div>
            </a>

            <div class="mobile-top-actions">
              <a href="track.php" id="mobileTopQueuePill" class="mobile-queue-pill <?= ($readyCount === 0 && $waitingCount === 0) ? 'd-none' : ($readyCount > 0 ? 'is-ready' : '') ?>" aria-label="ดูสถานะคิวออเดอร์">
                <i class="bi <?= $readyCount > 0 ? 'bi-bell-fill' : 'bi-cup-hot-fill' ?>" aria-hidden="true"></i>
                <span id="mobileTopQueueText"><?= $readyCount > 0 ? 'พร้อมรับ!' : "รอ {$waitingCount} คิว" ?></span>
              </a>
              <a href="index.php?open_cart=1" id="mobileTopCartBtn" class="mobile-cart-btn" data-nav-cart="1" aria-label="เปิดตะกร้าคำสั่งซื้อ">
                <i class="bi bi-bag-check" aria-hidden="true"></i>
                <span id="mobileTopCartBadge" class="mobile-cart-badge d-none" aria-live="polite">0</span>
              </a>
              <button type="button" class="theme-toggle-btn mobile-theme-btn" data-theme-toggle="1" aria-label="สลับโหมดมืด/สว่าง" title="สลับโหมดมืด/สว่าง">
                <i class="bi bi-moon-stars" data-theme-icon="1" aria-hidden="true"></i>
              </button>
              <button type="button" class="mobile-nav-toggler" id="mobileNavBtn" onclick="window.toggleMobileNav && window.toggleMobileNav(event)" aria-label="เปิดเมนูนำทาง" aria-expanded="false" aria-controls="mobileNavPanel">
                <i class="bi bi-list" id="mobileNavIcon" aria-hidden="true"></i>
                <span id="mobileNavReadyDot" class="mobile-ready-dot <?= $readyCount > 0 ? '' : 'd-none' ?>" aria-hidden="true"></span>
              </button>
            </div>
          </div>

          <div class="nav-collapse-panel" id="mobileNavPanel">
            <div class="nav-collapse-inner">
              <nav class="nav-actions" aria-label="เมนูหลัก">
                <a href="index.php" class="nav-item-btn <?= $activeNav === 'home' ? 'active' : '' ?>" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>
                  <i class="bi bi-grid" aria-hidden="true"></i> เมนูเครื่องดื่ม
                </a>
                <a href="track.php" class="nav-item-btn <?= $activeNav === 'track' ? 'active' : '' ?>" <?= $activeNav === 'track' ? 'aria-current="page"' : '' ?>>
                  <i class="bi bi-receipt-cutoff" aria-hidden="true"></i>
                  <span>ติดตามออเดอร์</span>
                  <span id="navReadySymbol" class="nav-ready-symbol <?= $readyCount > 0 ? '' : 'd-none' ?>">
                    <i class="bi bi-bell-fill" aria-hidden="true"></i> พร้อมรับ!
                  </span>
                  <span id="navWaitSymbol" class="nav-wait-symbol <?= ($readyCount === 0 && $waitingCount > 0) ? '' : 'd-none' ?>">
                    <?= $waitingCount ?>
                  </span>
                </a>
                <a href="index.php?open_cart=1" class="nav-item-btn" id="navCartBtn" data-nav-cart="1" aria-label="เปิดตะกร้าคำสั่งซื้อ">
                  <span class="nav-icon-wrap">
                    <i class="bi bi-bag-check" aria-hidden="true"></i>
                    <span id="navCartBadge" class="nav-cart-dot d-none" aria-live="polite">0</span>
                  </span>
                  <span>ตะกร้า</span>
                  <span id="navCartDrawerBadge" class="nav-drawer-cart-badge ms-auto d-lg-none d-none" aria-hidden="true">0</span>
                </a>
                <span class="nav-user-divider" aria-hidden="true"></span>
                <?php if ($member): ?>
                  <a href="profile.php" class="nav-item-btn nav-user-btn <?= $activeNav === 'profile' ? 'active' : '' ?>" <?= $activeNav === 'profile' ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span><?= h($member['full_name'] ?: $member['username']) ?></span>
                    <i class="bi bi-chevron-right ms-auto d-lg-none nav-drawer-chevron" aria-hidden="true"></i>
                  </a>
                <?php else: ?>
                  <a href="login.php" class="nav-item-btn nav-user-btn <?= in_array($activeNav, ['login', 'register'], true) ? 'active' : '' ?>" <?= in_array($activeNav, ['login', 'register'], true) ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span>เข้าสู่ระบบ / สมาชิก</span>
                    <i class="bi bi-chevron-right ms-auto d-lg-none nav-drawer-chevron" aria-hidden="true"></i>
                  </a>
                <?php endif; ?>
                <button type="button" class="theme-toggle-btn nav-theme-btn d-none d-lg-inline-flex" data-theme-toggle="1" aria-label="สลับโหมดมืด/สว่าง" title="สลับโหมดมืด/สว่าง">
                  <i class="bi bi-moon-stars" data-theme-icon="1" aria-hidden="true"></i>
                </button>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </header>
    <div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>

    <!-- Global Store Closed Alert Banner -->
    <?php if (!$shopOpen): ?>
      <div class="store-closed-banner-wrap" role="status" aria-live="polite">
        <div class="site-container">
          <div class="store-closed-banner">
            <i class="bi bi-clock-history flex-shrink-0" aria-hidden="true"></i>
            <div class="store-closed-banner-body">
              <span class="store-closed-banner-main">
                <strong><?= h($shopStatus['badge_text']) ?></strong>
                <span aria-hidden="true"> · </span>
                <span><?= h($shopStatus['closed_message']) ?></span>
              </span>
              <span class="store-closed-banner-hours">(เวลาทำการ <?= h($shopStatus['hours_label']) ?>)</span>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Global Ready-for-Pickup Alert Symbol Banner -->
    <div id="globalReadyBanner" class="ready-notify-wrap <?= $firstReady ? '' : 'd-none' ?>" role="status" aria-live="polite" aria-atomic="true">
      <div class="site-container">
        <div class="ready-notify-bar">
          <div class="ready-notify-symbol" aria-hidden="true">
            <i class="bi bi-bell-fill"></i>
          </div>
          <div class="ready-notify-text">
            <div class="fw-bold">เครื่องดื่มพร้อมรับแล้ว! ออเดอร์ <span id="globalReadyCode">#<?= h($firstReady['code'] ?? '') ?></span></div>
            <div class="small" style="opacity:.92">เชิญไปรับเครื่องดื่มที่จุดบริการ และกดปุ่มเพื่อเปิดหมายเลขออเดอร์ยื่นให้พนักงานได้เลย</div>
          </div>
          <a id="globalReadyLink" href="track.php?c=<?= urlencode($firstReady['code'] ?? '') ?>&ticket=1" class="btn-ready-ticket">
            <i class="bi bi-ticket-detailed-fill" aria-hidden="true"></i> เปิดหมายเลขออเดอร์ยื่นให้พนักงาน
          </a>
        </div>
      </div>
    </div>

    <main class="site-main" id="mainContent">
      <div class="site-container">
      <?php
    }

    function site_footer(): void
    {
      $settings = get_settings();
      $member = current_member();
      $shopName = $settings['shop_name'] ?? 'เด็กคอมคอฟฟี่';
      $brandEn = $settings['shop_brand_en'] ?? 'dekcomcoffee';
      $shopStatus = get_shop_status($settings);
      $shopOpen = $shopStatus['is_open'];
      $prepMin = (int)($settings['prep_time_min'] ?? 5);
      ?>
      </div>
    </main>

    <footer class="site-footer" id="siteFooter">
      <div class="site-container">
        <div class="footer-row">
          <div class="footer-brand-col">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <div class="footer-brand-title fw-bold fs-6">
                <i class="bi bi-cup-hot-fill me-1" style="color:var(--o-brand)" aria-hidden="true"></i> <?= h($shopName) ?> (<?= h(strtoupper($brandEn)) ?>)
              </div>
              <span class="footer-status-badge <?= $shopOpen ? 'is-open' : 'is-closed' ?>">
                <span class="footer-status-dot" aria-hidden="true"></span>
                <?= $shopOpen ? 'เปิดรับออเดอร์' : 'ปิดรับออเดอร์' ?>
              </span>
            </div>
            <div class="footer-copy mb-2">พร้อมให้บริการชำระเงินออนไลน์ผ่าน Thai PromptPay จ่ายสำเร็จรับหมายเลขออเดอร์เตรียมรับเครื่องดื่มได้เลย</div>
            <div class="footer-meta-list">
              <span><i class="bi bi-clock-history me-1" aria-hidden="true"></i>เวลาทำการ: <?= h($shopStatus['hours_label']) ?></span>
              <span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>จุดรับเครื่องดื่ม: เคาน์เตอร์ร้าน<?= h($shopName) ?></span>
              <span><i class="bi bi-cup-hot me-1" aria-hidden="true"></i>เวลาชงโดยประมาณ ~<?= $prepMin ?> นาที/ออเดอร์</span>
            </div>
          </div>

          <div class="footer-links-col">
            <nav aria-label="เมนูส่วนท้าย" class="footer-nav">
              <a href="index.php"><i class="bi bi-grid d-lg-none me-2 opacity-75" aria-hidden="true"></i>เมนูเครื่องดื่ม</a>
              <a href="track.php"><i class="bi bi-receipt-cutoff d-lg-none me-2 opacity-75" aria-hidden="true"></i>ตรวจสอบสถานะคำสั่งซื้อ</a>
              <?php if ($member): ?>
                <a href="profile.php"><i class="bi bi-person-circle d-lg-none me-2 opacity-75" aria-hidden="true"></i>บัญชีของฉัน</a>
              <?php else: ?>
                <a href="login.php"><i class="bi bi-person-circle d-lg-none me-2 opacity-75" aria-hidden="true"></i>เข้าสู่ระบบ / สมัครสมาชิก</a>
              <?php endif; ?>
            </nav>

            <a href="https://www.facebook.com/profile.php?id=61597087790364#" target="_blank" rel="noopener noreferrer" class="footer-social-cta" aria-label="ติดต่อร้านหรือแจ้งปัญหาการโอนเงินผ่าน Facebook">
              <i class="bi bi-facebook" aria-hidden="true"></i>
              <span>ติดต่อร้าน / แจ้งปัญหาการโอนเงิน</span>
            </a>
          </div>
        </div>

        <div class="footer-bottom-bar">
          <span>© <?= date('Y') ?> <?= h($shopName) ?> (<?= h(strtoupper($brandEn)) ?>)</span>
          <span>Thai QR PromptPay Online Ordering</span>
        </div>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <?= js_asset('common.js') ?>
    <?= js_asset('site.js') ?>
  </body>

  </html>
<?php
    }
