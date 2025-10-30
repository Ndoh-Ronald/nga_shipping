<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';

// Only admin/bursar can add
$role = current_user_role();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($role === 'admin' || $role === 'bursar')) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'] ?: bin2hex(random_bytes(4));
    if (!$name || !$email) { flash_set('error','Name & Email required'); header('Location: employees.php'); exit; }

    // create user
    $pw = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name,email,password,phone,role,status) VALUES (?,?,?,?,?,"active")');
    $stmt->execute([$name,$email,$pw,$phone,'employee']);
    $userId = $pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO employees (user_id) VALUES (?)');
    $stmt->execute([$userId]);
    flash_set('success','Employee added');
    header('Location: employees.php'); exit;
}

// Search/filter
$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT e.id as emp_id, u.name, u.email, u.phone, e.status FROM employees e JOIN users u ON e.user_id = u.id";
if ($q) {
    $sql .= " WHERE u.name LIKE ? OR u.email LIKE ?";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
$sql .= " ORDER BY e.id DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<h2>Employees</h2>

<form method="get" style="margin-bottom:10px">
  <input name="q" placeholder="Search name or email" value="<?=htmlspecialchars($q)?>">
  <button type="submit" class="button">Search</button>
</form>

<?php if ($role === 'admin' || $role === 'bursar'): ?>
  <h3>Add Employee</h3>
  <form method="post">
    <label>Name</label><input name="name" required>
    <label>Email</label><input name="email" type="email" required>
    <label>Phone</label><input name="phone">
    <label>Temporary password (or leave blank)</label><input name="password" type="text">
    <div><button class="button" type="submit">Add</button></div>
  </form>
<?php endif; ?>

<h3>List</h3>
<table>
  <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><?=htmlspecialchars($r['emp_id'])?></td>
      <td><?=htmlspecialchars($r['name'])?></td>
      <td><?=htmlspecialchars($r['email'])?></td>
      <td><?=htmlspecialchars($r['phone'])?></td>
      <td><?=htmlspecialchars($r['status'])?></td>
      <td><a href="employee_profile.php?id=<?=urlencode($r['emp_id'])?>">View</a></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php require 'footer.php'; ?>
