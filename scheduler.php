<?php
// scheduler.php - run scheduled tasks (call from system cron)
require 'db.php';
require 'helpers.php';

$today = date('Y-m-d');

// 1) Document expiry alerts (next 30 days)
$stmt = $pdo->prepare('SELECT d.*, u.name, u.email FROM documents d JOIN employees e ON d.owner_type = "employee" AND d.owner_id = e.id JOIN users u ON e.user_id = u.id WHERE d.expiry_date IS NOT NULL AND d.expiry_date BETWEEN ? AND ?');
$stmt->execute([$today, date('Y-m-d', strtotime('+30 days'))]);
$soon = $stmt->fetchAll();
foreach ($soon as $s) {
    // For prototype: just insert an audit log as an alert
    $pdo->prepare('INSERT INTO audit_logs (user_id,model_type,model_id,action,changes,ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([$s['user_id'],'document',$s['id'],'expiry_alert',json_encode(['expiry_date'=>$s['expiry_date']]),'127.0.0.1']);
}

// 2) Invoice reminders - find overdue invoices and add audit logs
$stmt = $pdo->prepare('SELECT * FROM invoices WHERE due_date < ? AND status != "paid"');
$stmt->execute([$today]);
$overdue = $stmt->fetchAll();
foreach ($overdue as $inv) {
    $pdo->prepare('INSERT INTO audit_logs (user_id,model_type,model_id,action,changes,ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([null,'invoice',$inv['id'],'overdue_reminder',json_encode(['due_date'=>$inv['due_date']]),'127.0.0.1']);
}

// 3) Payroll reminder for end-of-month (simple)
if (date('j') >= 25) {
    $pdo->prepare('INSERT INTO audit_logs (user_id,model_type,model_id,action,changes,ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([null,'system',0,'monthly_payroll_reminder',json_encode(['date'=>date('Y-m-d')]),'127.0.0.1']);
}

echo "Scheduler executed at ".date('c').PHP_EOL;
