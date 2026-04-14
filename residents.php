<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}
require_once 'db_connect.php';

$search_q = $_GET['q'] ?? '';
$search_status = $_GET['status'] ?? '';

// Build WHERE clauses safely
$where_clauses = ["1=1"];
$params = [];

if ($search_q !== '') {
  $where_clauses[] = "(full_name LIKE ? OR block_no LIKE ? OR lot_no LIKE ?)";
  $params[] = "%$search_q%";
  $params[] = "%$search_q%";
  $params[] = "%$search_q%";
}

if ($search_status !== '') {
  $where_clauses[] = "status = ?";
  $params[] = $search_status;
}

$where_sql = implode(' AND ', $where_clauses);

$resStatsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_res,
        AVG(monthly_rate) AS avg_rate,
        SUM(CASE WHEN status != 'unpaid' THEN 1 ELSE 0 END) AS active_res
    FROM residents
    WHERE $where_sql
");
$resStatsStmt->execute($params);
$resStats = $resStatsStmt->fetch(PDO::FETCH_ASSOC);
$raw_total_res = $resStats['total_res'] ?? 0;
$total_res = number_format($raw_total_res);
$avg_rate = "₱" . number_format($resStats['avg_rate'] ?? 0, 2);
$active_count = $resStats['active_res'] ?? 0;
$active_pct = $raw_total_res > 0 ? round(($active_count / $raw_total_res) * 100) : 0;

