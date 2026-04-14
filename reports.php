<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'db_connect.php';

// Handlers for month/year dropdowns
$stmtMonths = $pdo->query("SELECT DISTINCT billing_month FROM billings ORDER BY STR_TO_DATE(CONCAT('01 ', billing_month), '%d %b %Y') ASC");
$db_months = $stmtMonths->fetchAll(PDO::FETCH_COLUMN);
$available_months = $db_months ?: [date('M Y')];

$selected_month = $_GET['month'] ?? ($available_months[0] ?? date('M Y'));
$selected_year = $_GET['year'] ?? (explode(' ', $selected_month)[1] ?? '2026');

// KPI: Total Revenue (from transactions)
$stmtRev = $pdo->prepare("
  SELECT SUM(amount_paid) as total_revenue 
  FROM transactions 
  WHERE DATE_FORMAT(payment_date, '%b %Y') = ?
");
$stmtRev->execute([$selected_month]);
$total_revenue = $stmtRev->fetchColumn() ?: 0.00;

// KPI: Collection Rate & Outstanding Logic
$stmtColl = $pdo->prepare("
  SELECT 
    COUNT(*) as total_bills,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_bills,
    SUM(CASE WHEN status != 'paid' THEN amount_due ELSE 0 END) as outstanding_amount
  FROM billings 
  WHERE billing_month = ?
");
$stmtColl->execute([$selected_month]);
$collData = $stmtColl->fetch(PDO::FETCH_ASSOC);

$total_bills = (int)($collData['total_bills'] ?? 0);
$paid_bills = (int)($collData['paid_bills'] ?? 0);
$outstanding_amount = (float)($collData['outstanding_amount'] ?? 0);
$collection_rate = $total_bills > 0 ? round(($paid_bills / $total_bills) * 100, 1) : 0;

// KPI: Active Connections
$active_connections = $pdo->query("SELECT COUNT(*) FROM residents")->fetchColumn();

// Data Tables: Top Consumers
$stmtTop = $pdo->prepare("
  SELECT b.usage_m3, b.amount_due, r.full_name, r.block_no, r.lot_no 
  FROM billings b
  JOIN residents r ON b.resident_id = r.id
  WHERE b.billing_month = ? 
  ORDER BY b.usage_m3 DESC LIMIT 5
");
$stmtTop->execute([$selected_month]);
$top_consumers = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

// Data Tables: Delinquent Accounts
$stmtUnpaid = $pdo->prepare("
  SELECT b.amount_due, b.billing_month, r.full_name, r.block_no, r.lot_no, r.contact_number
  FROM billings b
  JOIN residents r ON b.resident_id = r.id
  WHERE b.billing_month = ? AND b.status IN ('unpaid', 'pending')
  ORDER BY b.amount_due DESC LIMIT 5
");
$stmtUnpaid->execute([$selected_month]);
$delinquent_accounts = $stmtUnpaid->fetchAll(PDO::FETCH_ASSOC);

// Chart Data: Payment Status
$stmtStatusPie = $pdo->prepare("
  SELECT status, COUNT(*) as count 
  FROM billings 
  WHERE billing_month = ? 
  GROUP BY status
");
$stmtStatusPie->execute([$selected_month]);
$pie_data_raw = $stmtStatusPie->fetchAll(PDO::FETCH_ASSOC);
$pie_data = ['paid' => 0, 'unpaid' => 0, 'pending' => 0];
foreach($pie_data_raw as $row) {
    if(isset($pie_data[$row['status']])) {
        $pie_data[$row['status']] = $row['count'];
    }
}

// Chart Data: Revenue Trend (Last 6 Months)
// Complex query to get last 6 months ordered correctly
$stmtTrend = $pdo->query("
  SELECT DATE_FORMAT(payment_date, '%b %Y') as month, SUM(amount_paid) as revenue 
  FROM transactions 
  GROUP BY DATE_FORMAT(payment_date, '%b %Y'), DATE_FORMAT(payment_date, '%Y-%m')
  ORDER BY DATE_FORMAT(payment_date, '%Y-%m') ASC
  LIMIT 6
");
$trend_data_raw = $stmtTrend->fetchAll(PDO::FETCH_ASSOC);
$trend_labels = [];
$trend_values = [];
foreach($trend_data_raw as $row) {
    $trend_labels[] = $row['month'];
    $trend_values[] = (float)$row['revenue'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BayanTap – Reports & Analytics</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css?v=4">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* Additions for charts and reports specific styling */
    .dashboard-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 24px;
      margin-bottom: 24px;
    }
    
    .dashboard-grid.halves {
      grid-template-columns: 1fr 1fr;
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
    
    .chart-card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      padding: 24px;
      position: relative;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .chart-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }
    
    .chart-card-header {
      margin-bottom: 20px;
    }
    
    .chart-card-header h3 {
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--gray-900);
      letter-spacing: -0.01em;
    }
    
    .chart-card-header p {
      font-size: 0.85rem;
      color: var(--gray-500);
      margin-top: 6px;
    }

    .canvas-container {
      position: relative;
      width: 100%;
      height: 300px;
    }

    .canvas-container-pie {
      height: 250px;
      display: flex;
      justify-content: center;
    }
    
    /* Summary Grid Expansion */
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 24px;
      margin-bottom: 32px;
    }
    
    .summary-card {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      padding: 24px;
      position: relative;
      min-width: 0;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      cursor: default;
    }
    
    .summary-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-md);
    }
    
    .summary-label {
      font-size: 0.8rem;
      font-weight: 700;
      text-transform: uppercase;
      color: var(--gray-500);
      letter-spacing: 0.05em;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    .summary-value {
      font-size: 2rem;
      font-weight: 800;
      color: var(--gray-900);
      letter-spacing: -0.02em;
      word-wrap: break-word;
    }
    
    .summary-sub {
      font-size: 0.8rem;
      color: var(--gray-400);
      margin-top: 8px;
      font-weight: 500;
      word-wrap: break-word;
    }
    
    .table-section {
       background: var(--white);
       border-radius: var(--radius);
       box-shadow: var(--shadow-sm);
       overflow-x: auto;
       margin-bottom: 24px;
       transition: box-shadow 0.2s ease;
    }

    .table-section:hover {
       box-shadow: var(--shadow-md);
    }

    .table-section-header {
        padding: 16px 20px;
        border-bottom: 1px solid var(--gray-100);
    }
    
    .table-section-header h3 {
        font-size: 1.05rem;
        font-weight: 700;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .data-table th, .data-table td {
        padding: 16px 20px;
        text-align: left;
        border-bottom: 1px solid var(--gray-100);
        font-size: 0.9rem;
    }
    
    .data-table th {
        background: var(--gray-50);
        font-weight: 700;
        color: var(--gray-500);
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
    }
    
    .data-table tr {
        transition: background 0.15s ease;
    }

    .data-table tr:hover td {
        background: var(--gray-50);
    }

    .data-table tr:last-child td {
        border-bottom: none;
    }

    .controls-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }
    
    .export-action-btn {
        background: var(--blue);
        color: var(--white);
        border: none;
        padding: 10px 20px;
        border-radius: var(--radius-sm);
        font-weight: 700;
        font-family: inherit;
        font-size: 0.9rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        transition: all 0.2s ease;
    }

    .export-action-btn:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
        box-shadow: 0 6px 8px -1px rgba(37, 99, 235, 0.3);
    }

    .filter-select.large {
        padding: 10px 16px;
        font-size: 0.95rem;
        font-weight: 600;
        border-radius: var(--radius-sm);
        border: 1.5px solid var(--gray-200);
        background: var(--white);
        cursor: pointer;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    
    .filter-select.large:hover, .filter-select.large:focus {
        border-color: var(--blue);
        box-shadow: 0 0 0 3px var(--blue-light);
        outline: none;
    }

    @media (max-width: 900px) {
        .dashboard-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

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
        <a class="nav-link" href="residents.php">
          <span class="nl-icon">👥</span> Residents
        </a>
        <a class="nav-link" href="transaction.php">
          <span class="nl-icon">💳</span> Transactions
        </a>
        <a class="nav-link" href="billings.php">
          <span class="nl-icon">🧾</span> Billing
        </a>
        <a class="nav-link active" href="reports.php">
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
      <a class="drawer-link" href="residents.php"><span class="dl-icon">👥</span> Residents</a>
      <a class="drawer-link" href="transaction.php"><span class="dl-icon">💳</span> Transactions</a>
      <a class="drawer-link" href="billings.php">
        <span class="dl-icon">🧾</span> Billing
        <span class="dl-badge">3</span>
      </a>
      <a class="drawer-link active" href="reports.php"><span class="dl-icon">📊</span> Reports</a>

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

  <div class="page-header">
    <div class="page-title-section">
      <h1 class="page-title">Reports & Analytics</h1>
      <p class="page-subtitle">Track collections, revenue trends, and operational metrics.</p>
    </div>
  </div>

  <div class="main">
    
    <div class="controls-wrapper">
        <form method="GET" class="filter-form">
            <label style="font-weight: 700; color: var(--gray-700); font-size: 0.9rem;">Report Period:</label>
            <select name="month" class="filter-select large" onchange="this.form.submit()">
                <?php foreach($available_months as $m): ?>
                    <option value="<?= htmlspecialchars($m) ?>" <?= $m === $selected_month ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="export-action-btn" onclick="window.print()">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h2"></path><polyline points="12 15 12 21 16 19"></polyline><rect x="5" y="3" width="14" height="8"></rect></svg>
            Export PDF
        </button>
    </div>

    <!-- KPI Summary Grid -->
    <div class="summary-grid">
      <div class="summary-card">
        <div class="summary-label"><span>💰</span> Total Revenue</div>
        <div class="summary-value" style="color:var(--green);">₱<?= number_format($total_revenue, 2) ?></div>
        <div class="summary-sub">Collected in <?= htmlspecialchars($selected_month) ?></div>
      </div>
      <div class="summary-card">
        <div class="summary-label"><span>📈</span> Collection Rate</div>
        <div class="summary-value"><?= $collection_rate ?>%</div>
        <div class="summary-sub"><?= $paid_bills ?> out of <?= $total_bills ?> bills paid</div>
      </div>
      <div class="summary-card">
        <div class="summary-label"><span>⚠️</span> Outstanding Balance</div>
        <div class="summary-value" style="color:var(--red);">₱<?= number_format($outstanding_amount, 2) ?></div>
        <div class="summary-sub">Unpaid dues pending</div>
      </div>
      <div class="summary-card">
        <div class="summary-label"><span>🔗</span> Active Connections</div>
        <div class="summary-value"><?= number_format($active_connections) ?></div>
        <div class="summary-sub">Registered households</div>
      </div>
    </div>

    <!-- Charts Grid -->
    <div class="dashboard-grid">
      <!-- Revenue Trend Chart -->
      <div class="chart-card">
        <div class="chart-card-header">
            <h3>Revenue Trend</h3>
            <p>Collections across the last 6 months</p>
        </div>
        <div class="canvas-container">
            <canvas id="trendChart"></canvas>
        </div>
      </div>

      <!-- Payment Status Doughnut Chart -->
      <div class="chart-card">
        <div class="chart-card-header">
            <h3>Payment Status</h3>
            <p><?= htmlspecialchars($selected_month) ?> Billing Cycle</p>
        </div>
        <div class="canvas-container canvas-container-pie">
            <canvas id="statusChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Data Tables Grid -->
    <div class="dashboard-grid halves">
        <!-- Top Consumers -->
        <div class="table-section">
            <div class="table-section-header">
                <h3>💧 Top Water Consumers</h3>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Resident</th>
                        <th style="width: 25%;">Household</th>
                        <th style="width: 15%; text-align: right;">Usage (m³)</th>
                        <th style="width: 20%; text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($top_consumers)): ?>
                        <tr><td colspan="4" style="text-align:center;">No data found.</td></tr>
                    <?php else: ?>
                        <?php foreach($top_consumers as $row): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></td>
                            <td style="color:var(--gray-500);"><?= htmlspecialchars($row['block_no'] . ' ' . $row['lot_no']) ?></td>
                            <td style="text-align: right; color:var(--blue); font-weight:700;"><?= htmlspecialchars($row['usage_m3']) ?> m³</td>
                            <td style="text-align: right;">₱<?= number_format($row['amount_due'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Delinquent Accounts -->
        <div class="table-section">
            <div class="table-section-header">
                <h3 style="color:var(--red);">⚠️ Delinquent Accounts</h3>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 50%;">Resident</th>
                        <th style="width: 25%;">Contact</th>
                        <th style="width: 25%; text-align: right;">Total Owed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($delinquent_accounts)): ?>
                        <tr><td colspan="3" style="text-align:center;">All accounts paid!</td></tr>
                    <?php else: ?>
                        <?php foreach($delinquent_accounts as $row): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;"><?= htmlspecialchars($row['full_name']) ?></div>
                                <div style="font-size:0.75rem; color:var(--gray-500);"><?= htmlspecialchars($row['block_no'] . ' ' . $row['lot_no']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($row['contact_number'] ?: 'N/A') ?></td>
                            <td style="text-align: right; color:var(--red); font-weight:700;">₱<?= number_format($row['amount_due'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
  </div>

  <script>
    /* ── Notification dropdown ── */
    function toggleNotif() {
      const dd = document.getElementById('notifDropdown');
      if(!dd) return;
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
      if(!dd || !btn) return;
      const isOpen = dd.classList.contains('is-open');
      closeAllDropdowns();
      if (!isOpen) {
        dd.classList.add('is-open');
        btn.classList.add('open');
      }
    }
    function closeUserMenu() {
      if(document.getElementById('userDropdown')) document.getElementById('userDropdown').classList.remove('is-open');
      if(document.getElementById('userMenuBtn')) document.getElementById('userMenuBtn').classList.remove('open');
    }

    function closeAllDropdowns() {
      if(document.getElementById('notifDropdown')) document.getElementById('notifDropdown').classList.remove('is-open');
      if(document.getElementById('userDropdown')) document.getElementById('userDropdown').classList.remove('is-open');
      if(document.getElementById('userMenuBtn')) document.getElementById('userMenuBtn').classList.remove('open');
      if(document.getElementById('notifBtn')) document.getElementById('notifBtn').style.background = '';
    }

    /* Close dropdowns on outside click */
    document.addEventListener('click', function (e) {
      if (!e.target.closest('nav')) closeAllDropdowns();
    });

    /* ── Hamburger / mobile drawer ── */
    function toggleDrawer() {
      const drawer = document.getElementById('mobileDrawer');
      const ham = document.getElementById('hamburger');
      if(!drawer || !ham) return;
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
      if(document.getElementById('mobileDrawer')) document.getElementById('mobileDrawer').classList.remove('is-open');
      if(document.getElementById('hamburger')) document.getElementById('hamburger').classList.remove('open');
    }

    /* Close drawer on Escape */
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') { closeAllDropdowns(); closeDrawer(); }
    });

    // Theme colors
    const colors = {
        blue: '#2563eb',
        blueLight: '#dbeafe',
        green: '#16a34a',
        greenLight: '#dcfce7',
        red: '#dc2626',
        amber: '#d97706',
        gray: '#f1f5f9'
    };

    // Initialize Revenue Trend Chart
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($trend_labels) ?>,
            datasets: [{
                label: 'Revenue (₱)',
                data: <?= json_encode($trend_values) ?>,
                backgroundColor: colors.blue,
                borderRadius: 4,
                barThickness: 24
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return '₱ ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: colors.gray },
                    ticks: {
                        callback: function(value) { return '₱' + value; }
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // Initialize Status Doughnut Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Unpaid', 'Pending'],
            datasets: [{
                data: [
                    <?= $pie_data['paid'] ?>, 
                    <?= $pie_data['unpaid'] ?>, 
                    <?= $pie_data['pending'] ?>
                ],
                backgroundColor: [colors.green, colors.red, colors.amber],
                borderWidth: 0,
                cutout: '70%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, usePointStyle: true, font: { family: "'Plus Jakarta Sans', sans-serif" } }
                }
            }
        }
    });
  </script>
</body>
</html>
