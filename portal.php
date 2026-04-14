<?php
require_once 'db_connect.php';

$token = $_GET['token'] ?? '';

if (!$token) {
    die("<h1>Invalid Access</h1><p>No access token provided.</p>");
}

// Fetch resident info
$stmt = $pdo->prepare("SELECT * FROM residents WHERE access_token = ?");
$stmt->execute([$token]);
$resident = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resident) {
    die("<h1>Access Denied</h1><p>Invalid or expired access token.</p>");
}

$resident_id = $resident['id'];

// Fetch billing history
$stmt2 = $pdo->prepare("SELECT * FROM billings WHERE resident_id = ? ORDER BY id DESC");
$stmt2->execute([$resident_id]);
$billings = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Calculate total unpaid balance
$unpaid_balance = 0;
foreach ($billings as $b) {
    if ($b['status'] !== 'paid') {
        $unpaid_balance += $b['amount_due'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Portal – BayanTap</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --blue: #2563eb;
            --blue-dark: #1d4ed8;
            --blue-light: #eff6ff;
            --green: #16a34a;
            --green-bg: #dcfce7;
            --red: #dc2626;
            --red-bg: #fee2e2;
            --amber: #d97706;
            --amber-bg: #fef3c7;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-500: #64748b;
            --gray-900: #0f172a;
            --white: #ffffff;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --radius: 16px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--gray-50);
            color: var(--gray-900);
            padding: 20px;
            line-height: 1.5;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            margin-bottom: 32px;
            padding: 20px 0;
        }

        .logo {
            font-size: 24px;
            font-weight: 800;
            color: var(--blue);
            margin-bottom: 4px;
        }

        .logo span {
            color: var(--gray-900);
        }

        /* Profile Card */
        .card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
            border: 1px solid var(--gray-100);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .avatar {
            width: 56px;
            height: 56px;
            background: var(--blue);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
        }

        .p-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 2px;
        }

        .p-info p {
            font-size: 0.875rem;
            color: var(--gray-500);
        }

        /* Balance Card */
        .balance-card {
            background: linear-gradient(135deg, #2563eb 0%, #1e3a8a 100%);
            color: white;
            text-align: center;
        }

        .b-label {
            font-size: 0.875rem;
            opacity: 0.8;
            margin-bottom: 4px;
        }

        .b-amount {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .b-status {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* History */
        .section-title {
            font-size: 1rem;
            font-weight: 700;
            margin: 32px 0 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bill-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid var(--gray-100);
        }

        .bill-item:last-child {
            border-bottom: none;
        }

        .bill-info h4 {
            font-size: 0.9375rem;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .bill-info p {
            font-size: 0.75rem;
            color: var(--gray-500);
        }

        .bill-meta {
            text-align: right;
        }

        .bill-amount {
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-paid {
            background: var(--green-bg);
            color: var(--green);
        }

        .status-unpaid {
            background: var(--red-bg);
            color: var(--red);
        }

        .status-pending {
            background: var(--amber-bg);
            color: var(--amber);
        }

        footer {
            text-align: center;
            padding: 40px 0;
            color: var(--gray-500);
            font-size: 0.75rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">💧 Bayan<span>Tap</span></div>
            <p>Marcos Village Water District</p>
        </header>

        <div class="card balance-card">
            <div class="b-label">Total Outstanding Balance</div>
            <div class="b-amount">₱<?= number_format($unpaid_balance, 2) ?></div>
            <div class="b-status"><?= $unpaid_balance > 0 ? 'Payment Required' : 'Account Current' ?></div>
        </div>

        <div class="card">
            <div class="profile-header">
                <div class="avatar"><?= mb_substr($resident['full_name'], 0, 1) ?></div>
                <div class="p-info">
                    <h1><?= htmlspecialchars($resident['full_name']) ?></h1>
                    <p><?= htmlspecialchars($resident['block_no'] . ' ' . $resident['lot_no']) ?> · Resident Account</p>
                </div>
            </div>
            <div style="font-size: 0.875rem; color: var(--gray-500); line-height: 1.6;">
                <div style="display:flex; justify-content:space-between; margin-bottom: 8px;">
                    <span>Water Rate (per m³):</span>
                    <span style="color: var(--gray-900); font-weight: 600;">₱33.70</span>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span>Member Since:</span>
                    <span
                        style="color: var(--gray-900); font-weight: 600;"><?= date('M Y', strtotime($resident['created_at'])) ?></span>
                </div>
            </div>
        </div>

        <h3 class="section-title">Billing History</h3>
        <div class="card" style="padding: 0;">
            <?php foreach ($billings as $b): ?>
                <div class="bill-item">
                    <div class="bill-info">
                        <h4><?= htmlspecialchars($b['billing_month']) ?></h4>
                        <p>Usage: <?= $b['usage_m3'] ?> m³ (<?= $b['previous_reading'] ?> → <?= $b['current_reading'] ?>)
                        </p>
                    </div>
                    <div class="bill-meta">
                        <div class="bill-amount">₱<?= number_format($b['amount_due'], 2) ?></div>
                        <span class="status-badge status-<?= $b['status'] ?>"><?= strtoupper($b['status']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <footer>
            <p>© 2026 BayanTap Marcos Village Water District.</p>
            <p>This is a secure lookup page. Do not share your QR code or link with others.</p>
        </footer>
    </div>
</body>

</html>