$limit = 10;
$total_pages = max(1, ceil($raw_total_res / $limit));
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$page = max(1, min($page, $total_pages));
$offset = ($page - 1) * $limit;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resident Directory – BayanTap</title>
  <link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css?v=4">
  <style>
    :root {
      --blue: #2563eb;
      --blue-light: #eff6ff;
      --teal: #0ea5e9;
      --green: #16a34a;
      --green-bg: #dcfce7;
      --red: #dc2626;
      --red-bg: #fee2e2;
      --amber: #d97706;
      --amber-bg: #fef3c7;
      --gray-50: #f8fafc;
      --gray-100: #f1f5f9;
      --gray-200: #e2e8f0;
      --gray-400: #94a3b8;
      --gray-500: #64748b;
      --gray-700: #334155;
      --gray-900: #0f172a;
      --white: #ffffff;
      --shadow-sm: 0 1px 3px rgba(0, 0, 0, .08);
      --shadow-md: 0 4px 16px rgba(0, 0, 0, .10);
      --shadow-lg: 0 8px 32px rgba(0, 0, 0, .13);
      --radius: 14px;
      --radius-sm: 8px;
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--gray-50);
      color: var(--gray-900);
      min-height: 100vh;
    }

    /* ── PAGE HEADER ── */
    .page-header {
      background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 55%, #1e3a8a 100%);
      padding: clamp(24px, 4vw, 40px) clamp(16px, 4vw, 48px);
      position: relative;
      overflow: hidden;
    }

    .page-header::before {
      content: '';
      position: absolute;
      inset: 0;
      background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='20'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .page-title-section {
      position: relative;
      max-width: 1400px;
      margin: 0 auto;
    }

    .page-title {
      font-size: 2rem;
      font-weight: 800;
      color: var(--white);
      margin-bottom: 8px;
    }

    .page-subtitle {
      font-size: .95rem;
      color: rgba(255, 255, 255, 0.9);
    }


    /* Filters & Controls */
    .controls-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 24px;
      align-items: center;
    }

    .search-wrap {
      flex: 1 1 260px;
      position: relative;
    }

    .search-wrap svg {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray-400);
      pointer-events: none;
    }

    .search-wrap input {
      width: 100%;
      padding: 11px 16px 11px 42px;
      border: 1.5px solid var(--gray-200);
      border-radius: var(--radius-sm);
      font-family: inherit;
      font-size: .87rem;
      color: var(--gray-900);
      background: var(--white);
      box-shadow: var(--shadow-sm);
      transition: border-color .2s;
      outline: none;
    }

    .search-wrap input:focus {
      border-color: var(--blue);
    }

    .filter-group {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .filter-btn {
      padding: 11px 18px;
      border: 1.5px solid var(--gray-200);
      border-radius: var(--radius-sm);
      background: var(--white);
      font-family: inherit;
      font-size: .85rem;
      font-weight: 600;
      color: var(--gray-700);
      cursor: pointer;
      box-shadow: var(--shadow-sm);
      transition: border-color .2s, background .2s;
      white-space: nowrap;
    }

    .filter-btn:hover {
      border-color: var(--blue);
      background: var(--blue-light);
    }

    .filter-btn.active {
      background: var(--blue);
      color: var(--white);
      border-color: var(--blue);
    }

    /* ── TRANSACTION TABLE ── */
    .table-card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow-md);
      overflow: hidden;
      margin-bottom: 24px;
    }

    .table-card-header {
      padding: 18px 22px 14px;
      border-bottom: 1px solid var(--gray-100);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .table-card-header h2 {
      font-size: 1rem;
      font-weight: 700;
    }

    .table-card-header p {
      font-size: .76rem;
      color: var(--gray-500);
      margin-top: 2px;
    }

    .table-card-header-title {
      flex: 1;
    }

    .export-btn {
      background: var(--gray-100);
      color: var(--gray-700);
      border: 1px solid var(--gray-200);
      padding: 8px 14px;
      border-radius: var(--radius-sm);
      font-family: inherit;
      font-weight: 600;
      font-size: .8rem;
      cursor: pointer;
      transition: background .2s;
    }

    .export-btn:hover {
      background: var(--gray-200);
    }

    .table-wrap {
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 600px;
    }

    thead th {
      padding: 12px 14px;
      font-size: .7rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .06em;
      color: var(--gray-500);
      background: var(--gray-50);
      text-align: left;
      white-space: nowrap;
    }

    tbody tr {
      border-top: 1px solid var(--gray-100);
      transition: background .15s;
    }

    tbody tr:hover {
      background: var(--gray-50);
    }

    tbody td {
      padding: 14px;
      vertical-align: middle;
      font-size: .85rem;
    }

    /* Transaction cells */
    .tx-date {
      font-weight: 600;
      color: var(--gray-900);
    }

    .tx-date-sub {
      font-size: .72rem;
      color: var(--gray-400);
      margin-top: 2px;
    }

    .tx-ref {
      font-family: 'DM Mono', monospace;
      font-size: .8rem;
      font-weight: 600;
      color: var(--blue);
    }

    .tx-type {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      border-radius: 6px;
      font-size: .78rem;
      font-weight: 600;
    }

    .tx-type.payment {
      background: var(--green-bg);
      color: var(--green);
    }

    .tx-type.collection {
      background: #dbeafe;
      color: var(--blue);
    }

    .tx-type.adjustment {
      background: var(--amber-bg);
      color: var(--amber);
    }

    .tx-type.refund {
      background: #f3e8ff;
      color: #7c3aed;
    }

    .tx-description {
      font-size: .85rem;
      color: var(--gray-700);
      font-weight: 500;
    }

    .tx-description-sub {
      font-size: .72rem;
      color: var(--gray-400);
      margin-top: 2px;
    }

    .tx-amount {
      font-size: .9rem;
      font-weight: 700;
      color: var(--gray-900);
      text-align: right;
    }

    .tx-amount.positive {
      color: var(--green);
    }

    .tx-amount.negative {
      color: var(--red);
    }

    .tx-status-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .04em;
    }

    .badge-completed {
      background: var(--green-bg);
      color: var(--green);
    }

    .badge-pending {
      background: var(--amber-bg);
      color: var(--amber);
    }

    .badge-failed {
      background: var(--red-bg);
      color: var(--red);
    }

    .action-btn {
      background: transparent;
      border: none;
      cursor: pointer;
      color: var(--gray-400);
      font-size: 18px;
      padding: 4px;
      border-radius: 6px;
      transition: background .15s, color .15s;
    }

    .action-btn:hover {
      background: var(--gray-100);
      color: var(--blue);
    }

    /* ── PAGINATION ── */
    .pagination {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 20px;
      border-top: 1px solid var(--gray-100);
      font-size: .85rem;
    }

    .pagination-info {
      color: var(--gray-500);
      margin-right: 16px;
    }

    .pagination-btn {
      width: 36px;
      height: 36px;
      border: 1.5px solid var(--gray-200);
      background: var(--white);
      border-radius: var(--radius-sm);
      cursor: pointer;
      font-family: inherit;
      font-weight: 600;
      color: var(--gray-700);
      transition: all .2s;
    }

    .pagination-btn:hover:not(:disabled) {
      border-color: var(--blue);
      background: var(--blue-light);
      color: var(--blue);
    }

    .pagination-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .pagination-btn.active {
      background: var(--blue);
      color: var(--white);
      border-color: var(--blue);
    }

    /* ── SUMMARY CARD ── */
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .summary-card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow-md);
      padding: 18px 20px;
    }

    .summary-label {
      font-size: .75rem;
      font-weight: 600;
      text-transform: uppercase;
      color: var(--gray-500);
      letter-spacing: .04em;
      margin-bottom: 8px;
    }

    .summary-value {
      font-size: 1.75rem;
      font-weight: 800;
      color: var(--gray-900);
    }

    .summary-sub {
      font-size: .72rem;
      color: var(--gray-400);
      margin-top: 6px;
    }

    /* ── RESPONSIVE ── */
    @media (max-width: 900px) {
      .controls-bar {
        flex-direction: column;
      }

      .filter-group {
        width: 100%;
      }

      .filter-btn {
        flex: 1;
      }

      .table-card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
      }

      .export-btn {
        width: 100%;
      }
    }

    @media (max-width: 640px) {
      nav {
        height: auto;
        padding: 10px 16px;
        flex-wrap: wrap;
        gap: 10px;
      }

      .nav-breadcrumb {
        display: none;
      }

      .page-title {
        font-size: 1.5rem;
      }

      .summary-grid {
        grid-template-columns: 1fr 1fr;
      }

      .table-wrap {
        font-size: .8rem;
      }

      tbody td {
        padding: 10px;
      }

      .controls-bar {
        flex-direction: column;
      }

      .search-wrap {
        width: 100%;
      }
    }

    @media (max-width: 420px) {
      .summary-grid {
        grid-template-columns: 1fr;
      }

      .summary-value {
        font-size: 1.4rem;
      }

      .pagination-btn {
        width: 32px;
        height: 32px;
        font-size: .75rem;
      }
    }

    @media print {

      nav,
      .page-header,
      .controls-bar,
      .pagination,
      .export-btn {
        display: none !important;
      }

      .table-card {
        box-shadow: none;
        border: 1px solid #ddd;
      }
    }
  </style>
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
        <a class="nav-link" href="dashboard.php">
          <span class="nl-icon">🏠</span> Dashboard
        </a>
        <a class="nav-link active" href="residents.php">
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
      <a class="drawer-link" href="dashboard.php"><span class="dl-icon">🏠</span> Dashboard</a>
      <a class="drawer-link active" href="residents.php"><span class="dl-icon">👥</span> Residents</a>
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

  <!-- PAGE HEADER -->
  <div class="page-header">
    <div class="page-title-section">
      <h1 class="page-title">Resident Directory</h1>
      <p class="page-subtitle">View and manage household accounts and water connections</p>
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="main">

    <!-- Summary Cards -->
    <div class="summary-grid">
      <div class="summary-card">
        <div class="summary-label">Total Registered</div>
        <div class="summary-value">
          <?= $total_res ?>
        </div>
        <div class="summary-sub">Households</div>
      </div>
    </div>

    <!-- Controls -->
    <form method="GET" class="controls-bar" id="filterForm">
      <div class="search-wrap">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8" />
          <path d="m21 21-4.35-4.35" />
        </svg>
        <input type="text" name="q" id="resSearch" value="<?= htmlspecialchars($search_q) ?>"
          placeholder="Search by name, block, or lot…" onchange="this.form.submit()">
      </div>
      <div class="filter-group">
        <button type="button" class="filter-btn active" style="background: var(--blue); color: var(--white);"
          onclick="openAddResident()">+ Add Resident</button>
      </div>
    </form>

    <!-- Transaction Table -->
    <div class="table-card">
      <div class="table-card-header">
        <div class="table-card-header-title">
          <h2>Household Directory</h2>
          <p>Showing registered accounts and their current baseline rates</p>
        </div>
        <button class="export-btn">📥 Export</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Resident Name</th>
              <th>Address</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            require_once 'db_connect.php';

            $stmtRes = $pdo->prepare("SELECT * FROM residents WHERE $where_sql ORDER BY full_name ASC LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
            $stmtRes->execute($params);
            while ($tx = $stmtRes->fetch()):
              $amount = "₱" . number_format($tx['monthly_rate'], 2);
              $statusClass = $tx['status'] === 'paid' ? 'badge-completed' : ($tx['status'] === 'pending' ? 'badge-pending' : 'badge-failed');
              ?>
              <tr data-id="<?= $tx['id'] ?>"
                  data-token="<?= htmlspecialchars($tx['access_token'] ?? '') ?>"
                  data-full-name="<?= htmlspecialchars($tx['full_name'] ?? '') ?>"
                  data-block="<?= htmlspecialchars($tx['block_no'] ?? '') ?>"
                  data-lot="<?= htmlspecialchars($tx['lot_no'] ?? '') ?>"
                  data-contact="<?= htmlspecialchars($tx['contact_number'] ?? '') ?>"
                  data-rate="<?= htmlspecialchars($tx['monthly_rate'] ?? 0) ?>"
                  data-status="<?= htmlspecialchars($tx['status'] ?? 'unpaid') ?>">
                <td>
                  <div class="tx-date">
                    <?= htmlspecialchars($tx['full_name']) ?>
                  </div>
                </td>
                <td><span class="tx-ref">
                    <?= htmlspecialchars($tx['block_no'] . ' ' . $tx['lot_no']) ?>
                  </span></td>
                <td class="action-cell">
                  <button class="action-btn" title="Actions" onclick="toggleMenu(this)"
                    data-id="<?= $tx['id'] ?>">⋯</button>
                  <div class="action-menu" role="menu">
                    <button onclick="openPortal(this)"><span class="menu-icon">🌍</span> View Portal</button>
                    <button onclick="openEditResident(this)"><span class="menu-icon">✏️</span> Edit Record</button>
                    <button class="danger" onclick="openDeleteConfirm(this)"><span class="menu-icon">🗑️</span>
                      Delete</button>
                  </div>
                </td>
              </tr>
              <?php
            endwhile; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="pagination">
        <span class="pagination-info">Page
          <?= $page ?> of
          <?= $total_pages ?> (
          <?= number_format($raw_total_res) ?>
          total residents)
        </span>

        <?php if ($page > 1): ?>
          <a href="?page=<?= $page - 1 ?>" class="pagination-btn"
            style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">«</a>
          <?php
        else: ?>
          <button class="pagination-btn" disabled>«</button>
          <?php
        endif; ?>

        <?php
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);

        if ($start_page > 1) {
          echo '<a href="?page=1" class="pagination-btn" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">1</a>';
          if ($start_page > 2) {
            echo '<span style="color: var(--gray-400); margin: 0 4px;">...</span>';
          }
        }

        for ($i = $start_page; $i <= $end_page; $i++) {
          if ($i == $page) {
            echo '<button class="pagination-btn active">' . $i . '</button>';
          } else {
            echo '<a href="?page=' . $i . '" class="pagination-btn" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">' . $i . '</a>';
          }
        }

        if ($end_page < $total_pages) {
          if ($end_page < $total_pages - 1) {
            echo '<span style="color: var(--gray-400); margin: 0 4px;">...</span>';
          }
          echo '<a href="?page=' . $total_pages . '" class="pagination-btn" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">' . $total_pages . '</a>';
        }
        ?>

        <?php if ($page < $total_pages): ?>
          <a href="?page=<?= $page + 1 ?>" class="pagination-btn"
            style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">»</a>
          <?php
        else: ?>
          <button class="pagination-btn" disabled>»</button>
          <?php
        endif; ?>
      </div>
    </div>

    <div class="modal-backdrop" id="modalEditResident" role="dialog" aria-modal="true">
      <div class="modal">
        <div class="modal-header">
          <div>
            <h3>✏️ Edit Resident</h3>
            <div class="modal-sub">Update household information</div>
          </div>
          <button class="modal-close" onclick="closeModal('modalEditResident')">✕</button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="er-id">
          <div class="form-group">
            <label>Resident Name</label>
            <input type="text" id="er-name" placeholder="Full name">
          </div>
          <div class="form-row">
            <div class="form-group" style="flex: 1;">
              <label>Address (Block & Lot)</label>
              <input type="text" id="er-address" placeholder="e.g. Blk 9 Lot 2" readonly
                style="background:var(--gray-50);color:var(--gray-500);">
            </div>
          </div>
          <div class="form-group">
            <label>Contact Number</label>
            <input type="text" id="er-contact" placeholder="e.g. 0917...">
          </div>
        </div>
        <div class="modal-footer">
          <button class="modal-btn modal-btn-cancel" onclick="closeModal('modalEditResident')">Cancel</button>
          <button class="modal-btn modal-btn-primary" onclick="confirmEditResident()">✔ Save Changes</button>
        </div>
      </div>
    </div>

    <div class="modal-backdrop" id="modalDeleteConfirm" role="dialog" aria-modal="true">
      <div class="modal">
        <div class="modal-header">
          <div>
            <h3>🗑️ Delete Record</h3>
            <div class="modal-sub">This action cannot be undone</div>
          </div>
          <button class="modal-close" onclick="closeModal('modalDeleteConfirm')">✕</button>
        </div>
        <div class="modal-body">
          <div class="confirm-icon danger"
            style="width: 62px; height: 62px; border-radius: 50%; background: var(--red-bg); display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 16px;">
            🗑️</div>
          <div class="confirm-text" style="text-align: center;">
            <h4 style="margin-bottom: 8px;">Delete this record?</h4>
            <p style="font-size: .85rem; color: var(--gray-500);">You're about to permanently delete <strong
                id="dc-name">—</strong>. This will also delete all associated billing and transaction history.</p>
          </div>
        </div>
        <div class="modal-footer">
          <button class="modal-btn modal-btn-cancel" onclick="closeModal('modalDeleteConfirm')">Cancel</button>
          <button class="modal-btn modal-btn-danger" onclick="confirmDelete()">🗑️ Yes, Delete</button>
        </div>
      </div>
    </div>

  </div>

  <!-- ============================================================
     MODAL: Add Resident — 3 steps
     Step 1: "Make Sure" checklist
     Step 2: Fill in resident details
     Step 3: Success confirmation
