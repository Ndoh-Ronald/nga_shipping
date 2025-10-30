<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $company = trim($_POST['company']);
    if (!$name || !$email) { flash_set('error','Name/email required'); header('Location: clients.php'); exit; }

    $pw = password_hash(bin2hex(random_bytes(4)), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,"client","active")');
    $stmt->execute([$name,$email,$pw]);
    $uid = $pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO clients (user_id,company_name,contact_info,billing_terms) VALUES (?,?,?,?)');
    $stmt->execute([$uid,$company,json_encode(['phone'=>$_POST['phone'] ?? '']), $_POST['billing_terms'] ?? '']);
    flash_set('success','Client added');
    header('Location: clients.php'); exit;
}

$stmt = $pdo->query('SELECT c.*, u.name, u.email FROM clients c JOIN users u ON c.user_id = u.id ORDER BY c.id DESC');
$clients = $stmt->fetchAll();
?>

<h2>Clients</h2>
<h3>Add Client</h3>
<form method="post">
  <label>Contact name</label><input name="name" required>
  <label>Email</label><input name="email" type="email" required>
  <label>Company</label><input name="company">
  <label>Phone</label><input name="phone">
  <label>Billing terms</label><input name="billing_terms">
  <div><button class="button" type="submit">Add</button></div>
</form>

<h3>List</h3>
<table>
<thead><tr><th>#</th><th>Name</th><th>Email</th><th>Company</th></tr></thead>
<tbody>
<?php foreach($clients as $c): ?>
  <tr><td><?=htmlspecialchars($c['id'])?></td><td><?=htmlspecialchars($c['name'])?></td><td><?=htmlspecialchars($c['email'])?></td><td><?=htmlspecialchars($c['company_name'])?></td></tr>
<?php endforeach; ?>
</tbody>
</table>

<?php require 'footer.php'; ?>
