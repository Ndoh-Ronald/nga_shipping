<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();

$role = current_user_role();
if (!in_array($role, ['admin', 'employee'])) {
    die("<div style='text-align:center; color:red; margin-top:50px;'>Access denied.</div>");
}

$success = $error = '';

// Handle new deployment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_deployment'])) {
    $employee_id = $_POST['employee_id'] ?? null; // select crew
    $location = trim($_POST['location']);
    $contract_id = $_POST['contract_id'] ?? null; // select client via contract
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'] ?: null;
    $payment = $_POST['payment'] ?: 0;
    $status = $_POST['status'] ?? 'Active';
    $notes = trim($_POST['notes']);
    $assigned_by = $_SESSION['user_id'];

    if (!$employee_id || !$location || !$start_date) {
        $error = "Please fill all required fields.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO deployments 
            (employee_id, location, contract_id, start_date, end_date, payment, status, assigned_by, notes)
            VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$employee_id, $location, $contract_id, $start_date, $end_date, $payment, $status, $assigned_by, $notes]);
        $success = "Deployment added successfully.";
    }
}

// Handle delete
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM deployments WHERE id=?");
    $stmt->execute([$_POST['delete_id']]);
    $success = "Deployment deleted successfully.";
}

// --- FILTERS ---
$filterEmployee = $_GET['employee'] ?? '';
$filterLocation = $_GET['location'] ?? '';

// --- Build dynamic query for deployments ---
$query = "SELECT d.*, e.name AS crew_name, u.name AS assigned_name, 
          c.id AS contract_id, c.client_id, 
          DATEDIFF(IFNULL(d.end_date, CURDATE()), d.start_date) AS duration_days
          FROM deployments d
          JOIN users e ON d.employee_id = e.id
          JOIN users u ON d.assigned_by = u.id
          LEFT JOIN contracts c ON d.contract_id = c.id
          WHERE 1=1";

$params = [];
if ($filterEmployee) {
    $query .= " AND e.name LIKE ?";
    $params[] = "%$filterEmployee%";
}
if ($filterLocation) {
    $query .= " AND d.location LIKE ?";
    $params[] = "%$filterLocation%";
}

