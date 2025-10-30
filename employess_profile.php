<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) die('Missing id');

$stmt = $pdo->prepare('SELECT e.*, u.name, u.email, u.phone FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = ?');
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) die('Employee not found');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // update skills, bank, tax
    $skills = $_POST['skills'] ?? null;
    $bank = $_POST['bank_details'] ?? null;
    $tax = $_POST['tax_id'] ?? null;
    $stmt = $pdo->prepare('UPDATE employees SET skills = ?, bank_details = ?, tax_id = ? WHERE id = ?');
    $stmt->execute([$skills,$bank,$tax,$id]);
    flash_set('success','Profile updated');
    header("Location: employee_profile.php?id={$id}"); exit;
}

// Upload simple certificate (store filename on server, store path in documents)
if (!empty($_FILES['cert']['name'])) {
    $f = $_FILES['cert'];
    if ($f['error'] === 0) {
        $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
        $target = 'uploads/certs/' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        @mkdir('uploads/certs', 0755, true);
        if (move_uploaded_file($f['tmp_name'], $target)) {
            $stmt = $pdo->prepare('INSERT INTO documents (owner_type,owner_id,doc_type,expiry_date,storage_ref) VALUES (?,?,?,?,?)');
            $stmt->execute(['employee',$id,$_POST['doc_type'] ?? 'cert', $_POST['expiry_date'] ?: null, $target]);
            flash_set('success','Certificate uploaded');
            header("Location: employee_profile.php?id={$id}"); exit;
        } else { flash_set('error','Upload failed'); header("Location: employee_profile.php?id={$id}"); exit; }
    } else { flash_set('error','Upload error'); header("Location: employee_profile.php?id={$id}"); exit; }
}

// fetch docs
$stmt = $pdo->prepare('SELECT * FROM documents WHERE owner_type = "employee" AND owner_id = ? ORDER BY id DESC');
$stmt->execute([$id]);
$docs = $stmt->fetchAll();
?>

<h2>Employee Profile: <?=htmlspecialchars($emp['name'])?></h2>
<p>Email: <?=htmlspecialchars($emp['email'])?></p>
<p>Phone: <?=htmlspecialchars($emp['phone'])?></p>

<h3>Edit</h3>
<form method="post">
  <label>Skills (comma-separated)</label>
  <input name="skills" value="<?=htmlspecialchars($emp['skills'] ?? '')?>">
  <label>Bank details (JSON or text)</label>
  <textarea name="bank_details"><?=htmlspecialchars($emp['bank_details'] ?? '')?></textarea>
  <label>Tax ID</label>
  <input name="tax_id" value="<?=htmlspecialchars($emp['tax_id'] ?? '')?>">
  <div><button class="button" type="submit">Save</button></div>
</form>

<h3>Certificates</h3>
<form method="post" enctype="multipart/form-data">
  <label>Type</label><input name="doc_type" value="Certificate">
  <label>Expiry date</label><input name="expiry_date" type="date">
  <label>File</label><input type="file" name="cert" required>
  <div><button class="button" type="submit">Upload</button></div>
</form>

<ul>
  <?php foreach($docs as $d): ?>
    <li><?=htmlspecialchars($d['doc_type'])?> — expiry: <?=htmlspecialchars($d['expiry_date'])?> — <a href="<?=htmlspecialchars($d['storage_ref'])?>" target="_blank">view</a></li>
  <?php endforeach; ?>
</ul>

<?php require 'footer.php'; ?>
