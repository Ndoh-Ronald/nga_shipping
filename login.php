<?php
// login.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';

// Initialize messages
$error = $success = '';

// Handle POST login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        flash_set('error', 'Please fill in both email and password.');
        header('Location: login.php');
        exit;
    }

    // Fetch user by email
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        flash_set('error', 'Invalid email or password.');
        header('Location: login.php');
        exit;
    }

    // Verify password
    if (!password_verify($password, $user['password'])) {
        flash_set('error', 'Invalid email or password.');
        header('Location: login.php');
        exit;
    }

    // Check if account is active
    if ($user['status'] !== 'active') {
        flash_set('error', 'Account not active. Wait for admin approval.');
        header('Location: login.php');
        exit;
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];

    flash_set('success', 'Welcome back!');
    header('Location: dashboard.php');
    exit;
}

// Get flash messages
if (flash_has('error')) $error = flash_get('error');
if (flash_has('success')) $success = flash_get('success');

require_once 'header.php';
?>

<div style="max-width:400px; margin:50px auto; background:#ffffff; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.2);">
    <h2 style="text-align:center; color:#00bfff;">Login - NGA Marine</h2>

    <?php if($error): ?>
        <p style="color:red; text-align:center;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if($success): ?>
        <p style="color:green; text-align:center;"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>

    <form method="post" action="">
        <label>Email</label>
        <input name="email" type="email" required
               style="width:100%; padding:10px; margin:5px 0 10px 0; border-radius:5px; border:1px solid #ccc;">

        <label>Password</label>
        <input name="password" type="password" required
               style="width:100%; padding:10px; margin:5px 0 15px 0; border-radius:5px; border:1px solid #ccc;">

        <button type="submit"
                style="width:100%; padding:10px; background:#00bfff; color:white; border:none; border-radius:5px; cursor:pointer; font-weight:bold;">
            Login
        </button>
    </form>

    <p style="text-align:center; margin-top:15px;">
        Don't have an account? <a href="register.php" style="color:#ff7f50;">Register</a>
    </p>
</div>

<?php require_once 'footer.php'; ?>
