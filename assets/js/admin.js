// Back Office Bundle: Sidebar, Notifications, Dashboard Charts, Orders Slip Modal, Products Form
(() => {
  const SIDEBAR_PREF_KEY = 'dekcom_sidebar_collapsed';
  const DESKTOP_BP = 992;
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const toggleIcon = document.getElementById('sidebarToggleIcon');
  const sidebarEl = document.getElementById('adminSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const closeBtn = document.getElementById('sidebarCloseMobileBtn');

  function isDesktopViewport() {
    return window.innerWidth >= DESKTOP_BP;
  }

  function applyStoredDesktopSidebar() {
    try {
      document.body.classList.remove('sidebar-open', 'sidebar-mobile-open');
      if (isDesktopViewport() && localStorage.getItem(SIDEBAR_PREF_KEY) === '1') {
        document.body.classList.add('sidebar-collapsed');
      } else if (!isDesktopViewport()) {
        document.body.classList.remove('sidebar-collapsed');
      }
    } catch (_) {}
  }

  function syncSidebarUI() {
    const desktop = isDesktopViewport();
    const isExpanded = desktop
      ? !document.body.classList.contains('sidebar-collapsed')
      : document.body.classList.contains('sidebar-open');

    if (toggleIcon) {
      toggleIcon.className = !desktop && isExpanded ? 'bi bi-x-lg' : 'bi bi-list';
    }
    if (toggleBtn) {
      const label = isExpanded ? 'ซ่อนแถบเมนูด้านซ้าย' : 'เปิดแถบเมนูด้านซ้าย';
      toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
      toggleBtn.setAttribute('aria-label', label);
      toggleBtn.setAttribute('title', label);
      toggleBtn.classList.toggle('is-collapsed', desktop && !isExpanded);
    }
    if (sidebarEl) {
      if (!isExpanded) {
        sidebarEl.setAttribute('inert', '');
      } else {
        sidebarEl.removeAttribute('inert');
      }
    }
  }

  function closeMobileSidebar() {
    if (document.body.classList.contains('sidebar-open')) {
      document.body.classList.remove('sidebar-open');
      syncSidebarUI();
    }
  }

  applyStoredDesktopSidebar();

  toggleBtn?.addEventListener('click', () => {
    if (isDesktopViewport()) {
      const collapsed = document.body.classList.toggle('sidebar-collapsed');
      try {
        localStorage.setItem(SIDEBAR_PREF_KEY, collapsed ? '1' : '0');
      } catch (_) {}
      syncSidebarUI();
      setTimeout(() => window.dispatchEvent(new Event('resize')), 270);
    } else {
      document.body.classList.toggle('sidebar-open');
      syncSidebarUI();
    }
  });

  backdrop?.addEventListener('click', closeMobileSidebar);
  closeBtn?.addEventListener('click', closeMobileSidebar);

  document.querySelectorAll('#adminSidebar .sidebar-link').forEach((link) => {
    link.addEventListener('click', () => {
      if (!isDesktopViewport()) {
        closeMobileSidebar();
      }
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
      closeMobileSidebar();
      toggleBtn?.focus();
    }
  });

  window.addEventListener('resize', () => {
    if (isDesktopViewport()) {
      document.body.classList.remove('sidebar-open');
      try {
        document.body.classList.toggle('sidebar-collapsed', localStorage.getItem(SIDEBAR_PREF_KEY) === '1');
      } catch (_) {}
    } else {
      document.body.classList.remove('sidebar-collapsed');
    }
    syncSidebarUI();
  });

  syncSidebarUI();

  // Real-time Role-Aware Notifications & Bell Shake Controller
  const SEEN_KEY = 'dekcom_last_notif_id';
  let lastSeenId = parseInt(sessionStorage.getItem(SEEN_KEY) || '0', 10) || 0;
  let prevQueueCount = -1;
  let firstFetch = lastSeenId === 0;
  let currentUnreadCount = 0;
  let currentLowStockCount = 0;
  let markReadInFlight = false;
  const bellBtn = document.getElementById('notifBellBtn');
  const badge = document.getElementById('notifCountBadge');
  const list = document.getElementById('notifList');
  const toastContainer = document.getElementById('toastContainer');
  const markReadBtn = document.getElementById('markReadBtn');

  function syncMarkReadBtn() {
    if (!markReadBtn) return;
    const hasUnread = currentUnreadCount > 0;
    markReadBtn.disabled = !hasUnread;
    markReadBtn.textContent = hasUnread ? 'อ่านทั้งหมด' : 'อ่านครบแล้ว';
    markReadBtn.style.opacity = hasUnread ? '1' : '0.5';
  }

  function updateBellBadge(count) {
    if (!badge) return;
    const safe = Math.max(0, Number(count) || 0);
    badge.textContent = safe;
    badge.classList.toggle('d-none', safe === 0);
    syncMarkReadBtn();
  }

  function escapeNotifHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function ringBell() {
    if (!bellBtn) return;
    bellBtn.classList.remove('is-ringing');
    void bellBtn.offsetWidth;
    bellBtn.classList.add('is-ringing');
    setTimeout(() => bellBtn.classList.remove('is-ringing'), 1700);
  }

  function clearUnreadInDom(onlyId = 0) {
    if (!list) return;
    const selector = onlyId > 0
      ? `.notif-item[data-notif-id="${onlyId}"].is-unread`
      : '.notif-item.is-unread';
    list.querySelectorAll(selector).forEach((el) => {
      el.classList.remove('is-unread');
      el.setAttribute('data-is-read', '1');
      el.querySelector('.notif-unread-dot')?.remove();
    });
  }

  async function markNotifsRead(onlyId = 0, useKeepalive = false) {
    if (onlyId === 0 && currentUnreadCount === 0) return;
    if (onlyId === 0 && markReadInFlight) return;
    if (onlyId === 0) markReadInFlight = true;

    clearUnreadInDom(onlyId);
    if (onlyId > 0) {
      currentUnreadCount = Math.max(0, currentUnreadCount - 1);
    } else {
      currentUnreadCount = 0;
    }
    updateBellBadge(currentUnreadCount + currentLowStockCount);

    const body = onlyId > 0 ? `action=mark_read&id=${encodeURIComponent(onlyId)}` : 'action=mark_read';
    try {
      const res = await fetch('api_notifications.php', {
        method: 'POST',
        body,
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        keepalive: useKeepalive,
        credentials: 'same-origin',
      });
      if (res.ok) {
        const data = await res.json();
        if (typeof data.unread_count === 'number') {
          currentUnreadCount = data.unread_count;
        }
        if (typeof data.badge_count === 'number') {
          updateBellBadge(data.badge_count);
        }
      }
    } catch (_) {
    } finally {
      if (onlyId === 0) markReadInFlight = false;
    }
  }

  function showToast(item) {
    if (!toastContainer) return;
    const isSlip = item.notif_type === 'slip_uploaded';
    const el = document.createElement('div');
    el.className = 'toast show border shadow-lg mb-2';
    el.style.borderRadius = '12px';
    el.innerHTML = `
      <div class="toast-header text-white" style="border-radius:12px 12px 0 0;background:${isSlip ? 'var(--thaiqr-navy)' : 'var(--color-primary)'}">
        <strong class="me-auto">${escapeNotifHtml(item.title)}</strong>
        <button type="button" class="btn-close btn-close-white" aria-label="ปิดการแจ้งเตือน" onclick="this.closest('.toast').remove()"></button>
      </div>
      <div class="toast-body bg-white" style="border-radius:0 0 12px 12px">
        <div class="small mb-2">${escapeNotifHtml(item.message)}</div>
        <a href="orders.php?code=${encodeURIComponent(item.order_code)}" class="btn btn-sm btn-o">ตรวจสอบออเดอร์ #${escapeNotifHtml(item.order_code)}</a>
      </div>`;
    toastContainer.appendChild(el);
    setTimeout(() => el.remove(), 14000);
  }

  async function fetchNotifs() {
    if (!badge || !list || markReadInFlight) return;
    try {
      const res = await fetch('api_notifications.php?_=' + Date.now(), { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      currentUnreadCount = Number(data.unread_count || 0);
      currentLowStockCount = data.role === 'admin' ? Number(data.low_stock_count || 0) : 0;
      const badgeCount = typeof data.badge_count === 'number' ? data.badge_count : currentUnreadCount;
      const queueCount = Number(data.queue_count || 0);
      const problemCount = Number(data.problem_count || 0);
      const lowStockAll = Number(data.low_stock_count || 0);
      updateBellBadge(badgeCount);

      // Sync Sidebar Live Badges (Orders Queue + Low Stock)
      const sbOrders = document.getElementById('sidebarOrdersBadge');
      if (sbOrders) {
        const ordCnt = queueCount + problemCount;
        sbOrders.textContent = ordCnt;
        sbOrders.classList.toggle('d-none', ordCnt === 0);
      }
      const sbProducts = document.getElementById('sidebarProductsBadge');
      if (sbProducts) {
        sbProducts.textContent = lowStockAll;
        sbProducts.classList.toggle('d-none', lowStockAll === 0);
      }

      let htmlParts = [];
      const lowStock = data.low_stock_items || [];
      if (data.role === 'admin' && lowStock.length > 0) {
        const names = lowStock.map((x) => `${escapeNotifHtml(x.name)} (${x.stock})`).join(', ');
        htmlParts.push(`
          <a href="index.php?stock_view=low" class="notif-item is-stock-alert">
            <span class="notif-item-icon is-stock" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></span>
            <div class="notif-item-body">
              <div class="notif-item-head">
                <span class="notif-item-title text-danger">สินค้าใกล้หมดสต๊อก (${data.low_stock_count} เมนู)</span>
              </div>
              <div class="notif-item-msg text-dark">${names}</div>
            </div>
          </a>`);
      }

      const items = data.items || [];
      if (items.length === 0 && htmlParts.length === 0) {
        list.innerHTML = `
          <div class="notif-empty-state">
            <i class="bi bi-bell-slash" aria-hidden="true"></i>
            <div>ยังไม่มีการแจ้งเตือนใหม่สำหรับวันนี้</div>
          </div>`;
      } else {
        htmlParts.push(items.map((n) => {
          const isUnread = Number(n.is_read) === 0;
          const isSlip = n.notif_type === 'slip_uploaded';
          const iconCls = isSlip ? 'is-slip' : 'is-paid';
          const iconBi = isSlip ? 'bi-receipt' : 'bi-check-circle-fill';
          const relTime = escapeNotifHtml(n.time_relative || n.created_at);
          const thaiTime = escapeNotifHtml(n.time_thai || n.created_at);
          const targetHref = n.order_code ? `orders.php?code=${encodeURIComponent(n.order_code)}` : 'orders.php';
          return `
            <a href="${targetHref}"
               class="notif-item ${isUnread ? 'is-unread' : ''}"
               data-notif-id="${Number(n.id)}"
               data-is-read="${isUnread ? '0' : '1'}">
              <span class="notif-item-icon ${iconCls}" aria-hidden="true"><i class="bi ${iconBi}"></i></span>
              <div class="notif-item-body">
                <div class="notif-item-head">
                  <span class="notif-item-title">${escapeNotifHtml(n.title)}</span>
                  ${isUnread ? '<span class="notif-unread-dot" aria-label="ยังไม่ได้อ่าน"></span>' : ''}
                </div>
                <div class="notif-item-msg">${escapeNotifHtml(n.message)}</div>
                <div class="notif-item-time" title="${thaiTime}">
                  <i class="bi bi-clock me-1" aria-hidden="true"></i>${relTime}
                </div>
              </div>
            </a>`;
        }).join(''));
        list.innerHTML = htmlParts.join('');
      }

      const hasNewNotif = !firstFetch && items.length > 0 && parseInt(items[0].id, 10) > lastSeenId && Number(items[0].is_read) === 0;
      const hasNewQueue = prevQueueCount >= 0 && queueCount > prevQueueCount;
      if (hasNewNotif || hasNewQueue) {
        ringBell();
        window.playAlertChime?.(880, 1174.66, 0.14, 0.4);
        if (hasNewNotif) {
          showToast(items[0]);
        }
      }
      prevQueueCount = queueCount;
      if (items.length > 0) {
        lastSeenId = Math.max(lastSeenId, parseInt(items[0].id, 10));
        sessionStorage.setItem(SEEN_KEY, String(lastSeenId));
      }
      firstFetch = false;
    } catch (_) {}
  }

  // Click on any individual notification item: mark as read immediately and navigate
  list?.addEventListener('click', (ev) => {
    const itemEl = ev.target.closest('.notif-item[data-notif-id]');
    if (!itemEl) return;
    const notifId = parseInt(itemEl.getAttribute('data-notif-id') || '0', 10);
    const isRead = itemEl.getAttribute('data-is-read') === '1';
    if (notifId > 0 && !isRead) {
      markNotifsRead(notifId, true);
    }
  });

  // Auto-mark viewed notifications as read when closing the dropdown
  bellBtn?.closest('.dropdown')?.addEventListener('hidden.bs.dropdown', () => {
    if (currentUnreadCount > 0) {
      markNotifsRead(0, false);
    }
  });

  // Live Order Search (Desktop & Collapsible Mobile Drawer)
  function bindLiveOrderSearch(inputId, resultsId) {
    const input = document.getElementById(inputId);
    const box = document.getElementById(resultsId);
    if (!input || !box) return;
    let timer = null;
    const statusTh = {
      paid: { txt: 'ชำระแล้ว', cls: 'bg-success' },
      pending: { txt: 'รอโอน', cls: 'bg-warning text-dark' },
      late: { txt: 'โอนช้า', cls: 'bg-info text-dark' },
      expired: { txt: 'หมดเวลา', cls: 'bg-secondary' },
      cancelled: { txt: 'ยกเลิกแล้ว', cls: 'bg-danger bg-opacity-10 text-danger' },
    };

    const runSearch = async (q) => {
      if (!q) {
        box.classList.add('d-none');
        box.innerHTML = '';
        return;
      }
      try {
        const res = await fetch('api_notifications.php?action=search&q=' + encodeURIComponent(q), { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        const rows = data.results || [];
        if (rows.length === 0) {
          box.innerHTML = '<div class="small text-muted text-center py-3">ไม่พบออเดอร์ที่ตรงกับคำค้นหา</div>';
        } else {
          box.innerHTML = rows.map((r) => {
            const st = statusTh[r.status] || { txt: r.status, cls: 'bg-secondary' };
            return `
              <a href="orders.php?code=${encodeURIComponent(r.code)}" class="topbar-search-item" role="option">
                <div class="min-width-0">
                  <div class="small fw-bold" style="color:var(--o1)">#${r.code} <span class="text-dark fw-semibold">${r.customer_name}</span></div>
                  <div class="text-muted text-truncate" style="font-size:.74rem;max-width:190px">${r.items_text || '-'}</div>
                </div>
                <div class="text-end flex-shrink-0">
                  <div class="small fw-bold">฿${r.pay_amount}</div>
                  <span class="badge ${st.cls} rounded-pill" style="font-size:.66rem">${st.txt}</span>
                </div>
              </a>`;
          }).join('');
        }
        box.classList.remove('d-none');
      } catch (_) {}
    };

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      timer = setTimeout(() => runSearch(q), 200);
    });
    input.addEventListener('focus', () => {
      if (input.value.trim() !== '' && box.innerHTML.trim() !== '') {
        box.classList.remove('d-none');
      }
    });
    document.addEventListener('click', (ev) => {
      if (!input.contains(ev.target) && !box.contains(ev.target)) {
        box.classList.add('d-none');
      }
    });
  }

  bindLiveOrderSearch('adminTopSearchInput', 'topSearchResults');
  bindLiveOrderSearch('mobileTopSearchInput', 'mobileSearchResults');

  const mobileSearchBtn = document.getElementById('mobileTopSearchBtn');
  const mobileSearchDrawer = document.getElementById('mobileSearchDrawer');
  const mobileSearchClose = document.getElementById('mobileTopSearchClose');
  const mobileSearchInput = document.getElementById('mobileTopSearchInput');

  mobileSearchBtn?.addEventListener('click', () => {
    if (!mobileSearchDrawer) return;
    const isHidden = mobileSearchDrawer.classList.toggle('d-none');
    mobileSearchBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    if (!isHidden) {
      mobileSearchInput?.focus();
    }
  });
  mobileSearchClose?.addEventListener('click', () => {
    mobileSearchDrawer?.classList.add('d-none');
    mobileSearchBtn?.setAttribute('aria-expanded', 'false');
    mobileSearchBtn?.focus();
  });

  markReadBtn?.addEventListener('click', async (ev) => {
    ev.preventDefault();
    ev.stopPropagation();
    await markNotifsRead(0, false);
  });

  if (badge && list) {
    fetchNotifs();
    setInterval(fetchNotifs, 4500);
  }

  // Dashboard Charts (includes/modules/dashboard.php)
  const dashEl = document.getElementById('dashboardData');
  if (dashEl && window.Chart) {
    const DATA = JSON.parse(dashEl.textContent || '{}');
    const wData = DATA.weekly || [];
    const mData = DATA.monthly || [];
    const weeklyCanvas = document.getElementById('weeklyChart');
    const monthlyCanvas = document.getElementById('monthlyChart');

    const chartFont = { family: "'IBM Plex Sans Thai', -apple-system, sans-serif", size: 12 };
    const formatBahtTick = (v) => '฿' + Number(v || 0).toLocaleString('th-TH');
    const getChartPalette = () => {
      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      return {
        tick: isDark ? '#a89f99' : '#6b5f5a',
        grid: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(245, 213, 198, 0.45)',
        tipBg: isDark ? '#2a231f' : '#1c1715',
        tipBorder: isDark ? '#4a3f39' : 'transparent',
        lineColor: isDark ? '#f97316' : '#cc3c0a',
        pointBorder: isDark ? '#1e1916' : '#ffffff',
      };
    };

    const makeChartOptions = (sourceArr) => {
      const pal = getChartPalette();
      return {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: pal.tipBg,
            borderColor: pal.tipBorder,
            borderWidth: 1,
            titleColor: '#f5f0ec',
            bodyColor: '#f5f0ec',
            titleFont: { ...chartFont, weight: '700' },
            bodyFont: chartFont,
            padding: 10,
            cornerRadius: 10,
            callbacks: {
              label: (ctx) => {
                const rev = Number(ctx.parsed.y || 0).toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                const cups = Number(sourceArr[ctx.dataIndex]?.cups || 0).toLocaleString('th-TH');
                return [` ยอดขาย: ฿${rev}`, ` จำนวนที่ขายได้: ${cups} แก้ว`];
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { font: chartFont, color: pal.tick },
          },
          y: {
            beginAtZero: true,
            grid: { color: pal.grid },
            ticks: { font: chartFont, color: pal.tick, callback: formatBahtTick },
          },
        },
      };
    };

    const chartInstances = [];
    const initPal = getChartPalette();

    if (weeklyCanvas) {
      chartInstances.push(new Chart(weeklyCanvas, {
        type: 'bar',
        data: {
          labels: wData.map((x) => x.label),
          datasets: [{
            label: 'ยอดขาย',
            data: wData.map((x) => x.value),
            backgroundColor: '#f97316',
            hoverBackgroundColor: '#ea580c',
            borderRadius: 8,
            maxBarThickness: 36,
          }],
        },
        options: makeChartOptions(wData),
      }));
    }

    if (monthlyCanvas) {
      chartInstances.push(new Chart(monthlyCanvas, {
        type: 'line',
        data: {
          labels: mData.map((x) => x.label),
          datasets: [{
            label: 'ยอดขายรายเดือน',
            data: mData.map((x) => x.value),
            borderColor: initPal.lineColor,
            backgroundColor: 'rgba(249, 115, 22, 0.16)',
            pointBackgroundColor: '#f97316',
            pointBorderColor: initPal.pointBorder,
            pointBorderWidth: 2,
            pointRadius: 4,
            fill: true,
            tension: 0.35,
          }],
        },
        options: makeChartOptions(mData),
      }));
    }

    window.addEventListener('dekcom:themechange', () => {
      const pal = getChartPalette();
      chartInstances.forEach((ch) => {
        if (ch.options.scales?.x?.ticks) ch.options.scales.x.ticks.color = pal.tick;
        if (ch.options.scales?.y?.ticks) ch.options.scales.y.ticks.color = pal.tick;
        if (ch.options.scales?.y?.grid) ch.options.scales.y.grid.color = pal.grid;
        if (ch.options.plugins?.tooltip) {
          ch.options.plugins.tooltip.backgroundColor = pal.tipBg;
          ch.options.plugins.tooltip.borderColor = pal.tipBorder;
        }
        if (ch.config.type === 'line' && ch.data.datasets[0]) {
          ch.data.datasets[0].borderColor = pal.lineColor;
          ch.data.datasets[0].pointBorderColor = pal.pointBorder;
        }
        ch.update('none');
      });
    });
  }

  // Orders Slip Preview Modal (includes/modules/orders.php)
  window.openSlipModal = function(src, code, amt, oid, status) {
    const wrap = document.getElementById('slipPreviewContainer');
    if (wrap) {
      wrap.innerHTML = '';
      if (src) {
        const img = document.createElement('img');
        img.id = 'slipPreviewImg';
        img.src = src;
        img.alt = 'หลักฐานสลิปออเดอร์ #' + code;
        img.className = 'img-fluid rounded-4 border';
        img.style.maxHeight = '420px';
        wrap.appendChild(img);
      }
    }
    const slipCode = document.getElementById('slipCode');
    const slipAmt = document.getElementById('slipAmt');
    if (slipCode) slipCode.textContent = code;
    if (slipAmt) slipAmt.textContent = amt;
    const f = document.getElementById('slipVerifyForm');
    if (f) {
      document.getElementById('slipOrderId').value = oid;
      f.style.display = status === 'paid' ? 'none' : 'flex';
    }
    const slipModalEl = document.getElementById('slipModal');
    if (slipModalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(slipModalEl).show();
    }
  };

  // Backoffice Orders Instant Period Tabs (today / week / month / all)
  const boPeriodTabs = document.getElementById('boPeriodTabs');
  if (boPeriodTabs) {
    const boSummaryEl = document.getElementById('boPeriodSummaryText');
    const boEmptyEl = document.getElementById('boPeriodEmptyState');
    const boEmptyTitle = document.getElementById('boPeriodEmptyTitle');
    const boGrid = document.getElementById('boOrdersGrid');
    const labels = {
      today: { name: 'วันนี้', empty: 'วันนี้ยังไม่มีรายการคำสั่งซื้อ' },
      week: { name: 'สัปดาห์นี้', empty: 'สัปดาห์นี้ยังไม่มีรายการคำสั่งซื้อ' },
      month: { name: 'เดือนนี้', empty: 'เดือนนี้ยังไม่มีรายการคำสั่งซื้อ' },
      all: { name: 'ทั้งหมด', empty: 'ไม่พบรายการคำสั่งซื้อตามเงื่อนไขที่เลือก' },
    };

    const applyBoPeriod = (period) => {
      const cards = document.querySelectorAll('#boOrdersGrid > [data-bo-order]');
      let cnt = 0;
      let paidSum = 0;
      cards.forEach((card) => {
        const show =
          period === 'today' ? card.dataset.today === '1'
          : period === 'week' ? card.dataset.week === '1'
          : period === 'month' ? card.dataset.month === '1'
          : true;
        card.classList.toggle('d-none', !show);
        if (show) {
          cnt++;
          if (card.dataset.paid === '1') {
            paidSum += parseFloat(card.dataset.amount || '0') || 0;
          }
        }
      });
      const meta = labels[period] || labels.all;
      if (boSummaryEl) {
        const fmt = paidSum.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        boSummaryEl.innerHTML = `${meta.name}: ${cnt} ออเดอร์ · ยอดชำระแล้ว <b style="color:var(--o1)">฿${fmt}</b>`;
      }
      if (boEmptyEl) boEmptyEl.classList.toggle('d-none', cnt > 0);
      if (boEmptyTitle) boEmptyTitle.textContent = meta.empty;
      if (boGrid) boGrid.classList.toggle('d-none', cnt === 0);
    };

    boPeriodTabs.querySelectorAll('[data-bo-period]').forEach((btn) => {
      btn.addEventListener('click', () => {
        boPeriodTabs.querySelectorAll('[data-bo-period]').forEach((b) => {
          b.classList.remove('active');
          b.setAttribute('aria-selected', 'false');
        });
        btn.classList.add('active');
        btn.setAttribute('aria-selected', 'true');
        applyBoPeriod(btn.dataset.boPeriod || 'all');
      });
    });
  }

  // Order Receipt Detail Modal (includes/modules/orders.php)
  const odModalEl = document.getElementById('orderDetailModal');
  if (odModalEl && window.bootstrap?.Modal) {
    const odModal = window.bootstrap.Modal.getOrCreateInstance(odModalEl);
    document.querySelectorAll('.order-receipt-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        try {
          const d = JSON.parse(btn.dataset.receipt || '{}');
          const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val || '-'; };
          setTxt('odCode', d.code);
          setTxt('odDate', d.date);
          setTxt('odStatus', `${d.payStatus || ''} · ${d.fulStatus || ''}`);
          setTxt('odCustomer', d.customer);
          setTxt('odPhone', d.phone);
          setTxt('odPayAmt', '฿' + (d.payAmt || '0.00'));
          const ul = document.getElementById('odItemsList');
          if (ul) {
            ul.innerHTML = '';
            (d.items || []).forEach((line) => {
              const li = document.createElement('li');
              li.className = 'py-1 border-bottom d-flex align-items-center gap-2';
              li.innerHTML = `<i class="bi bi-cup-hot-fill" style="color:var(--o1)" aria-hidden="true"></i><span></span>`;
              li.querySelector('span').textContent = line;
              ul.appendChild(li);
            });
          }
          const noteBox = document.getElementById('odNoteBox');
          if (noteBox) {
            if (d.note) {
              noteBox.textContent = 'หมายเหตุ: ' + d.note;
              noteBox.classList.remove('d-none');
            } else {
              noteBox.classList.add('d-none');
            }
          }
          odModal.show();
        } catch (_) {}
      });
    });
  }

  // Products Form & Quick Panel (includes/modules/products.php)
  window.setPrice = function(v) {
    const inp = document.getElementById('pPriceInput');
    const previewPrice = document.getElementById('previewPrice');
    if (inp) inp.value = v;
    if (previewPrice) previewPrice.textContent = '฿' + v;
  };

  document.querySelectorAll('.sw-chk, .sw-chk2').forEach((chk) => {
    chk.addEventListener('change', () => chk.closest('label')?.classList.toggle('active', chk.checked));
  });

  document.getElementById('pNameInput')?.addEventListener('input', (e) => {
    const previewName = document.getElementById('previewName');
    if (previewName) previewName.textContent = e.target.value || 'ชื่อสินค้า';
  });

  document.getElementById('pPriceInput')?.addEventListener('input', (e) => {
    const previewPrice = document.getElementById('previewPrice');
    if (previewPrice) previewPrice.textContent = '฿' + (e.target.value || '0');
  });

  document.getElementById('imgFile')?.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const textEl = document.getElementById('fileChosenText');
    if (textEl) textEl.textContent = 'ไฟล์ที่เลือก: ' + file.name;
    const reader = new FileReader();
    reader.onload = (ev) => {
      const previewImg = document.getElementById('previewImg');
      if (previewImg) {
        const picSource = previewImg.closest('picture')?.querySelector('source');
        if (picSource) picSource.remove();
        previewImg.src = ev.target.result;
      }
    };
    reader.readAsDataURL(file);
  });
})();
