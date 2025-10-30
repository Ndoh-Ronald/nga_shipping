<?php
// header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require 'helpers.php';

$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_role = $_SESSION['user_role'] ?? 'guest';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NGA Marine</title>
<style>
body { font-family: Arial, sans-serif; margin:0; background:#f0f4f8; }
nav { background:#00bfff; padding:10px; display:flex; justify-content:space-between; align-items:center; color:white; }
nav a { color:white; margin-right:15px; text-decoration:none; font-weight:bold; }
nav a:hover { color:#ff7f50; }
.container { padding:20px; }
</style>
</head>
<body>
<nav>
    <div>
        <span>Welcome, <?php echo htmlspecialchars($user_name); ?> (<?php echo htmlspecialchars($user_role); ?>)</span>
    </div>
    <div>
        <a href="dashboard.php">Dashboard</a>

        <?php if($user_role == 'admin'): ?>
            <a href="employees.php">Employees</a>
            <a href="clients.php">Clients</a>
            <a href="jobs.php">Jobs</a>
            <a href="payroll.php">Payroll</a>
        <?php elseif($user_role == 'employee'): ?>
            <a href="jobs.php">Jobs</a>
        <?php elseif($user_role == 'client'): ?>
            <a href="jobs.php">Post Job</a>
            <a href="invoices.php">Invoices</a>
        <?php elseif($user_role == 'bursar'): ?>
            <a href="payroll.php">Payroll</a>
        <?php endif; ?>

        <a href="logout.php">Logout</a>
    </div>
</nav>
<div class="container">
