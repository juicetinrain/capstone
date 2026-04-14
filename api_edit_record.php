<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

try {
    $pdo->beginTransaction();

    // Update resident name
    $stmt = $pdo->prepare("UPDATE residents SET full_name = ? WHERE id = ?");
    $stmt->execute([
        $data['full_name'] ?? '',
        $data['resident_id']
    ]);

    // Update billing details
    $paid_date = null;
    $receipt_no = null;
    if ($data['status'] === 'paid') {
        $paid_date = date('Y-m-d H:i:s');
        $receipt_no = 'MV-' . date('Y') . '-' . str_pad($data['billing_id'], 4, '0', STR_PAD_LEFT);
        
        // Also add a transaction record if marked as paid directly (optional but good for history)
        $txStmt = $pdo->prepare("INSERT IGNORE INTO transactions (receipt_no, resident_id, amount_paid, treasurer_id) VALUES (?, ?, ?, ?)");
        $txStmt->execute([
            $receipt_no,
            $data['resident_id'],
            $data['amount_due'],
            $_SESSION['user_id']
        ]);
    }

    $stmt2 = $pdo->prepare("UPDATE billings SET previous_reading = ?, current_reading = ?, usage_m3 = ?, amount_due = ?, status = ?, paid_date = ?, receipt_no = ? WHERE id = ?");
    $stmt2->execute([
        (float)($data['previous_reading'] ?? 0),
        (float)($data['current_reading'] ?? 0),
        (float)($data['usage_m3'] ?? 0),
        (float)($data['amount_due'] ?? 0),
        $data['status'] ?? 'unpaid',
        $paid_date,
        $receipt_no,
        $data['billing_id']
    ]);

    // AUTO-GENERATE NEXT MONTH IF PAID OR STARTED
    if ($data['status'] === 'paid' || $data['status'] === 'started') {
        // 1. Get current month
        $mStmt = $pdo->prepare("SELECT billing_month FROM billings WHERE id = ?");
        $mStmt->execute([$data['billing_id']]);
        $current_month_str = $mStmt->fetchColumn();

        if ($current_month_str) {
            // 2. Calculate next month (e.g. "Apr 2026" -> "May 2026")
            $dateObj = DateTime::createFromFormat('M Y', $current_month_str);
            if ($dateObj) {
                $dateObj->modify('+1 month');
                $next_month_str = $dateObj->format('M Y');

                // 3. Check if next month already exists for this resident
                $checkStmt = $pdo->prepare("SELECT id FROM billings WHERE resident_id = ? AND billing_month = ?");
                $checkStmt->execute([$data['resident_id'], $next_month_str]);
                
                if (!$checkStmt->fetch()) {
                    // 4. Create new record
                    $genStmt = $pdo->prepare("INSERT INTO billings (resident_id, billing_month, previous_reading, current_reading, usage_m3, amount_due, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $genStmt->execute([
                        $data['resident_id'],
                        $next_month_str,
                        (float)$data['current_reading'], // previous reading for next month
                        (float)$data['current_reading'], // initial current reading
                        0,
                        0,
                        'pending'
                    ]);
                }
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
