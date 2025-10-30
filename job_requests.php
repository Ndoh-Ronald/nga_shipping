<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';

$role = current_user_role();
$userId = current_user_id();

// If client, get their client_id
$clientId = null;
if ($role === 'client') {
    $stmt = $pdo->prepare('SELECT id FROM clients WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $c = $stmt->fetch();
    $clientId = $c['id'] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // create job (clients only)
    if ($role !== 'client') { flash_set('error','Only clients can post jobs'); header('Location: job_requests.php'); exit; }
    $role_required = $_POST['role_required'];
    $skills = $_POST['skills'] ?? '';
    $location = $_POST['location'] ?? '';
    $start = $_POST['start_date'] ?? null;
    $end = $_POST['end_date'] ?? null;
    $rate_type = $_POST['rate_type'] ?? 'daily';
    $rate_value = floatval($_POST['rate_value'] ?? 0);
    $stmt = $pdo->prepare('INSERT INTO job_requests (client_id,vessel_id,role_required,skills,location,start_date,end_date,rate_type,rate_value,status) VALUES (?,?,?,?,?,?,?,?,?,"open")');
    $stmt->execute([$clientId,null,$role_required,$skills,$location,$start,$end,$rate_type,$rate_value]);
    flash_set('success','Job posted');
    header('Location: job_requests.php'); exit;
}

// list jobs
if ($role === 'client') {
    $stmt = $pdo->prepare('SELECT jr.*, u.name as client_name FROM job_requests jr JOIN clients c on jr.client_id = c.id JOIN users u ON c.user_id = u.id WHERE jr.client_id = ? ORDER BY jr.id DESC');
    $stmt->execute([$clientId]);
} else {
    $stmt = $pdo->query('SELECT jr.*, u.name as client_name FROM job_requests jr JOIN clients c on jr.client_id = c.id JOIN users u ON c.user_id = u.id ORDER BY jr.id DESC LIMIT 200');
}
$jobs = $stmt->fetchAll();
?>
<h2>Job Requests</h2>

<?php if ($role === 'client'): ?>
  <h3>Post Job</h3>
  <form method="post">
    <label>Role required</label><input name="role_required" required>
    <label>Skills</label><input name="skills">
    <label>Location</label><input name="location">
    <label>Start date</label><input name="start_date" type="date">
    <label>End date</label><input name="end_date" type="date">
    <label>Rate type</label><select name="rate_type"><option>daily</option><option>monthly</option><option>hourly</option></select>
    <label>Rate value</label><input name="rate_value" type="number" step="0.01">
    <div><button class="button" type="submit">Post Job</button></div>
  </form>
<?php endif; ?>

<h3>Open Jobs</h3>
<table>
<thead><tr><th>#</th><th>Client</th><th>Role</th><th>Location</th><th>Dates</th><th>Rate</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($jobs as $j): ?>
  <tr>
    <td><?=htmlspecialchars($j['id'])?></td>
    <td><?=htmlspecialchars($j['client_name'])?></td>
    <td><?=htmlspecialchars($j['role_required'])?></td>
    <td><?=htmlspecialchars($j['location'])?></td>
    <td><?=htmlspecialchars($j['start_date'])?> → <?=htmlspecialchars($j['end_date'])?></td>
    <td><?=htmlspecialchars($j['rate_type'])?> <?=htmlspecialchars($j['rate_value'])?></td>
    <td><?=htmlspecialchars($j['status'])?></td>
    <td>
      <?php if ($role !== 'client'): ?>
        <a href="placements.php?job_id=<?=urlencode($j['id'])?>">Offer Placement</a>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; ?>
</tbody>
</table>

<?php require 'footer.php'; ?>
