<?php
require __DIR__ . '/includes/layout.php';

$settings = get_settings();
$member = current_member();
$shopStatus = get_shop_status($settings);
$shopOpen = $shopStatus['is_open'];

$products = db()->query("SELECT * FROM products WHERE active=1 ORDER BY sort ASC, id ASC")->fetchAll();
$groupedProducts = [];
foreach ($products as $p) {
    $groupedProducts[$p['category']][] = $p;
}
$categories = array_keys($groupedProducts);

site_header('สั่งเครื่องดื่มออนไลน์', 'home');
?>

<div class="app-order-workspace">
  <!-- Left Workspace: Store Status Strip, Sticky Filters & Categorized Drink Grid -->
  <div class="app-menu-pane">
    <section class="store-status-strip" aria-label="สถานะร้านและการสั่งซื้อ">
      <!-- Subtle Architectural Roast Contour Pattern -->
      <svg class="store-hero-bg-art" viewBox="0 0 800 220" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-20 190 C 160 120, 320 230, 520 130 C 640 70, 740 120, 820 40" stroke="#fc642d" stroke-opacity="0.18" stroke-width="1.5"/>
        <path d="M-20 215 C 190 155, 360 250, 560 155 C 675 100, 760 145, 830 78" stroke="#ffb89e" stroke-opacity="0.12" stroke-width="1"/>
        <circle cx="675" cy="112" r="96" stroke="#fc642d" stroke-opacity="0.14" stroke-width="1" stroke-dasharray="4 6"/>
        <circle cx="675" cy="112" r="68" stroke="#ffb89e" stroke-opacity="0.12" stroke-width="1"/>
      </svg>

      <div class="store-hero-top">
        <div class="store-status-main">
          <h1 class="store-headline">
            <?php if ($shopOpen): ?>
              <?= h($settings['shop_name']) ?> — <?= h($settings['shop_subtitle']) ?>
            <?php else: ?>
              <?= h($settings['shop_name']) ?> — เปิดให้บริการอีกครั้งเวลา <?= h($shopStatus['open_time']) ?> น.
            <?php endif; ?>
          </h1>
          <p class="store-subcopy">
            <?php if ($shopOpen): ?>
              <?= !empty($settings['shop_announcement']) ? h($settings['shop_announcement']) : 'ชงสดใหม่แก้วต่อแก้ว ราคาประหยัด 20–25 บาท สั่งล่วงหน้าและรับคิวทันที' ?>
            <?php else: ?>
              สามารถดูเมนูเครื่องดื่มล่วงหน้าได้ ระบบจะเปิดรับออเดอร์ออนไลน์ทันทีเมื่อร้านเปิดให้บริการ
            <?php endif; ?>
          </p>
          <div class="store-hero-status mt-3">
            <?php if (!$shopOpen): ?>
              <div class="store-closed-meta-row d-flex align-items-center gap-2 flex-wrap">
                <span class="store-closed-badge"><i class="bi bi-clock-history me-1" aria-hidden="true"></i> <?= h($shopStatus['badge_text']) ?></span>
                <span class="store-hours-chip"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>เวลาทำการ <?= h($shopStatus['hours_label']) ?></span>
              </div>
              <div class="store-closed-notice-strip">
                <i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i>
                <span><?= h($shopStatus['closed_message']) ?></span>
              </div>
            <?php else: ?>
              <div class="store-live-pill">
                <span class="shop-open-dot" aria-hidden="true"></span>
                <span class="store-open-text">เปิดให้บริการ</span>
                <span class="store-prep-text">· <?= h($shopStatus['hours_label']) ?> · ชงสด ~<?= (int)($settings['prep_time_min'] ?? 5) ?> นาที</span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Bespoke Brand Iced Coffee Vector Illustration -->
        <div class="store-hero-art" aria-hidden="true">
          <svg width="132" height="132" viewBox="0 0 132 132" fill="none" xmlns="http://www.w3.org/2000/svg">
            <!-- Soft circular emblem plate -->
            <circle class="hero-cup-plate" cx="66" cy="68" r="52" fill="#2e2420" stroke="#fc642d" stroke-opacity="0.45" stroke-width="1.5"/>
            <!-- Rising aroma lines -->
            <path class="hero-steam-1" d="M52 24 C49 18, 55 13, 52 7" stroke="#ffb89e" stroke-width="2" stroke-linecap="round"/>
            <path class="hero-steam-2" d="M82 26 C85 20, 79 15, 82 9" stroke="#fc642d" stroke-width="2" stroke-linecap="round"/>
            <!-- Straw -->
            <path d="M74 16 L67 44" stroke="#fc642d" stroke-width="4.5" stroke-linecap="round"/>
            <!-- Domed café lid -->
            <path class="hero-cup-lid" d="M40 48 C40 33, 92 33, 92 48 Z" fill="#fff5f0" fill-opacity="0.14" stroke="#ffe6dc" stroke-width="2"/>
            <rect x="36" y="46" width="60" height="7" rx="3.5" fill="#fff5f0" stroke="#cc3c0a" stroke-width="1.5"/>
            <!-- Tapered cup body -->
            <path class="hero-cup-body" d="M41 53 L48 106 C48.5 110, 51.5 112, 55 112 L77 112 C80.5 112, 83.5 110, 84 106 L91 53 Z" fill="#fff5f0"/>
            <!-- Layered espresso & coral crema waves inside cup -->
            <path d="M43.2 70 C52 65, 62 75, 72 69 C80 65, 85 68, 88.8 70 L84 106 C83.5 110, 80.5 112, 77 112 L55 112 C51.5 112, 48.5 110, 48 106 Z" fill="#cc3c0a"/>
            <path d="M44.8 84 C54 79, 64 88, 76 82 C82 79, 85.5 81, 87.2 83 L84 106 C83.5 110, 80.5 112, 77 112 L55 112 C51.5 112, 48.5 110, 48 106 Z" fill="#992804"/>
            <!-- Ice cubes -->
            <rect x="51" y="57" width="12" height="12" rx="3" transform="rotate(-10 51 57)" fill="#ffe6dc" stroke="#fc642d" stroke-width="1.3"/>
            <rect x="67" y="56" width="12" height="12" rx="3" transform="rotate(12 67 56)" fill="#ffffff" stroke="#fc642d" stroke-width="1.3"/>
            <!-- Brand coral cup sleeve badge -->
            <circle cx="66" cy="87" r="9.5" fill="#221b18" stroke="#ffb89e" stroke-width="1.5"/>
            <path d="M62.5 87.5 C64 83.5, 68 83.5, 69.5 87.5 C68 91.5, 64 91.5, 62.5 87.5 Z" fill="#fc642d"/>
            <!-- Small floating coffee bean & sparkle accents -->
            <ellipse cx="24" cy="54" rx="5.5" ry="3.8" transform="rotate(-32 24 54)" fill="#fc642d"/>
            <path d="M21 56 C23.5 54, 24.5 53, 27 52" stroke="#221b18" stroke-width="1.2" stroke-linecap="round"/>
            <path d="M108 42 L110 47 L115 49 L110 51 L108 56 L106 51 L101 49 L106 47 Z" fill="#ffb89e"/>
            <circle cx="107" cy="88" r="3" fill="#fc642d"/>
          </svg>
        </div>
      </div>
    </section>

    <section class="toolbar-card sticky-filter-bar" aria-label="ค้นหาและกรองเมนูเครื่องดื่ม">
      <div class="filter-toolbar">
        <div class="search-box">
          <i class="bi bi-search" style="color:var(--o1)" aria-hidden="true"></i>
          <label for="searchInput" class="visually-hidden">ค้นหาชื่อเมนู หรือหมวดหมู่เครื่องดื่ม</label>
          <input id="searchInput" type="search" placeholder="ค้นหาเมนู เช่น ลาเต้, ชาเย็น...">
          <button type="button" id="menuSearchClearBtn" class="search-clear-btn d-none" aria-label="ล้างคำค้นหา" title="ล้างคำค้นหา">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <div class="cat-scroll-wrap" id="catScrollWrap">
          <div class="cat-scroll" id="catBar" role="group" aria-label="กรองตามหมวดหมู่เครื่องดื่ม">
            <button type="button" class="cat-pill active" data-cat="all" aria-pressed="true">ทั้งหมด <span class="cat-pill-count">(<?= count($products) ?>)</span></button>
            <?php foreach ($categories as $cat): ?>
              <button type="button" class="cat-pill" data-cat="<?= h($cat) ?>" aria-pressed="false">
                <?= h($cat) ?> <span class="cat-pill-count">(<?= count($groupedProducts[$cat]) ?>)</span>
              </button>
            <?php endforeach; ?>
          </div>
          <button type="button" class="cat-scroll-hint-btn d-lg-none" id="catScrollNextBtn" aria-label="เลื่อนดูหมวดหมู่เพิ่มเติม" title="เลื่อนดูหมวดหมู่เพิ่มเติม">
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </div>
    </section>

    <section aria-labelledby="menuSectionHeading" id="menuGrid">
      <h2 id="menuSectionHeading" class="visually-hidden">รายการเมนูเครื่องดื่ม</h2>

      <?php $cardIdx = 0; foreach ($groupedProducts as $catName => $catProducts): ?>
        <div class="menu-cat-section" data-cat-section="<?= h($catName) ?>">
          <div class="menu-cat-header">
            <h3 class="menu-cat-title"><?= h($catName) ?></h3>
            <span class="menu-cat-count"><?= count($catProducts) ?> รายการ</span>
          </div>
          <div class="row g-3">
            <?php foreach ($catProducts as $p):
              $inStock = (int)$p['stock'] > 0;
              $canOrder = $shopOpen && $inStock;
              $hasImg = !empty($p['image']) && file_exists(__DIR__ . '/' . $p['image']);
              $imgAttrs = ['loading' => $cardIdx < 4 ? 'eager' : 'lazy'];
              if ($cardIdx < 4) {
                  $imgAttrs['fetchpriority'] = 'high';
              }
              $modalImg = '';
              if ($hasImg) {
                  $webpCand = preg_replace('/\.(jpe?g|png)$/i', '.webp', $p['image']);
                  $modalImg = ($webpCand !== $p['image'] && is_file(__DIR__ . '/' . $webpCand)) ? $webpCand : $p['image'];
              }
              $cardIdx++;
            ?>
              <div class="col-12 col-md-6 col-xl-4 menu-col"
                data-cat="<?= h($p['category']) ?>"
                data-name="<?= h(mb_strtolower($p['name'] . ' ' . $p['description'] . ' ' . $p['category'])) ?>">
                <div class="menu-card <?= $inStock ? '' : 'out-of-stock' ?>">
                  <div class="menu-thumb">
                    <?php if ($hasImg): ?>
                      <?= render_picture($p['image'], $p['name'], 86, 86, $imgAttrs) ?>
                    <?php else: ?>
                      <i class="bi bi-cup-straw" aria-hidden="true"></i>
                    <?php endif; ?>
                  </div>
                  <div class="menu-info">
                    <h4 class="menu-title mt-0"><?= h($p['name']) ?></h4>
                    <p class="menu-desc"><?= h($p['description'] ?: 'ชงสดใหม่แก้วต่อแก้ว เลือกระดับความหวานได้') ?></p>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                      <span class="menu-price">฿<?= baht_int($p['price']) ?></span>
                      <span class="menu-cart-badge d-none" data-cart-badge="<?= (int)$p['id'] ?>"></span>
                      <?php if (!$inStock): ?>
                        <span class="badge bg-secondary">สินค้าหมด</span>
                      <?php elseif ((int)$p['stock'] <= (int)$p['low_stock_threshold']): ?>
                        <span class="badge bg-warning text-dark">เหลือ <?= (int)$p['stock'] ?> แก้ว</span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <button type="button"
                    class="btn-add-circle add-btn"
                    <?= $canOrder ? '' : 'disabled' ?>
                    data-id="<?= (int)$p['id'] ?>"
                    data-name="<?= h($p['name']) ?>"
                    data-desc="<?= h($p['description'] ?: $p['category']) ?>"
                    data-img="<?= h($modalImg) ?>"
                    data-price="<?= (float)$p['price'] ?>"
                    data-stock="<?= (int)$p['stock'] ?>"
                    data-sweet="<?= h($p['sweetness_options'] ?: '0%,25%,50%,75%,100%') ?>"
                    aria-label="เพิ่ม <?= h($p['name']) ?> ราคา <?= baht_int($p['price']) ?> บาท ลงตะกร้า"
                    title="เลือกรายการนี้">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <div id="emptyMenu" class="surface-card text-center text-muted p-5 d-none mt-3" role="status" aria-live="polite">
        <i class="bi bi-search fs-2 d-block mb-2" style="color:var(--o1)" aria-hidden="true"></i>
        <div class="fw-semibold text-dark">ไม่พบรายการเครื่องดื่มที่ค้นหา</div>
        <div class="small mb-3">กรุณาลองเปลี่ยนคำค้นหาหรือเลือกหมวดหมู่อื่น</div>
        <button type="button" id="resetFilterBtn" class="btn btn-sm btn-outline-o px-3">
          <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i> ดูเมนูทั้งหมด
        </button>
      </div>
    </section>
  </div>

  <!-- Right Workspace: Sticky Live Order Tray (Desktop) / Slide-Up Checkout Sheet (Mobile) -->
  <div class="order-tray-backdrop" id="orderTrayBackdrop"></div>
  <aside class="order-tray-panel" id="orderTrayPanel" aria-label="สรุปรายการสั่งซื้อและชำระเงิน">
    <div class="order-tray-head">
      <div class="d-flex align-items-center gap-2 min-width-0">
        <i class="bi bi-bag-check-fill fs-5 text-white" aria-hidden="true"></i>
        <h2 class="h6 fw-bold mb-0 text-white">ออเดอร์ของคุณ</h2>
        <span class="order-tray-cup-pill" id="modalCupCount">0</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn-clear-cart d-none" id="clearCartBtn"><i class="bi bi-trash3" aria-hidden="true"></i> ล้างรายการ</button>
        <button type="button" class="order-tray-close-btn" id="closeOrderTrayBtn" aria-label="ปิดหน้าต่างตะกร้า">
          <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
      </div>
    </div>

    <div class="order-tray-body is-empty" id="orderTrayBody">
      <div id="cartItemsList" class="order-tray-items" aria-live="polite"></div>
    </div>

    <div class="order-tray-foot">
      <div class="order-tray-summary">
        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-bold text-dark">ยอดรวมสุทธิ</span>
          <span class="price fs-4">฿<span id="modalTotal">0</span></span>
        </div>
        <div class="small text-muted mt-1" style="font-size:.8rem">
          <i class="bi bi-qr-code me-1" aria-hidden="true"></i>ระบบจะสุ่มเพิ่มเศษสตางค์ 0.01–0.99 บาทตอนสร้าง QR เพื่อยืนยันยอดอัตโนมัติ
        </div>
      </div>

      <?php if (!$member): ?>
        <div class="order-tray-member-hint">
          <span><i class="bi bi-person-circle me-1" style="color:var(--o1)" aria-hidden="true"></i> สมาชิกเก็บประวัติออเดอร์อัตโนมัติ</span>
          <a href="login.php?next=checkout" class="fw-semibold text-decoration-none" style="color:var(--o-dark)">เข้าสู่ระบบ</a>
        </div>
      <?php endif; ?>

      <div class="row g-2 mb-2">
        <div class="col-6">
          <label for="custName" class="form-label small fw-semibold mb-1">ชื่อผู้รับ</label>
          <input id="custName" autocomplete="name" class="form-control form-control-sm" placeholder="ชื่อเล่น / ชื่อผู้รับ"
            value="<?= h($member['full_name'] ?? $member['username'] ?? '') ?>">
        </div>
        <div class="col-6">
          <label for="custPhone" class="form-label small fw-semibold mb-1">เบอร์โทร</label>
          <input id="custPhone" type="tel" autocomplete="tel" data-digits-only="1" inputmode="numeric" pattern="[0-9]*" maxlength="10" class="form-control form-control-sm" placeholder="0812345678"
            value="<?= h($member['phone'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label for="custNote" class="form-label small fw-semibold mb-1">หมายเหตุถึงบาริสต้า</label>
          <div class="note-quick-checks mb-2" role="group" aria-label="ตัวเลือกเพิ่มเติมยอดนิยม">
            <label class="note-check-chip" for="noteOptSeparateIce">
              <input class="form-check-input note-opt-chk m-0" type="checkbox" id="noteOptSeparateIce" value="แยกน้ำแข็ง">
              <span>แยกน้ำแข็ง</span>
            </label>
            <label class="note-check-chip" for="noteOptNoStraw">
              <input class="form-check-input note-opt-chk m-0" type="checkbox" id="noteOptNoStraw" value="ไม่รับหลอด">
              <span>ไม่รับหลอด</span>
            </label>
          </div>
          <input id="custNote" class="form-control form-control-sm" placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)...">
        </div>
      </div>

      <div id="cartErr" class="text-danger small mb-2 fw-semibold" role="alert" aria-live="assertive"></div>
      <?php if (!$shopOpen): ?>
        <div class="small text-danger bg-danger bg-opacity-10 rounded-3 px-3 py-2 mb-2 fw-medium">
          <i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= h($shopStatus['closed_message']) ?>
        </div>
        <button type="button" id="checkoutBtn" class="btn btn-secondary w-100 py-2" disabled aria-disabled="true">
          <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> ปิดรับออเดอร์ชั่วคราว
        </button>
      <?php else: ?>
        <button type="button" id="checkoutBtn" class="btn btn-o w-100 py-2">
          <i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i> สั่งซื้อและชำระผ่าน QR PromptPay
        </button>
      <?php endif; ?>
    </div>
  </aside>
