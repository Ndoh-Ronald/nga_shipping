<?php
// approve_users.php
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

// Handle approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['action'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE users SET status='active' WHERE id=?");
        $stmt->execute([$user_id]);
        $success = "User approved successfully.";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$user_id]);
        $success = "User rejected and removed.";
    } else {
        $error = "Invalid action.";
    }
}

// Fetch pending users
$stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM users WHERE status='pending' ORDER BY created_at ASC");
$pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:900px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.15);">
    <h2 style="color:#00bfff; text-align:center;">Pending User Approvals</h2>

    <?php if ($success): ?>
        <p style="color:green; text-align:center; font-weight:bold;"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color:red; text-align:center; font-weight:bold;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (empty($pending_users)): ?>
        <p style="text-align:center; margin-top:30px; color:#777;">No pending users at the moment.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:25px;">
            <thead>
                <tr style="background:#00bfff; color:white; text-align:left;">
                    <th style="padding:10px;">#</th>
                    <th style="padding:10px;">Name</th>
                    <th style="padding:10px;">Email</th>
                    <th style="padding:10px;">Role</th>
                    <th style="padding:10px;">Registered On</th>
                    <th style="padding:10px; text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_users as $i => $user): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td style="padding:10px;"><?= $i + 1 ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($user['name']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($user['email']) ?></td>
                        <td style="padding:10px; text-transform:capitalize;"><?= htmlspecialchars($user['role']) ?></td>
                        <td style="padding:10px;"><?= htmlspecialchars($user['created_at'] ?? '') ?></td>
                        <td style="padding:10px; text-align:center;">
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button name="action" value="approve" style="background:#28a745; border:none; color:white; padding:6px 12px; border-radius:5px; cursor:pointer;">Approve</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button name="action" value="reject" style="background:#dc3545; border:none; color:white; padding:6px 12px; border-radius:5px; cursor:pointer;">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
