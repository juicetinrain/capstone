<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Receipt History – BayanTap Treasurer Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --blue:       #2563eb;
    --blue-light: #eff6ff;
    --teal:       #0ea5e9;
    --green:      #16a34a;
    --green-bg:   #dcfce7;
    --red:        #dc2626;
    --red-bg:     #fee2e2;
    --amber:      #d97706;
    --amber-bg:   #fef3c7;
    --gray-50:    #f8fafc;
    --gray-100:   #f1f5f9;
    --gray-200:   #e2e8f0;
    --gray-400:   #94a3b8;
    --gray-500:   #64748b;
    --gray-700:   #334155;
    --gray-900:   #0f172a;
    --white:      #ffffff;
    --shadow-sm:  0 1px 3px rgba(0,0,0,.08);
    --shadow-md:  0 4px 16px rgba(0,0,0,.10);
    --shadow-lg:  0 8px 32px rgba(0,0,0,.13);
    --radius:     14px;
    --radius-sm:  8px;
  }
 
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--gray-50);
    color: var(--gray-900);
    min-height: 100vh;
  }
 
  /* ── NAV ── */
  nav {
    background: var(--white);
    border-bottom: 1px solid var(--gray-200);
    padding: 0 clamp(16px, 4vw, 48px);
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: var(--shadow-sm);
  }
  .nav-brand { display: flex; align-items: center; gap: 10px; }
  .nav-logo {
    width: 44px; height: 44px;
    background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
  }
  .nav-text h1 { font-size: 1.25rem; font-weight: 800; color: var(--gray-900); }
  .nav-text p  { font-size: .73rem; color: var(--gray-500); font-weight: 500; margin-top: 1px; }
 
  .nav-right { display: flex; align-items: center; gap: 14px; }
  .portal-info { text-align: right; }
  .portal-info .label { font-weight: 700; font-size: .9rem; color: var(--gray-900); }
  .portal-info .month { font-size: .75rem; color: var(--gray-500); }
  .nav-badge {
    width: 40px; height: 40px; border-radius: 50%;
    background: linear-gradient(135deg,#f97316,#ef4444);
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
  }
  .btn-logout {
    background: var(--blue);
    color: var(--white);
    border: none;
    padding: 9px 20px;
    border-radius: 9px;
    font-family: inherit;
    font-weight: 700;
    font-size: .85rem;
    cursor: pointer;
    transition: background .2s;
    white-space: nowrap;
  }
  .btn-logout:hover { background: #1d4ed8; }
 
  /* ── HERO BANNER ── */
  .hero {
    background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 55%, #1e3a8a 100%);
    padding: clamp(24px,4vw,40px) clamp(16px,4vw,48px);
    position: relative;
    overflow: hidden;
  }
  .hero::before {
    content: '';
    position: absolute; inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='20'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }
  .hero-content {
    position: relative;
    color: var(--white);
  }
  .hero h1 { font-size: clamp(1.8rem, 5vw, 2.8rem); font-weight: 800; margin-bottom: 8px; }
  .hero p { font-size: 1rem; opacity: .95; }
 
  /* ── MAIN CONTENT ── */
  .main { padding: clamp(16px,3vw,32px) clamp(16px,4vw,48px); }
 
  /* Search + Filters */
  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
  }
  .search-wrap {
    flex: 1 1 260px;
    position: relative;
  }
  .search-wrap svg {
    position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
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
  .search-wrap input:focus { border-color: var(--blue); }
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
  .filter-btn:hover { border-color: var(--blue); background: var(--blue-light); }
 
  /* ── TABLE CARD ── */
  .table-card {
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow-md);
    overflow: hidden;
  }
  .table-card-header {
    padding: 18px 22px 14px;
    border-bottom: 1px solid var(--gray-100);
  }
  .table-card-header h2 { font-size: 1rem; font-weight: 700; }
  .table-card-header p  { font-size: .76rem; color: var(--gray-500); margin-top: 2px; }
 
  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; min-width: 520px; }
  thead th {
    padding: 10px 14px;
    font-size: .7rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .06em;
    color: var(--gray-500);
    background: var(--gray-50);
    text-align: left;
    white-space: nowrap;
  }
  tbody tr { border-top: 1px solid var(--gray-100); transition: background .15s; }
  tbody tr:hover { background: var(--gray-50); }
  tbody td { padding: 12px 14px; vertical-align: middle; }
 
  .receipt-chip {
    width: auto;
    padding: 4px 10px;
    border-radius: 6px;
    background: var(--blue-light);
    color: var(--blue);
    font-size: .75rem;
    font-weight: 700;
    font-family: 'DM Mono', monospace;
  }
  .receipt-no { font-size: .82rem; font-weight: 700; color: var(--gray-900); }
  .receipt-date { font-size: .85rem; color: var(--gray-700); }
  .receipt-date .time { font-size: .72rem; color: var(--gray-400); display: block; margin-top: 2px; }
  .hh-cell { display: flex; align-items: center; gap: 8px; }
  .hh-id { font-size: .82rem; font-weight: 700; color: var(--gray-900); }
  .hh-detail { font-size: .72rem; color: var(--gray-400); }
  .resident-name { font-size: .85rem; font-weight: 600; color: var(--gray-900); }
  .amount-cell { font-size: .9rem; font-weight: 700; color: var(--gray-900); }
  .status-chip {
    display: inline-flex; align-items: center; justify-content: center;
    padding: 4px 10px; border-radius: 20px;
    font-size: .7rem; font-weight: 700; letter-spacing: .04em;
  }
  .chip-paid   { background: var(--green-bg); color: var(--green); }
  .chip-unpaid { background: var(--red-bg); color: var(--red); }
 
  .action-btn {
    background: transparent; border: none; cursor: pointer;
    color: var(--gray-400); font-size: 18px; padding: 4px;
    border-radius: 6px; transition: background .15s, color .15s;
  }
  .action-btn:hover { background: var(--gray-100); color: var(--blue); }
 
  /* ── EMPTY STATE ── */
  .empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--gray-500);
  }
  .empty-state-icon { font-size: 3rem; margin-bottom: 12px; }
  .empty-state h3 { font-size: 1rem; font-weight: 700; margin-bottom: 4px; color: var(--gray-700); }
  .empty-state p { font-size: .85rem; }
 
  /* ── RESPONSIVE BREAKPOINTS ── */
  @media (max-width: 900px) {
    .hero h1 { font-size: 2rem; }
  }
 
  @media (max-width: 640px) {
    nav { height: auto; padding: 10px 16px; flex-wrap: wrap; gap: 10px; }
    .portal-info { display: none; }
    .nav-badge   { display: none; }
    .hero h1 { font-size: 1.5rem; }
    .toolbar     { flex-direction: column; }
    .filter-btn  { width: 100%; }
    table { min-width: 100%; }
  }
 
  @media (max-width: 420px) {
    .nav-text h1 { font-size: 1.1rem; }
    .hero h1 { font-size: 1.3rem; }
  }