</div>

<!-- Floating Cart Summary Bar (Mobile Bottom Bar / Desktop Compact Bottom-Right Pill) -->
<div class="cart-float-wrap" id="cartFloatWrap" aria-hidden="true">
  <button type="button" class="cart-float-bar" id="cartFloatBtn" aria-controls="orderTrayPanel" aria-label="เปิดตะกร้าคำสั่งซื้อ">
    <span class="d-flex align-items-center gap-3">
      <span class="cart-count-pill" id="cartCountBadge">0</span>
      <span>
        <span class="d-block fw-semibold lh-sm">ดูออเดอร์<span id="cartCount" class="visually-hidden">0</span></span>
        <span class="d-block small" style="font-size:.78rem;color:#ffe6dc">แตะเพื่อตรวจสอบและชำระเงิน</span>
      </span>
    </span>
    <span class="fw-bold fs-5 d-flex align-items-center gap-2">
      <span>฿<span id="cartTotal">0</span></span>
      <i class="bi bi-arrow-up-short fs-4" aria-hidden="true"></i>
    </span>
  </button>
</div>

<!-- Sweetness Selection Modal -->
<div class="modal fade" id="sweetModal" tabindex="-1" aria-labelledby="sweetModalTitle">
  <div class="modal-dialog modal-dialog-centered" style="max-width:440px">
    <div class="modal-content border-0 shadow-lg" style="border-radius:16px">
      <div class="modal-header border-bottom px-4 py-3">
        <h2 class="modal-title h6 fw-bold" id="sweetModalTitle">เลือกระดับความหวานและจำนวน</h2>
        <button type="button" class="btn-close modal-close-btn" data-bs-dismiss="modal" aria-label="ปิด"></button>
      </div>
      <div class="modal-body p-4">
        <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
          <div class="menu-thumb" style="width:68px;height:68px;border-radius:12px" id="swThumbWrap">
            <i class="bi bi-cup-straw" aria-hidden="true"></i>
          </div>
          <div>
            <h3 class="h5 fw-bold mb-1" id="swName">ชื่อเมนู</h3>
            <div class="small text-muted mb-1" id="swDesc"></div>
            <div class="price fs-5" id="swPrice">฿25</div>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-semibold small text-secondary">ระดับความหวาน</span>
          <span class="sw-size-badge">ขนาดมาตรฐาน</span>
        </div>
        <div class="sw-options-grid mb-2" id="swOptions" role="group" aria-label="เลือกระดับความหวาน"></div>
        <div id="swTierDesc" class="small text-muted mb-3"></div>

        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border mb-2" style="background:var(--o-soft);border-color:var(--o-border)!important">
          <div>
            <div class="fw-semibold">จำนวนที่ต้องการสั่ง</div>
            <div class="small text-muted" id="swStockHint" aria-live="polite"></div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-o btn-touch p-0 fs-5" id="swMinus" aria-label="ลดจำนวน">−</button>
            <b class="fs-5 px-2 text-center" style="min-width:2.2rem" id="swQty" aria-live="polite">1</b>
            <button type="button" class="btn btn-outline-o btn-touch p-0 fs-5" id="swPlus" aria-label="เพิ่มจำนวน">+</button>
          </div>
        </div>
        <div id="swModalErr" class="small text-danger fw-medium mb-3" role="alert" aria-live="assertive"></div>

        <button type="button" id="swConfirm" class="btn btn-o w-100 py-2 fs-6">
          <i class="bi bi-bag-plus me-1" aria-hidden="true"></i> เพิ่มลงออเดอร์ · ฿<span id="swSubtotal">25</span>
        </button>
      </div>
    </div>
  </div>
</div>

<?php site_footer(); ?>