============================================================ -->
  <div class="modal-backdrop" id="modalAddResident" role="dialog" aria-modal="true" aria-labelledby="addResidentTitle">
    <div class="modal" style="max-width:500px;">

      <!-- Step dots -->
      <div style="padding:18px 20px 0;">
        <div class="step-indicator">
          <div class="step-dot active" id="sdot-1"></div>
          <div class="step-dot" id="sdot-2"></div>
          <div class="step-dot" id="sdot-3"></div>
        </div>
      </div>

      <!-- ── STEP 1: Make Sure Checklist ── -->
      <div id="ar-step1">
        <div class="modal-header" style="padding-top:6px;">
          <div>
            <h3 id="addResidentTitle">✅ Before You Add a Resident</h3>
            <div class="modal-sub">Make sure you have all the required information ready</div>
          </div>
          <button class="modal-close" onclick="closeModal('modalAddResident')" aria-label="Close">✕</button>
        </div>

        <div class="modal-body">
          <!-- Warning banner -->
          <div class="warning-banner">
            <span class="wb-icon">⚠️</span>
            <span><strong>Make sure</strong> all items below are confirmed before proceeding. Incomplete information may
              cause billing errors for this household.</span>
          </div>

          <!-- Checklist meta -->
          <div class="checklist-meta">
            <span class="checklist-label">Tick each item to confirm</span>
            <span class="checklist-progress" id="ar-progress">0 / 5 checked</span>
          </div>

          <ul class="checklist" id="ar-checklist">
            <li onclick="toggleCheck(this)" data-idx="0">
              <span class="check-box" id="cb-0"></span>
              <span class="check-text">
                <strong>🏠 Household address is verified</strong>
                Block and lot number matches the barangay records
              </span>
            </li>
            <li onclick="toggleCheck(this)" data-idx="1">
              <span class="check-box" id="cb-1"></span>
              <span class="check-text">
                <strong>👤 Resident identity is confirmed</strong>
                Full name matches a valid government-issued ID
              </span>
            </li>
            <li onclick="toggleCheck(this)" data-idx="2">
              <span class="check-box" id="cb-2"></span>
              <span class="check-text">
                <strong>💧 Water meter has been installed</strong>
                Meter serial number and initial reading are recorded
              </span>
            </li>
            <li onclick="toggleCheck(this)" data-idx="3">
              <span class="check-box" id="cb-3"></span>
              <span class="check-text">
                <strong>📋 No duplicate household record exists</strong>
                Searched the current roster and confirmed this is a new entry
              </span>
            </li>
            <li onclick="toggleCheck(this)" data-idx="4">
              <span class="check-box" id="cb-4"></span>
              <span class="check-text">
                <strong>📞 Contact information is available</strong>
                At least one valid contact number is on hand for notifications
              </span>
            </li>
          </ul>
        </div>

        <div class="modal-footer">
          <button class="modal-btn modal-btn-cancel" onclick="closeModal('modalAddResident')">Cancel</button>
          <button class="modal-btn modal-btn-primary" id="ar-next1-btn" onclick="arGoStep2()" disabled
            style="opacity:.5;cursor:not-allowed;">
            Continue →
          </button>
        </div>
      </div><!-- /step1 -->

      <!-- ── STEP 2: Resident Details Form ── -->
      <div id="ar-step2" style="display:none;">
        <div class="modal-header" style="padding-top:6px;">
          <div>
            <h3>🏠 New Resident Details</h3>
            <div class="modal-sub">Fill in all required fields</div>
          </div>
          <button class="modal-close" onclick="closeModal('modalAddResident')" aria-label="Close">✕</button>
        </div>

        <div class="modal-body">
          <!-- Household -->
          <div class="form-row">
            <div class="form-group">
              <label>Block No. <span style="color:var(--red);">*</span></label>
              <input type="text" id="ar-block" placeholder="e.g. Blk 9" autocomplete="off">
            </div>
            <div class="form-group">
              <label>Lot No. <span style="color:var(--red);">*</span></label>
              <input type="text" id="ar-lot" placeholder="e.g. Lot 2" autocomplete="off">
            </div>
          </div>

          <!-- Resident name -->
          <div class="form-group">
            <label>Full Name <span style="color:var(--red);">*</span></label>
            <input type="text" id="ar-name" placeholder="e.g. Maria Santos" autocomplete="off">
          </div>

          <!-- Meter readings -->
          <div class="form-row">
            <div class="form-group">
              <label>Initial Meter Reading (m³) <span style="color:var(--red);">*</span></label>
              <input type="number" id="ar-meter" placeholder="e.g. 1000" min="0">
            </div>
            <div class="form-group">
              <label>Monthly Rate (₱) <span style="color:var(--red);">*</span></label>
              <input type="number" id="ar-rate" placeholder="e.g. 33.7" min="0" step="0.01" value="33.70">
            </div>
          </div>



          <!-- Contact -->
          <div class="form-group">
            <label>Contact Number</label>
            <input type="tel" id="ar-contact" placeholder="e.g. 09XX-XXX-XXXX" autocomplete="off">
          </div>

          <!-- Inline error -->
          <div id="ar-error"
            style="display:none;background:var(--red-bg);color:var(--red);border:1px solid #fca5a5;border-radius:var(--radius-sm);padding:9px 12px;font-size:.8rem;font-weight:600;margin-top:4px;">
            ⚠️ Please fill in all required fields marked with *.
          </div>
        </div>

        <div class="modal-footer">
          <button class="modal-btn modal-btn-cancel" onclick="arGoStep1()">← Back</button>
          <button class="modal-btn modal-btn-primary" onclick="arGoStep3()">Add Resident ✓</button>
        </div>
      </div><!-- /step2 -->

      <!-- ── STEP 3: Success ── -->
      <div id="ar-step3" style="display:none;">
        <div class="modal-header" style="padding-top:6px;">
          <div>
            <h3>Resident Added!</h3>
            <div class="modal-sub">Record created successfully</div>
          </div>
          <button class="modal-close" onclick="closeModal('modalAddResident')" aria-label="Close">✕</button>
        </div>

        <div class="modal-body">
          <div class="add-success">
            <div class="success-ring">🏠</div>
            <h4>Resident successfully added</h4>
            <p>The new household record has been created and added to the directory.</p>
            <div class="new-row-badge">✅ <span id="ar-success-label">—</span></div>
          </div>
        </div>

        <div class="modal-footer" style="justify-content:center;">
          <button class="modal-btn modal-btn-cancel"
            onclick="closeModal('modalAddResident'); location.reload();">Close</button>
          <button class="modal-btn modal-btn-primary" onclick="arAddAnother()">＋ Add Another</button>
        </div>
      </div><!-- /step3 -->

    </div>
  </div>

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
      const dot = document.getElementById('notifDot');
      if(dot) dot.style.display = 'none';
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
      const ud = document.getElementById('userDropdown');
      const ub = document.getElementById('userMenuBtn');
      if(ud) ud.classList.remove('is-open');
      if(ub) ub.classList.remove('open');
    }

    function closeAllDropdowns() {
      const nd = document.getElementById('notifDropdown');
      const ud = document.getElementById('userDropdown');
      const ub = document.getElementById('userMenuBtn');
      const nb = document.getElementById('notifBtn');
      if(nd) nd.classList.remove('is-open');
      if(ud) ud.classList.remove('is-open');
      if(ub) ub.classList.remove('open');
      if(nb) nb.style.background = '';
    }

    /* Close dropdowns on outside click */
    document.addEventListener('click', function (e) {
      if (!e.target.closest('nav')) closeAllDropdowns();
      if (!e.target.closest('.action-cell')) closeAllMenus();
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
      const md = document.getElementById('mobileDrawer');
      const ham = document.getElementById('hamburger');
      if(md) md.classList.remove('is-open');
      if(ham) ham.classList.remove('open');
    }

    /* ============================================================
       MODAL HELPERS
    ============================================================ */
    function openModal(id) { document.getElementById(id).classList.add('is-open'); document.body.style.overflow = 'hidden'; }
    function closeModal(id) { document.getElementById(id).classList.remove('is-open'); document.body.style.overflow = ''; }
    function closeAllModals() {
      document.querySelectorAll('.modal-backdrop.is-open').forEach(m => m.classList.remove('is-open'));
      document.body.style.overflow = '';
    }
    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
      backdrop.addEventListener('click', function (e) {
        if (e.target === this) closeModal(this.id);
      });
    });
    document.addEventListener('keydown', e => { 
      if (e.key === 'Escape') { closeAllDropdowns(); closeDrawer(); closeAllModals(); closeAllMenus(); } 
    });

    /* ============================================================
       ADD RESIDENT — 3-step modal logic
    ============================================================ */
    const AR_TOTAL = 5;
    let arChecked = new Set();

    function openAddResident() {
      arChecked.clear();
      document.querySelectorAll('#ar-checklist li').forEach(li => {
        li.classList.remove('checked');
        li.querySelector('.check-box').textContent = '';
      });
      updateArProgress();
      arShowStep(1);
      openModal('modalAddResident');
    }

    function toggleCheck(li) {
      const idx = li.dataset.idx;
      if (arChecked.has(idx)) {
        arChecked.delete(idx);
        li.classList.remove('checked');
        li.querySelector('.check-box').textContent = '';
      } else {
        arChecked.add(idx);
        li.classList.add('checked');
        li.querySelector('.check-box').textContent = '✓';
      }
      updateArProgress();
    }

    function updateArProgress() {
      const n = arChecked.size;
      const btn = document.getElementById('ar-next1-btn');
      document.getElementById('ar-progress').textContent = n + ' / ' + AR_TOTAL + ' checked';
      if (n === AR_TOTAL) {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
      } else {
        btn.disabled = true;
        btn.style.opacity = '.5';
        btn.style.cursor = 'not-allowed';
      }
    }

    function arShowStep(n) {
      [1, 2, 3].forEach(i => {
        document.getElementById('ar-step' + i).style.display = (i === n) ? 'block' : 'none';
        const dot = document.getElementById('sdot-' + i);
        dot.className = 'step-dot' + (i < n ? ' done' : i === n ? ' active' : '');
      });
    }

    function arGoStep1() { arShowStep(1); }

    function arGoStep2() {
      ['ar-block', 'ar-lot', 'ar-name', 'ar-meter', 'ar-rate', 'ar-contact'].forEach(id => {
        document.getElementById(id).value = '';
      });

      document.getElementById('ar-error').style.display = 'none';
      arShowStep(2);
    }

    function arGoStep3() {
      const block = document.getElementById('ar-block').value.trim();
      const lot = document.getElementById('ar-lot').value.trim();
      const name = document.getElementById('ar-name').value.trim();
      const meter = document.getElementById('ar-meter').value.trim();
      const rate = document.getElementById('ar-rate').value.trim();
      const contact = document.getElementById('ar-contact').value.trim();


      if (!block || !lot || !name || !meter || !rate) {
        document.getElementById('ar-error').style.display = 'block';
        return;
      }
      document.getElementById('ar-error').style.display = 'none';

      const hh = block + ' ' + lot;

      // Save to database via API
      fetch('api_add_resident.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          block_no: block,
          lot_no: lot,
          full_name: name,
          initial_meter: parseInt(meter),
          monthly_rate: parseFloat(rate),
          contact_number: contact,
          status: 'paid'
        })
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            document.getElementById('ar-success-label').textContent = hh + ' · ' + name;
            arShowStep(3);
          } else {
            document.getElementById('ar-error').textContent = '⚠️ ' + (data.error || 'Failed to save resident.');
            document.getElementById('ar-error').style.display = 'block';
          }
        })
        .catch(() => {
          document.getElementById('ar-error').textContent = '⚠️ Network error. Please try again.';
          document.getElementById('ar-error').style.display = 'block';
        });
    }

    function arAddAnother() {
      arChecked.clear();
      document.querySelectorAll('#ar-checklist li').forEach(li => {
        li.classList.remove('checked');
        li.querySelector('.check-box').textContent = '';
      });
      updateArProgress();
      arShowStep(1);
    }

    /* ============================================================
   ACTION CONTEXT MENU
============================================================ */
    function toggleMenu(btn) {
      const menu = btn.nextElementSibling;
      const isOpen = menu.classList.contains('is-open');
      closeAllMenus();
      if (!isOpen) {
        const rect = btn.getBoundingClientRect();
        if (window.innerHeight - rect.bottom < 120) menu.classList.add('drop-up');
        else menu.classList.remove('drop-up');

        menu.classList.add('is-open');
        btn.classList.add('open');
      }
    }

    function closeAllMenus() {
      document.querySelectorAll('.action-menu.is-open').forEach(m => {
        m.classList.remove('is-open');
        m.previousElementSibling.classList.remove('open');
      });
    }
    document.addEventListener('click', e => { if (!e.target.closest('.action-cell')) closeAllMenus(); });

    /* ============================================================
       ROW DATA EXTRACTOR
    ============================================================ */
    let _activeRow = null;
    let _activeId = null;

    function getRowData(actionBtn) {
      const row = actionBtn.closest('tr');
      _activeRow = row;
      _activeId = row.getAttribute('data-id');

      return {
        id: _activeId,
        token: row.getAttribute('data-token'),
        name: row.getAttribute('data-full-name'),
        block: row.getAttribute('data-block'),
        lot: row.getAttribute('data-lot'),
        address: row.getAttribute('data-block') + ' ' + row.getAttribute('data-lot'),
        contact: row.getAttribute('data-contact'),
        rate: row.getAttribute('data-rate'),
        status: row.getAttribute('data-status')
      };
    }

    function openPortal(btn) {
      const d = getRowData(btn);
      if (d.token) {
        window.open('portal.php?token=' + d.token, '_blank');
      } else {
        alert('This resident has no access token yet.');
      }
      closeAllMenus();
    }

    /* ============================================================
       EDIT RESIDENT
    ============================================================ */
    function openEditResident(btn) {
      closeAllMenus();
      const d = getRowData(btn);

      document.getElementById('er-id').value = _activeId;
      document.getElementById('er-name').value = d.name;
      document.getElementById('er-address').value = d.address;
      document.getElementById('er-contact').value = d.contact;

      openModal('modalEditResident');
    }

    function confirmEditResident() {
      const btn = document.querySelector('#modalEditResident .modal-btn-primary');
      const originalText = btn.textContent;
      btn.disabled = true; btn.textContent = 'Saving...';

      const id = document.getElementById('er-id').value;
      const name = document.getElementById('er-name').value;
      const address = document.getElementById('er-address').value;
      const contact = document.getElementById('er-contact').value;

      // Extract block/lot from address if space-separated
      const parts = address.split(' ').map(s => s.trim());
      const block = parts[0] || '';
      const lot = parts.slice(1).join(' ') || '';

      const payload = {
        id,
        full_name: name,
        block_no: block,
        lot_no: lot,
        contact_number: contact
      };

      fetch('api_edit_resident.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          // Update local UI
          if (_activeRow) {
            _activeRow.querySelector('.tx-date').textContent = name;
            _activeRow.querySelector('.tx-ref').textContent = address;
            
            // Update data attributes for next edit
            _activeRow.setAttribute('data-full-name', name);
            _activeRow.setAttribute('data-block', block);
            _activeRow.setAttribute('data-lot', lot);
            _activeRow.setAttribute('data-contact', contact);

            // Visual flash
            _activeRow.style.transition = 'background .15s';
            _activeRow.style.background = 'var(--blue-light)';
            setTimeout(() => { _activeRow.style.background = ''; }, 900);
          }
          closeModal('modalEditResident');
        } else {
          alert('Error: ' + (data.error || 'Failed to save changes.'));
        }
      })
      .catch(() => alert('Network error. Failed to save.'))
      .finally(() => {
        btn.disabled = false; btn.textContent = originalText;
      });
    }

    /* ============================================================
       DELETE RESIDENT
    ============================================================ */
    function openDeleteConfirm(btn) {
      closeAllMenus();
      const d = getRowData(btn);
      document.getElementById('dc-name').textContent = d.name;
      openModal('modalDeleteConfirm');
    }

    function confirmDelete() {
      if (!_activeId || !_activeRow) return;

      fetch('api_delete_record.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ resident_id: _activeId })
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            _activeRow.style.transition = 'opacity .3s, transform .3s';
            _activeRow.style.opacity = '0';
            _activeRow.style.transform = 'translateX(20px)';
            setTimeout(() => { _activeRow.remove(); _activeRow = null; _activeId = null; }, 310);
          } else {
            alert('Failed to delete: ' + data.error);
          }
        });

      closeModal('modalDeleteConfirm');
    }
  </script>
</body>

</html>