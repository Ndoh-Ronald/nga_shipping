<?php
require_once 'db.php';
require_once 'helpers.php';
require_login();
require_role('admin'); // Only admins

$error = $success = '';
$editMode = false;
$userData = [
    'id' => '',
    'name' => '',
    'email' => '',
    'role' => 'employee',
    'status' => 'pending'
];

// Check if editing
if (isset($_GET['edit'])) {
    $editMode = true;
    $userId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$userId]);
    $userData = $stmt->fetch();
    if (!$userData) {
        flash_set('error','User not found.');
        header('Location: admin_create_user.php'); exit;
    }
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['id'] ?? null;
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'employee';
    $status = $_POST['status'] ?? 'pending';

    if (!$name || !$email) {
        flash_set('error','Name and Email are required.');
        header('Location: ' . ($_POST['editMode'] ? "admin_create_user.php?edit=$userId" : 'admin_create_user.php'));
        exit;
    }

    // Check duplicate email (exclude current user if editing)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
    $stmt->execute([$email, $userId ?? 0]);
    if ($stmt->fetch()) {
        flash_set('error','Email already exists.');
        header('Location: ' . ($_POST['editMode'] ? "admin_create_user.php?edit=$userId" : 'admin_create_user.php'));
        exit;
    }

    if ($editMode && $userId) {
        // Update existing user
        $sql = "UPDATE users SET name=?, email=?, role=?, status=?";
        $params = [$name, $email, $role, $status];

        // Only update password if provided
        if ($password) {
            $sql .= ", password=?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql .= " WHERE id=?";
        $params[] = $userId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        flash_set('success','User updated successfully.');
        header("Location: admin_create_user.php?edit=$userId"); exit;

    } else {
        // New user
        $pwHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,?)");
        $stmt->execute([$name,$email,$pwHash,$role,$status]);
        flash_set('success','User created successfully.');
        header('Location: admin_create_user.php'); exit;
    }
}

if (flash_has('error')) $error = flash_get('error');
if (flash_has('success')) $success = flash_get('success');

require 'header.php';
?>

<h2><?= $editMode ? "Edit User" : "Create New User" ?></h2>

<?php if ($error): ?>
    <p style="color:red;"><?=htmlspecialchars($error)?></p>
<?php endif; ?>
<?php if ($success): ?>
    <p style="color:green;"><?=htmlspecialchars($success)?></p>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="id" value="<?=htmlspecialchars($userData['id'])?>">
    <input type="hidden" name="editMode" value="<?= $editMode ? '1' : '0' ?>">

    <label>Name</label>
    <input name="name" type="text" required value="<?=htmlspecialchars($userData['name'])?>">

    <label>Email</label>
    <input name="email" type="email" required value="<?=htmlspecialchars($userData['email'])?>">

    <label>Password <?= $editMode ? "(leave blank to keep current)" : "" ?></label>
    <input name="password" type="password">

    <label>Role</label>
    <select name="role">
        <option value="employee" <?= $userData['role']=='employee'?'selected':''?>>Employee</option>
        <option value="client" <?= $userData['role']=='client'?'selected':''?>>Client</option>
        <option value="admin" <?= $userData['role']=='admin'?'selected':''?>>Admin</option>
        <option value="bursar" <?= $userData['role']=='bursar'?'selected':''?>>Bursar</option>
    </select>

    <label>Status</label>
    <select name="status">
        <option value="pending" <?= $userData['status']=='pending'?'selected':''?>>Pending</option>
        <option value="active" <?= $userData['status']=='active'?'selected':''?>>Active</option>
    </select>

    <button type="submit"><?= $editMode ? "Update User" : "Create User" ?></button>
</form>

<?php require 'footer.php'; ?>
