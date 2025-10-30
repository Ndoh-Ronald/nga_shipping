<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';

$role = current_user_role();

// Offer placement (non-client side creating an offer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['offer'])) {
    $job_id = intval($_POST['job_id']);
    $employee_id = intval($_POST['employee_id']);
    $offer_rate = floatval($_POST['offer_rate']);
    $stmt = $pdo->prepare('INSERT INTO placements (job_id,employee_id,offer_rate,status) VALUES (?,?,?,?)');
    $stmt->execute([$job_id,$employee_id,$offer_rate,'offered']);
    flash_set('success','Placement offered');
    header('Location: placements.php'); exit;
}

// Approve placement (admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve']) && $role === 'admin') {
    $placement_id = intval($_POST['placement_id']);
    $stmt = $pdo->prepare('UPDATE placements SET status = "deployed", agreed_rate = offer_rate WHERE id = ?');
    $stmt->execute([$placement_id]);
    flash_set('success','Placement deployed (approved)');
    header('Location: placements.php'); exit;
}

$job_id = intval($_GET['job_id'] ?? 0);
if ($job_id) {
    // show form to offer placement: list employees
    $stmt = $pdo->query('SELECT e.id, u.name FROM employees e JOIN users u ON e.user_id = u.id WHERE e.status = "available"');
    $emps = $stmt->fetchAll();
    ?>
    <h2>Offer Placement for Job #<?=htmlspecialchars($job_id)?></h2>
    <form method="post">
      <input type="hidden" name="job_id" value="<?=htmlspecialchars($job_id)?>">
      <label>Employee</label>
      <select name="employee_id"><?php foreach($emps as $em): ?><option value="<?=$em['id']?>"><?=htmlspecialchars($em['name'])?></option><?php endforeach;?></select>
      <label>Offer rate</label><input name="offer_rate" type="number" step="0.01">
      <div><button class="button" name="offer" value="1" type="submit">Offer</button></div>
    </form>
    <?php
} else {
    // list recent placements
    $stmt = $pdo->query('SELECT p.*, jr.role_required, u.name as emp_name FROM placements p JOIN job_requests jr ON p.job_id = jr.id JOIN employees e ON p.employee_id = e.id JOIN users u on e.user_id = u.id ORDER BY p.id DESC LIMIT 200');
    $pls = $stmt->fetchAll();
    ?>
    <h2>Placements</h2>
    <table>
      <thead><tr><th>#</th><th>Job Role</th><th>Employee</th><th>Offer Rate</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($pls as $p): ?>
          <tr>
            <td><?=htmlspecialchars($p['id'])?></td>
            <td><?=htmlspecialchars($p['role_required'])?></td>
            <td><?=htmlspecialchars($p['emp_name'])?></td>
            <td><?=htmlspecialchars($p['offer_rate'])?></td>
            <td><?=htmlspecialchars($p['status'])?></td>
            <td>
              <?php if ($role === 'admin' && $p['status'] === 'offered'): ?>
                <form method="post" style="display:inline"><input type="hidden" name="placement_id" value="<?=htmlspecialchars($p['id'])?>"><button class="button" name="approve" value="1">Approve & Deploy</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
}
require 'footer.php';
