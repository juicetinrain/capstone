<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}
require_once 'db_connect.php';

// Fetch distinct months for filter
$mStmt = $pdo->query("SELECT DISTINCT billing_month FROM billings ORDER BY STR_TO_DATE(CONCAT('01 ', billing_month), '%d %b %Y') ASC");
$available_months = $mStmt->fetchAll(PDO::FETCH_COLUMN);
// Default to most recent month if not specified
$selected_month = $_GET['month'] ?? ($available_months[0] ?? date('M Y'));
if ($selected_month !== 'all' && !in_array($selected_month, $available_months) && !empty($available_months)) {
  $selected_month = $available_months[0];
}

// Compute Stats
$current_month = date('M Y');

if ($selected_month === 'all') {
    // Current month's pending bills
    $pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM billings WHERE billing_month = ? AND status != 'paid'");
    $pendingStmt->execute([$current_month]);
    $pending = $pendingStmt->fetchColumn();

    // Past month's unpaid/pending bills (Overdue)
    $overdueStmt = $pdo->prepare("SELECT COUNT(*) FROM billings WHERE billing_month != ? AND status != 'paid' 
      AND STR_TO_DATE(CONCAT('01 ', billing_month), '%d %b %Y') < STR_TO_DATE(CONCAT('01 ', ?), '%d %b %Y')");
    $overdueStmt->execute([$current_month, $current_month]);
    $overdue = $overdueStmt->fetchColumn();

    // Total Paid
    $paidStmt = $pdo->query("SELECT COUNT(*) FROM billings WHERE status = 'paid'");
    $paid = $paidStmt->fetchColumn();

    $stats = [
        'total_households' => $pdo->query("SELECT COUNT(*) FROM residents")->fetchColumn(),
        'paid' => $paid,
        'pending' => $pending,
        'unpaid' => $overdue
    ];
} else {
    // When a specific month is selected, we follow that month's status
    $statsStmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM residents) AS total_households,
            (SELECT COUNT(*) FROM billings WHERE billing_month = ? AND status = 'paid') AS paid,
            (SELECT COUNT(*) FROM billings WHERE billing_month = ? AND status = 'pending') AS pending,
            (SELECT COUNT(*) FROM billings WHERE billing_month = ? AND status = 'unpaid') AS unpaid
    ");
    $statsStmt->execute([$selected_month, $selected_month, $selected_month]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
}
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BayanTap – Treasurer Portal</title>
  <link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css?v=4">
</head>

<body>

  <!-- ══════════════════════════════════════════
     NAVIGATION BAR
══════════════════════════════════════════ -->
  <nav>
    <div class="nav-inner">

      <!-- Brand -->
      <a class="nav-brand" href="dashboard.php">
        <div class="nav-logo">💧</div>
        <div class="nav-text">
          <h1>BayanTap</h1>
          <p>Marcos Village Water District</p>
        </div>
      </a>

      <!-- Center nav links (desktop) -->
      <div class="nav-links">
        <a class="nav-link active" href="dashboard.php">
          <span class="nl-icon">🏠</span> Dashboard
        </a>
        <a class="nav-link" href="residents.php">
          <span class="nl-icon">👥</span> Residents
        </a>
        <a class="nav-link" href="transaction.php">
          <span class="nl-icon">💳</span> Transactions
        </a>
        <a class="nav-link" href="billings.php">
          <span class="nl-icon">🧾</span> Billing
        </a>
        <a class="nav-link" href="reports.php">
          <span class="nl-icon">📊</span> Reports
        </a>
      </div>

      <!-- Right side -->
      <div class="nav-right">

        <!-- Notification bell -->
        <div style="position:relative;">
          <button class="nav-icon-btn" data-tip="Notifications" onclick="toggleNotif()" id="notifBtn"
            aria-label="Notifications">
            🔔
            <span class="notif-dot" id="notifDot"></span>
          </button>
          <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
              <span>Notifications</span>
              <button onclick="markAllRead()">Mark all read</button>
            </div>
            <div class="notif-item unread">
              <div class="notif-icon ni-amber">⚠️</div>
              <div class="notif-text">
                <div class="nt-title">15 overdue accounts</div>
                <div class="nt-body">January 2026 billing — requires follow-up action</div>
                <div class="nt-time">2 hours ago</div>
              </div>
              <div class="unread-pip"></div>
            </div>
            <div class="notif-item unread">
              <div class="notif-icon ni-green">✅</div>
              <div class="notif-text">
                <div class="nt-title">Payment received</div>
                <div class="nt-body">Janella Ashley Gomez — Blk 15 Lot 2 paid ₱960.00</div>
                <div class="nt-time">4 hours ago</div>
              </div>
              <div class="unread-pip"></div>
            </div>
            <div class="notif-item unread">
              <div class="notif-icon ni-blue">📋</div>
              <div class="notif-text">
                <div class="nt-title">New resident added</div>
                <div class="nt-body">Blk 4 Lot 1 — Aliyah Macapagal registered</div>
                <div class="nt-time">Yesterday</div>
              </div>
              <div class="unread-pip"></div>
            </div>
            <div class="notif-item">
              <div class="notif-icon ni-blue">📊</div>
              <div class="notif-text">
                <div class="nt-title">Monthly report ready</div>
                <div class="nt-body">December 2025 billing summary is available</div>
                <div class="nt-time">2 days ago</div>
              </div>
            </div>
            <div class="notif-footer" onclick="toggleNotif()">View all notifications →</div>
          </div>
        </div>


        <!-- Divider -->
        <div style="width:1px;height:28px;background:var(--gray-200);margin:0 4px;flex-shrink:0;"></div>

        <!-- User avatar + dropdown -->
        <div class="user-menu-wrap">
          <button class="user-avatar-btn" id="userMenuBtn" onclick="toggleUserMenu()" aria-label="User menu">
            <div class="avatar-circle">🏅</div>
            <div class="avatar-info">
              <div class="av-name"><?= htmlspecialchars(ucfirst($_SESSION['username'] ?? 'User')) ?></div>
              <div class="av-role">Treasurer</div>
            </div>
            <span class="avatar-caret">▾</span>
          </button>
          <div class="user-dropdown" id="userDropdown">
            <div class="ud-header">
              <div class="ud-name"><?= htmlspecialchars(ucfirst($_SESSION['username'] ?? 'User')) ?></div>
              <div class="ud-email">treasurer@bayantap.gov.ph</div>
            </div>
            <button class="ud-item" onclick="closeUserMenu()"><span class="ud-icon">👤</span> My Profile</button>
            <button class="ud-item" onclick="closeUserMenu()"><span class="ud-icon">🔒</span> Change Password</button>
            <button class="ud-item" onclick="closeUserMenu()"><span class="ud-icon">⚙️</span> Preferences</button>
            <div class="ud-divider"></div>
            <a class="ud-item" href="logout.php"><span class="ud-icon">🚪</span> Log Out</a>
          </div>
        </div>

        <!-- Hamburger (mobile only) -->
        <button class="hamburger" id="hamburger" onclick="toggleDrawer()" aria-label="Menu">
          <span class="hb-line"></span>
          <span class="hb-line"></span>
          <span class="hb-line"></span>
        </button>

      </div><!-- /nav-right -->
    </div><!-- /nav-inner -->

    <!-- Mobile drawer -->
    <div class="mobile-drawer" id="mobileDrawer">

      <!-- User info -->
      <div class="drawer-user">
        <div class="avatar-circle">🏅</div>
        <div class="du-info">
          <div class="du-name"><?= htmlspecialchars(ucfirst($_SESSION['username'] ?? 'User')) ?></div>
          <div class="du-role">Treasurer · January 2026</div>
        </div>
      </div>
      <div class="drawer-divider"></div>

      <!-- Nav links -->
      <div class="drawer-section-label">Navigation</div>
      <a class="drawer-link active" href="dashboard.php"><span class="dl-icon">🏠</span> Dashboard</a>
      <a class="drawer-link" href="residents.php"><span class="dl-icon">👥</span> Residents</a>
      <a class="drawer-link" href="transaction.php"><span class="dl-icon">💳</span> Transactions</a>
      <a class="drawer-link" href="billings.php">
        <span class="dl-icon">🧾</span> Billing
        <span class="dl-badge">3</span>
      </a>
      <a class="drawer-link" href="reports.php"><span class="dl-icon">📊</span> Reports</a>

      <div class="drawer-divider"></div>

      <!-- Account -->
      <div class="drawer-section-label">Account</div>
      <button class="drawer-link"><span class="dl-icon">👤</span> My Profile</button>
      <button class="drawer-link"><span class="dl-icon">🔔</span> Notifications <span class="dl-badge">3</span></button>
      <button class="drawer-link"><span class="dl-icon">🔒</span> Change Password</button>

      <div class="drawer-divider"></div>
      <a class="drawer-link danger" href="logout.php"><span class="dl-icon">🚪</span> Log Out</a>

    </div><!-- /mobile-drawer -->
  </nav>

  <!-- HERO STATS -->
  <!-- PAGE HEADER -->
  <div class="page-header">
    <div class="page-title-section">
      <h1 class="page-title">Dashboard Overview</h1>
      <p class="page-subtitle">Welcome back! Here's what's happening today.</p>
    </div>
  </div>

  <!-- MAIN -->
  <div class="main">
    <?php
    $total_bills = ($stats['paid'] ?? 0) + ($stats['pending'] ?? 0) + ($stats['unpaid'] ?? 0);
    $paid_pct = $total_bills > 0 ? round(($stats['paid'] / $total_bills) * 100) : 0;
    $pending_pct = $total_bills > 0 ? round(($stats['pending'] / $total_bills) * 100) : 0;
    $unpaid_pct = $total_bills > 0 ? round(($stats['unpaid'] / $total_bills) * 100) : 0;
    ?>
    <div class="stats-grid" style="margin-bottom: 24px;">
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon">📋</div>
          <span class="stat-badge badge-blue">Total</span>
        </div>
        <div class="stat-label">Total Households</div>
        <div class="stat-value">
          <?= number_format($stats['total_households'] ?? 0) ?>
        </div>
        <div class="stat-sub neutral">📈 Active Accounts</div>
      </div>
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon">✅</div>
          <span class="stat-badge badge-green"><?= $paid_pct ?>%</span>
        </div>
        <div class="stat-label">Paid This Month</div>
        <div class="stat-value">
          <?= number_format($stats['paid'] ?? 0) ?>
        </div>
        <div class="stat-sub positive">📈 12% from last month</div>
      </div>
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon">🕐</div>
          <span class="stat-badge badge-amber"><?= $pending_pct ?>%</span>
        </div>
        <div class="stat-label">Pending</div>
        <div class="stat-value">
          <?= number_format($stats['pending'] ?? 0) ?>
        </div>
        <div class="stat-sub neutral">Awaiting Collection</div>
      </div>
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon">⛔</div>
          <span class="stat-badge badge-red"><?= $unpaid_pct ?>%</span>
        </div>
        <div class="stat-label">Overdue</div>
        <div class="stat-value">
          <?= number_format($stats['unpaid'] ?? 0) ?>
        </div>
        <div class="stat-sub alert">Requires follow-up</div>
      </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
      <!-- Search -->
      <div class="search-wrap">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <path d="m21 21-4.35-4.35" />
        </svg>
        <input type="text" id="searchInput" placeholder="Search by name or household number…">
      </div>

      <!-- Status filter -->
      <div class="filter-wrap">
        <select class="filter-select" id="statusFilter" aria-label="Filter by status">
          <option value="">All Status</option>
          <option value="paid">Paid</option>
          <option value="unpaid">Unpaid</option>
          <option value="pending">Pending</option>
        </select>
      </div>

      <!-- Month filter -->
      <div class="filter-wrap">
        <select class="filter-select" id="monthFilter"
          onchange="window.location.href='?month=' + encodeURIComponent(this.value)" aria-label="Filter by month">
          <option value="all" <?= $selected_month === 'all' ? 'selected' : '' ?>>All Time</option>
          <?php foreach ($available_months as $m): ?>
            <option value="<?= htmlspecialchars($m) ?>" <?= $m === $selected_month ? 'selected' : '' ?>>
              <?= htmlspecialchars($m) ?>
            </option>
            <?php
          endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid" style="grid-template-columns: 1fr;">

      <!-- Bills Table -->
      <div class="table-card">
        <div class="table-card-header">
          <div class="header-left">
            <h2>Resident Bills</h2>
            <p>
              <?= $selected_month === 'all' ? 'All Time' : htmlspecialchars($selected_month) ?> · Marcos Village
            </p>
          </div>
        </div>
        <!-- table-wrap handles horizontal scroll on small screens -->
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Household</th>
                <th>Name</th>
                <th>Usage</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              if ($selected_month === 'all') {
                  $stmt = $pdo->prepare("SELECT b.*, r.block_no, r.lot_no, r.full_name FROM billings b JOIN residents r ON b.resident_id = r.id ORDER BY b.id ASC");
                  $stmt->execute();
              } else {
                  $stmt = $pdo->prepare("SELECT b.*, r.block_no, r.lot_no, r.full_name FROM billings b JOIN residents r ON b.resident_id = r.id WHERE b.billing_month = ? ORDER BY b.id ASC");
                  $stmt->execute([$selected_month]);
              }
              while ($row = $stmt->fetch()):
                $usage_main = $row['usage_m3'] . " m³";
                $usage_range = $row['previous_reading'] . " → " . $row['current_reading'];
                $amount = "₱" . number_format($row['amount_due'], 2);

                $current_month_comp = date('M Y');
                $is_past_month = ($row['billing_month'] !== $current_month_comp && 
                                 strtotime("01 " . $row['billing_month']) < strtotime("01 " . $current_month_comp));

                if ($row['status'] === 'paid') {
                  $status_chip = '<span class="status-chip chip-paid">PAID</span>';
                  $date_text = "Paid: " . date("M j, Y", strtotime($row['paid_date'] ?? 'now'));
                } elseif ($row['status'] === 'started') {
                  $status_chip = '<span class="status-chip chip-started">STARTED</span>';
                  $date_text = "New Account";
                } elseif ($is_past_month) {
                  $status_chip = '<span class="status-chip chip-unpaid">OVERDUE</span>';
                  $date_text = "Overdue (" . $row['billing_month'] . ")";
                } elseif ($row['status'] === 'pending') {
                  $status_chip = '<span class="status-chip" style="background:var(--amber-bg);color:var(--amber);">PENDING</span>';
                  $date_text = "Pending";
                } else {
                  $status_chip = '<span class="status-chip chip-unpaid">UNPAID</span>';
                  $date_text = "Unpaid";
                }
                ?>
                <tr>
                  <td>
                    <div class="hh-cell">
                      <div class="hh-chip">
                        <?= htmlspecialchars($row['resident_id']) ?>
                      </div><span class="hh-id">
                        <?= htmlspecialchars($row['block_no'] . ' ' . $row['lot_no']) ?>
                      </span>
                    </div>
                  </td>
                  <td>
                    <div class="res-name">
                      <?= htmlspecialchars($row['full_name']) ?>
                    </div>
                    <div class="res-date">
                      <?= htmlspecialchars($date_text) ?>
                    </div>
                  </td>
                  <td>
                    <div class="usage-main">
                      <?= htmlspecialchars($usage_main) ?>
                    </div>
                    <div class="usage-range">
                      <?= htmlspecialchars($usage_range) ?>
                    </div>
                  </td>
                  <td><span class="amount">
                      <?= htmlspecialchars($amount) ?>
                    </span></td>
                  <td>
                    <?= $status_chip ?>
                  </td>
                  </td>
                </tr>
                <?php
              endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>



    </div>
  </div>




  <!-- ============================================================
     MODAL: Edit Record (step 1 — form)
============================================================ -->


  <script>
    /* ============================================================
       NAVBAR — active links, dropdowns, hamburger, breadcrumb
    ============================================================ */

    /* Active nav link (desktop) */
    function setActive(btn) {
      if (!btn) return;
      document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
      btn.classList.add('active');
      updateBreadcrumb(btn.dataset.page);
      closeAllDropdowns();
      closeDrawer();
    }

    /* Active drawer link (mobile) */
    function setActiveDrawer(btn, page) {
      document.querySelectorAll('.drawer-link').forEach(l => l.classList.remove('active'));
      btn.classList.add('active');
      // Sync desktop link too
      const desktop = document.querySelector('.nav-link[data-page="' + page + '"]');
      if (desktop) {
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
        desktop.classList.add('active');
      }
      updateBreadcrumb(page);
      closeDrawer();
    }

    /* Breadcrumb */
    const pageLabels = {
      dashboard: 'Dashboard',
      residents: 'Residents',
      billing: 'Billing',
      reports: 'Reports',
      settings: 'Settings',
    };
    function updateBreadcrumb(page) {
      const el = document.getElementById('bcCurrent');
      if (el) el.textContent = pageLabels[page] || 'Dashboard';
    }

    /* ── Notification dropdown ── */
    function toggleNotif() {
      const dd = document.getElementById('notifDropdown');
      const isOpen = dd.classList.contains('is-open');
      closeAllDropdowns();
      if (!isOpen) {
        dd.classList.add('is-open');
        document.getElementById('notifBtn').style.background = 'var(--gray-100)';
      }
    }

    function markAllRead() {
      document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
      document.querySelectorAll('.unread-pip').forEach(el => el.remove());
      document.getElementById('notifDot').style.display = 'none';
      closeAllDropdowns();
    }

    /* ── User menu dropdown ── */
    function toggleUserMenu() {
      const dd = document.getElementById('userDropdown');
      const btn = document.getElementById('userMenuBtn');
      const isOpen = dd.classList.contains('is-open');
      closeAllDropdowns();
      if (!isOpen) {
        dd.classList.add('is-open');
        btn.classList.add('open');
      }
    }
    function closeUserMenu() {
      document.getElementById('userDropdown').classList.remove('is-open');
      document.getElementById('userMenuBtn').classList.remove('open');
    }

    function closeAllDropdowns() {
      document.getElementById('notifDropdown').classList.remove('is-open');
      document.getElementById('userDropdown').classList.remove('is-open');
      document.getElementById('userMenuBtn').classList.remove('open');
      document.getElementById('notifBtn').style.background = '';
    }

    /* Close dropdowns on outside click */
    document.addEventListener('click', function (e) {
      if (!e.target.closest('nav')) closeAllDropdowns();
    });

    /* ── Hamburger / mobile drawer ── */
    function toggleDrawer() {
      const drawer = document.getElementById('mobileDrawer');
      const ham = document.getElementById('hamburger');
      const isOpen = drawer.classList.contains('is-open');
      closeAllDropdowns();
      if (isOpen) {
        drawer.classList.remove('is-open');
        ham.classList.remove('open');
      } else {
        drawer.classList.add('is-open');
        ham.classList.add('open');
      }
    }

    function closeDrawer() {
      document.getElementById('mobileDrawer').classList.remove('is-open');
      document.getElementById('hamburger').classList.remove('open');
    }

    /* Close drawer on Escape */
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') { closeAllDropdowns(); closeDrawer(); closeAllModals(); }
    });

    /* ============================================================
       HELPERS
    ============================================================ */
    function openModal(id) { document.getElementById(id).classList.add('is-open'); document.body.style.overflow = 'hidden'; }
    function closeModal(id) { document.getElementById(id).classList.remove('is-open'); document.body.style.overflow = ''; }
    function closeAllModals() {
      document.querySelectorAll('.modal-backdrop.is-open').forEach(m => m.classList.remove('is-open'));
      document.body.style.overflow = '';
    }

    // Close modal on backdrop click
    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
      backdrop.addEventListener('click', function (e) {
        if (e.target === this) closeModal(this.id);
      });
    });
    // Close on Escape
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAllModals(); });







    /* ============================================================
       VISUAL FLASH — brief highlight after save
    ============================================================ */
    function flashRow(row, color) {
      row.style.transition = 'background .15s';
      row.style.background = color;
      setTimeout(() => { row.style.background = ''; }, 900);
    }

    /* ============================================================
       LIVE SEARCH + STATUS FILTER
    ============================================================ */
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');

    function applyFilters() {
      const query = searchInput.value.toLowerCase().trim();
      const status = statusFilter.value.toLowerCase();
      document.querySelectorAll('tbody tr').forEach(row => {
        const name = row.querySelector('.res-name')?.textContent.toLowerCase() || '';
        const hhId = row.querySelector('.hh-id')?.textContent.toLowerCase() || '';
        const chipText = row.querySelector('.status-chip')?.textContent.toLowerCase() || '';
        const matchSearch = !query || name.includes(query) || hhId.includes(query);
        const matchStatus = !status || chipText.includes(status);
        row.style.display = (matchSearch && matchStatus) ? '' : 'none';
      });
    }



    searchInput.addEventListener('input', applyFilters);
    statusFilter.addEventListener('change', applyFilters);
  </script>

</body>

</html>