$query .= " ORDER BY d.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$deployments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Payment summaries ---
$totalByClient = $pdo->query("
    SELECT u.name AS client_name, SUM(d.payment) AS total
    FROM deployments d
    LEFT JOIN contracts c ON d.contract_id = c.id
    LEFT JOIN users u ON c.client_id = u.id
    GROUP BY u.name
")->fetchAll(PDO::FETCH_ASSOC);

$totalByCrew = $pdo->query("
    SELECT e.name AS crew_name, SUM(d.payment) AS total
    FROM deployments d
    JOIN users e ON d.employee_id = e.id
    GROUP BY e.name
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch employees for dropdown
$employees = $pdo->query("SELECT id, name FROM users WHERE role='employee'")->fetchAll(PDO::FETCH_ASSOC);

// Fetch contracts for dropdown (with client names)
$contracts = $pdo->query("
    SELECT ct.id AS contract_id, u.name AS client_name
    FROM contracts ct
    JOIN users u ON ct.client_id = u.id
")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:1200px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h2 style="text-align:center; color:#00bfff;">Crew Deployment Management</h2>

    <?php if ($success): ?><p style="color:green; text-align:center;"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p style="color:red; text-align:center;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <!-- FILTERS -->
    <form method="get" style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
        <input type="text" name="employee" value="<?= htmlspecialchars($filterEmployee) ?>" placeholder="Filter by Employee"
               style="padding:8px; border:1px solid #ccc; border-radius:5px;">
        <input type="text" name="location" value="<?= htmlspecialchars($filterLocation) ?>" placeholder="Filter by Location"
               style="padding:8px; border:1px solid #ccc; border-radius:5px;">
        <button type="submit" style="background:#00bfff; color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;">
            Filter
        </button>
        <a href="deployments.php" style="background:#999; color:white; padding:8px 15px; border-radius:5px; text-decoration:none;">Reset</a>
    </form>

    <!-- EXPORT BUTTONS -->
    <div style="text-align:right; margin-top:10px;">
        <a href="export_deployments_excel.php" style="background:#1a535c; color:white; padding:8px 15px; border-radius:5px; text-decoration:none;">Export Excel</a>
        <a href="export_deployments_pdf.php" style="background:#ff7f50; color:white; padding:8px 15px; border-radius:5px; text-decoration:none;">Export PDF</a>
    </div>

    <!-- ADD DEPLOYMENT -->
    <form method="post" style="margin-top:25px; background:#f9f9f9; padding:15px; border-radius:8px;">
        <h3 style="color:#00bfff;">Add New Deployment</h3>
        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:15px;">
            <div>
                <label>Crew Member *</label>
                <select name="employee_id" class="input" required>
                    <option value="">-- Select Employee --</option>
                    <?php foreach($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Location *</label><input name="location" required class="input"></div>
            <div>
                <label>Client / Contract</label>
                <select name="contract_id" class="input">
                    <option value="">-- Select Client --</option>
                    <?php foreach($contracts as $ct): ?>
                        <option value="<?= $ct['contract_id'] ?>"><?= htmlspecialchars($ct['client_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Payment (FCFA)</label><input type="number" name="payment" step="0.01" class="input"></div>
            <div><label>Start Date *</label><input type="date" name="start_date" required class="input"></div>
            <div><label>End Date</label><input type="date" name="end_date" class="input"></div>
            <div><label>Status</label>
                <select name="status" class="input">
                    <option>Active</option>
                    <option>Completed</option>
                    <option>Pending</option>
                </select>
            </div>
        </div>
        <label>Notes</label>
        <textarea name="notes" rows="2" class="input"></textarea>
        <button type="submit" name="add_deployment" class="btn">Add Deployment</button>
    </form>

    <hr style="margin:30px 0;">

    <!-- DEPLOYMENT TABLE -->
    <h3 style="color:#00bfff;">Deployment Records</h3>
    <?php if (empty($deployments)): ?>
        <p style="text-align:center; color:#777;">No deployments found.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:15px;">
            <thead>
                <tr style="background:#00bfff; color:white;">
                    <th>#</th><th>Crew</th><th>Location</th><th>Client</th><th>Start</th><th>End</th>
                    <th>Duration</th><th>Payment</th><th>Status</th><th>Assigned By</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($deployments as $i => $d): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($d['crew_name']) ?></td>
                        <td><?= htmlspecialchars($d['location']) ?></td>
                        <td>
                            <?php
                                if (!empty($d['contract_id'])) {
                                    $stmt = $pdo->prepare("SELECT u.name FROM contracts c JOIN users u ON c.client_id = u.id WHERE c.id=?");
                                    $stmt->execute([$d['contract_id']]);
                                    echo htmlspecialchars($stmt->fetchColumn());
                                } else {
                                    echo '-';
                                }
                            ?>
                        </td>
                        <td><?= htmlspecialchars($d['start_date']) ?></td>
                        <td><?= htmlspecialchars($d['end_date'] ?? '-') ?></td>
                        <td><?= ($d['duration_days'] ?? 0) ?> days</td>
                        <td><?= number_format($d['payment'],2) ?> FCFA</td>
                        <td><?= htmlspecialchars($d['status']) ?></td>
                        <td><?= htmlspecialchars($d['assigned_name']) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Delete this record?');" style="display:inline;">
                                <input type="hidden" name="delete_id" value="<?= $d['id'] ?>">
                                <button type="submit" style="background:#dc3545; color:white; border:none; padding:5px 10px; border-radius:5px;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <hr style="margin:30px 0;">

    <!-- PAYMENT SUMMARIES -->
    <h3 style="color:#00bfff;">Payment Summaries</h3>
    <div style="display:flex; flex-wrap:wrap; gap:20px; justify-content:center;">
        <div style="background:#f1f1f1; padding:15px; border-radius:8px;">
            <h4>By Client</h4>
            <ul>
                <?php foreach ($totalByClient as $row): ?>
                    <li><?= htmlspecialchars($row['client_name'] ?: 'Unassigned') ?> — 
                        <strong><?= number_format($row['total'],2) ?> FCFA</strong></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div style="background:#f1f1f1; padding:15px; border-radius:8px;">
            <h4>By Crew Member</h4>
            <ul>
                <?php foreach ($totalByCrew as $row): ?>
                    <li><?= htmlspecialchars($row['crew_name']) ?> — 
                        <strong><?= number_format($row['total'],2) ?> FCFA</strong></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<style>
.input {width:100%; padding:8px; border:1px solid #ccc; border-radius:5px; margin:5px 0;}
.btn {margin-top:10px; background:#00bfff; color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer;}
.btn:hover {opacity:0.8;}
</style>

<?php require_once 'footer.php'; ?>