</style>
</head>
<body>
 
<!-- NAV -->
<nav>
  <div class="nav-brand">
    <div class="nav-logo">💧</div>
    <div class="nav-text">
      <h1>BayanTap</h1>
      <p>Marcos Village Water District</p>
    </div>
  </div>
  <div class="nav-right">
    <div class="portal-info">
      <div class="label">Treasurer Portal</div>
      <div class="month">April 2026</div>
    </div>
    <div class="nav-badge">🏅</div>
    <button class="btn-logout">Log Out</button>
  </div>
</nav>
 
<!-- HERO -->
<div class="hero">
  <div class="hero-content">
    <h1>Receipt History</h1>
    <p>View and manage all payment receipts issued by the water district</p>
  </div>
</div>
 
<!-- MAIN -->
<div class="main">
 
  <!-- Toolbar -->
  <div class="toolbar">
    <div class="search-wrap">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" placeholder="Search by receipt number, name, or household…">
    </div>
    <button class="filter-btn">All Status ▾</button>
    <button class="filter-btn">All Months ▾</button>
    <button class="filter-btn">Export ▾</button>
  </div>
 
  <!-- Receipt History Table Card -->
  <div class="table-card">
    <div class="table-card-header">
      <h2>Receipt History</h2>
      <p>All issued receipts · Marcos Village</p>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Receipt No</th>
            <th>Date</th>
            <th>Household</th>
            <th>Name</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><span class="receipt-chip">MV-2026-0156</span></td>
            <td><div class="receipt-date">January 20, 2026<span class="time">2:45 PM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 15 Lot 2</span></div></td>
            <td><span class="resident-name">Janella Ashley Gomez</span></td>
            <td><span class="amount-cell">₱800.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2026-0155</span></td>
            <td><div class="receipt-date">January 19, 2026<span class="time">10:30 AM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 9 Lot 2</span></div></td>
            <td><span class="resident-name">Justin Basco</span></td>
            <td><span class="amount-cell">₱575.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2026-0154</span></td>
            <td><div class="receipt-date">January 15, 2026<span class="time">1:20 PM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 15 Lot 7</span></div></td>
            <td><span class="resident-name">Ronald Barangay</span></td>
            <td><span class="amount-cell">₱650.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2026-0153</span></td>
            <td><div class="receipt-date">January 15, 2026<span class="time">11:15 AM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 4 Lot 1</span></div></td>
            <td><span class="resident-name">Aliyah Macapagal</span></td>
            <td><span class="amount-cell">₱320.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2026-0152</span></td>
            <td><div class="receipt-date">January 11, 2026<span class="time">3:50 PM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 08 Lot 3</span></div></td>
            <td><span class="resident-name">James Tanglao</span></td>
            <td><span class="amount-cell">₱885.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2025-0151</span></td>
            <td><div class="receipt-date">December 28, 2025<span class="time">9:45 AM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 5 Lot 4</span></div></td>
            <td><span class="resident-name">Ian Reyes</span></td>
            <td><span class="amount-cell">₱745.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
          <tr>
            <td><span class="receipt-chip">MV-2025-0150</span></td>
            <td><div class="receipt-date">December 22, 2025<span class="time">2:15 PM</span></div></td>
            <td><div class="hh-cell"><span class="hh-id">Blk 12 Lot 5</span></div></td>
            <td><span class="resident-name">Rafael Laquian</span></td>
            <td><span class="amount-cell">₱520.00</span></td>
            <td><span class="status-chip chip-paid">PAID</span></td>
            <td><button class="action-btn" title="View">⋯</button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
 
</div>

</body>
</html>
