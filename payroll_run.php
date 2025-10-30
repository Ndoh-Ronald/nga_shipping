<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';
require_role('admin');

function get_current_tax_rate($pdo) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare('SELECT * FROM tax_rates WHERE (effective_from IS NULL OR effective_from <= ?) AND (effective_to IS NULL OR effective_to >= ?) ORDER BY id DESC LIMIT 1');
    $stmt->execute([$today,$today]);
    $r = $stmt->fetch();
    return $r ? floatval($r['percentage']) : 10.0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = intval($_POST['employee_id']);
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    if (!$employee_id || !$start || !$end) { flash_set('error','Fill fields'); header('Location: payroll_run.php'); exit; }

    // 1) gather deployments for employee in period
    $stmt = $pdo->prepare('SELECT d.* FROM deployments d WHERE d.employee_id = ? AND NOT (d.end_date < ? OR d.start_date > ?)');
    $stmt->execute([$employee_id,$start,$end]);
    $deploys = $stmt->fetchAll();

    // 2) calculate gross from linked contract_line_items for those contracts
    $gross = 0.0;
    foreach ($deploys as $d) {
        // find contract line items
        if (empty($d['contract_id'])) continue;
        $stmt = $pdo->prepare('SELECT qty,unit_rate,cost_rate FROM contract_line_items WHERE contract_id = ?');
        $stmt->execute([$d['contract_id']]);
        $lines = $stmt->fetchAll();
        foreach ($lines as $l) {
            $gross += floatval($l['qty']) * floatval($l['unit_rate']);
        }
    }

    // If there were no deployments or line items, fallback: try timesheets hours * assumed rate
    if ($gross <= 0) {
        $stmt = $pdo->prepare('SELECT SUM(hours) as hrs, SUM(overtime_hours) as ohrs FROM timesheets t JOIN deployments d ON t.deployment_id = d.id WHERE d.employee_id = ? AND t.work_date BETWEEN ? AND ?');
        $stmt->execute([$employee_id,$start,$end]);
        $ts = $stmt->fetch();
        $hours = floatval($ts['hrs'] ?? 0);
        $overtime = floatval($ts['ohrs'] ?? 0);
        $assumed_rate = 10.0; // default - change per your rules
        $gross = ($hours * $assumed_rate) + ($overtime * $assumed_rate * 1.5);
    }

    // taxes
    $taxPercent = get_current_tax_rate($pdo);
    $tax = round($gross * ($taxPercent/100), 2);

    // deductions example (pension etc.)
    $deductions = round($gross * 0.05, 2);

    // employer contributions (e.g., benefits)
    $employer_contrib = round($gross * 0.10, 2);

    $net = round($gross - $tax - $deductions, 2);
    $full_employee_cost = round($gross + $employer_contrib, 2);

    // save payroll
    $stmt = $pdo->prepare('INSERT INTO payrolls (employee_id,period_start,period_end,gross,taxes,deductions,net,employer_cost,metadata) VALUES (?,?,?,?,?,?,?,?,?)');
    $meta = json_encode(['computed_at'=>date('c')]);
    $stmt->execute([$employee_id,$start,$end,$gross,$tax,$deductions,$net,$full_employee_cost,$meta]);
    $payroll_id = $pdo->lastInsertId();

    // optionally compute profit for associated contracts
    $profitSummary = [];
    foreach ($deploys as $d) {
        if (empty($d['contract_id'])) continue;
        $stmt = $pdo->prepare('SELECT SUM(qty*unit_rate) as revenue, SUM(qty*cost_rate) as cost FROM contract_line_items WHERE contract_id = ?');
        $stmt->execute([$d['contract_id']]);
        $c = $stmt->fetch();
        $revenue = floatval($c['revenue'] ?? 0);
        $cost = floatval($c['cost'] ?? 0);
        $taxOnRevenue = round($revenue * ($taxPercent/100),2);
        $profit = round($revenue - ($cost + $taxOnRevenue),2);
        $profitSummary[] = [
            'contract_id' => $d['contract_id'],
            'revenue' => $revenue,
            'cost' => $cost,
            'tax' => $taxOnRevenue,
            'profit' => $profit
        ];
    }

    flash_set('success', "Payroll #{$payroll_id} computed: gross={$gross}, net={$net}, taxes={$tax}. See profit summary below.");
    // render result below
}
?>

<h2>Run Payroll</h2>
<form method="post">
  <label>Employee ID</label><input name="employee_id" type="number" required>
  <label>Period start</label><input name="start_date" type="date" required>
  <label>Period end</label><input name="end_date" type="date" required>
  <div><button class="button" type="submit">Run Payroll</button></div>
</form>

<?php
if (!empty($payroll_id)) {
    echo "<h3>Payroll #".htmlspecialchars($payroll_id)."</h3>";
    echo "<p>Gross: {$gross} — Taxes: {$tax} — Deductions: {$deductions} — Net: {$net} — Employer cost: {$full_employee_cost}</p>";
    if (!empty($profitSummary)) {
        echo "<h4>Profit by Contract</h4><table><thead><tr><th>Contract</th><th>Revenue</th><th>Cost</th><th>Tax</th><th>Profit</th></tr></thead><tbody>";
        foreach ($profitSummary as $ps) {
            echo "<tr><td>{$ps['contract_id']}</td><td>{$ps['revenue']}</td><td>{$ps['cost']}</td><td>{$ps['tax']}</td><td>{$ps['profit']}</td></tr>";
        }
        echo "</tbody></table>";
    }
}
require 'footer.php';
