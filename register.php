<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';

$error = $success = '';

// Handle POST registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'employee'; // user chooses role

    if (!$name || !$email || !$password) {
        flash_set('error', 'Please fill all fields.');
        header('Location: register.php');
        exit;
    }

    // Check if email already exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        flash_set('error', 'Email already registered.');
        header('Location: register.php');
        exit;
    }

    // Determine if this is the first user
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
    $firstUser = ($stmt->fetch()['count'] == 0);

    if ($firstUser) {
        $role = 'admin';
        $status = 'active';
    } else {
        // All other accounts must be approved by the first admin
        $status = 'pending';
    }

    // Hash password
    $pw = password_hash($password, PASSWORD_DEFAULT);

    // Insert into database
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $pw, $role, $status]);

    // Flash message
    if ($firstUser) {
        flash_set('success', 'First admin account created successfully. You can now log in.');
    } else {
        if ($role === 'admin') {
            flash_set('success', 'Admin registration submitted. Waiting for main Admin approval.');
        } else {
            flash_set('success', ucfirst($role) . ' account registered. Waiting for admin approval.');
        }
    }

    header('Location: login.php');
    exit;
}

// Flash messages
if (flash_has('error')) $error = flash_get('error');
if (flash_has('success')) $success = flash_get('success');

require_once 'header.php';
?>

<div style="max-width:400px; margin:50px auto; background:#ffffff; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.2);">
    <h2 style="text-align:center; color:#00bfff;">Register - NGA Marine</h2>

    <?php if ($error): ?>
        <p style="color:red; text-align:center;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color:green; text-align:center;"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <form method="post" action="">
        <label>Name</label>
        <input name="name" type="text" required
               style="width:100%; padding:10px; margin:5px 0 10px 0; border-radius:5px; border:1px solid #ccc;">

        <label>Email</label>
        <input name="email" type="email" required
               style="width:100%; padding:10px; margin:5px 0 10px 0; border-radius:5px; border:1px solid #ccc;">

        <label>Password</label>
        <input name="password" type="password" required
               style="width:100%; padding:10px; margin:5px 0 10px 0; border-radius:5px; border:1px solid #ccc;">

        <label>Register As</label>
        <select name="role" required
                style="width:100%; padding:10px; margin:5px 0 15px 0; border-radius:5px; border:1px solid #ccc;">
            <option value="client">Client / Recruiter (Boat Owner)</option>
            <option value="employee">Employee (Internal Staff)</option>
            <option value="admin">Admin</option>
        </select>

        <button type="submit"
                style="width:100%; padding:10px; background:#00bfff; color:white; border:none; border-radius:5px; cursor:pointer; font-weight:bold;">
            Register
        </button>
    </form>

    <p style="text-align:center; margin-top:15px;">
        Already have an account? <a href="login.php" style="color:#ff7f50;">Login</a>
    </p>
</div>

<?php require_once 'footer.php'; ?>
