<?php
// employees.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();

if (current_user_role() !== 'admin') {
    die("<div style='color:red; text-align:center; margin-top:50px;'>Access denied. Admins only.</div>");
}

$success = $error = '';

// Handle actions (activate, deactivate, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_id'], $_POST['action'])) {
    $employee_id = intval($_POST['employee_id']);
    $action = $_POST['action'];

    if ($action === 'activate') {
        $stmt = $pdo->prepare("UPDATE users SET status='active' WHERE id=? AND role='employee'");
        $stmt->execute([$employee_id]);
        $success = "Employee activated successfully.";
    } elseif ($action === 'deactivate') {
        $stmt = $pdo->prepare("UPDATE users SET status='pending' WHERE id=? AND role='employee'");
        $stmt->execute([$employee_id]);
        $success = "Employee deactivated successfully.";
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND role='employee'");
        $stmt->execute([$employee_id]);
        $success = "Employee deleted successfully.";
    } else {
        $error = "Invalid action.";
    }
}

// Fetch all employees
$stmt = $pdo->query("SELECT id, name, email, status, created_at FROM users WHERE role='employee' ORDER BY created_at DESC");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:1000px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h2 style="color:#00bfff; text-align:center;">Employee Management</h2>

    <?php if ($success): ?>
        <p style="color:green; text-align:center; font-weight:bold;"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color:red; text-align:center; font-weight:bold;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (empty($employees)): ?>
        <p style="text-align:center; margin-top:30px; color:#777;">No employees found.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:25px;">
            <thead>
                <tr style="background:#00bfff; color:white; text-align:left;">
                    <th style="padding:10px;">#</th>
                    <th style="padding:10px;">Name</th>
                    <th style="padding:10px;">Email</th>
                    <th style="padding:10px;">Status</th>
                    <th style="padding:10px;">Joined On</th>
                    <th style="padding:10px; text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $i => $emp): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td style="padding:10px;"><?= $i + 1 ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($emp['name']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($emp['email']) ?></td>
                        <td style="padding:10px;">
                            <?php if ($emp['status'] === 'active'): ?>
                                <span style="color:green; font-weight:bold;">Active</span>
                            <?php else: ?>
                                <span style="color:orange; font-weight:bold;">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px;"><?= htmlspecialchars($emp['created_at']) ?></td>
                        <td style="padding:10px; text-align:center;">
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                <?php if ($emp['status'] === 'active'): ?>
                                    <button name="action" value="deactivate" style="background:#ffc107; border:none; color:white; padding:6px 12px; border-radius:5px; cursor:pointer;">Deactivate</button>
                                <?php else: ?>
                                    <button name="action" value="activate" style="background:#28a745; border:none; color:white; padding:6px 12px; border-radius:5px; cursor:pointer;">Activate</button>
                                <?php endif; ?>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                <button name="action" value="delete" style="background:#dc3545; border:none; color:white; padding:6px 12px; border-radius:5px; cursor:pointer;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
