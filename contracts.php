<?php
require 'db.php';
require 'helpers.php';
require_login();
require 'header.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_contract'])) {
    $client_id = intval($_POST['client_id']);
    $placement_id = intval($_POST['placement_id'] ?: 0);
    $start = $_POST['start_date'] ?: null;
    $end = $_POST['end_date'] ?: null;
    $terms = $_POST['terms'] ?: '';
    $stmt = $pdo->prepare('INSERT INTO contracts (client_id, placement_id, start_date, end_date, terms, status) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$client_id,$placement_id,$start,$end,$terms,'active']);
    $contract_id = $pdo->lastInsertId();
    flash_set('success','Contract created');
    header("Location: contracts.php?id={$contract_id}"); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_line'])) {
    $contract_id = intval($_POST['contract_id']);
    $desc = $_POST['description'];
    $qty = intval($_POST['qty'] ?: 1);
    $unit = floatval($_POST['unit_rate'] ?: 0);
    $cost = floatval($_POST['cost_rate'] ?: 0);
    $stmt = $pdo->prepare('INSERT INTO contract_line_items (contract_id,description,qty,unit_rate,cost_rate) VALUES (?,?,?,?,?)');
    $stmt->execute([$contract_id,$desc,$qty,$unit,$cost]);
    flash_set('success','Line item added');
    header("Location: contracts.php?id={$contract_id}"); exit;
}

$contractId = intval($_GET['id'] ?? 0);
if ($contractId) {
    $stmt = $pdo->prepare('SELECT c.*, u.name as client_name FROM contracts c JOIN clients cl ON c.client_id = cl.id JOIN users u ON cl.user_id = u.id WHERE c.id = ?');
    $stmt->execute([$contractId]);
    $contract = $stmt->fetch();
    $stmt = $pdo->prepare('SELECT * FROM contract_line_items WHERE contract_id = ?');
    $stmt->execute([$contractId]);
    $lines = $stmt->fetchAll();
    ?>
    <h2>Contract #<?=htmlspecialchars($contractId)?></h2>
    <p>Client: <?=htmlspecialchars($contract['client_name'] ?? '')?></p>
    <p>Dates: <?=htmlspecialchars($contract['start_date'])?> → <?=htmlspecialchars($contract['end_date'])?></p>
    <h3>Line Items</h3>
    <table><thead><tr><th>#</th><th>Desc</th><th>Qty</th><th>Unit</th><th>Cost</th></tr></thead><tbody>
    <?php foreach($lines as $ln): ?>
      <tr><td><?=htmlspecialchars($ln['id'])?></td><td><?=htmlspecialchars($ln['description'])?></td><td><?=htmlspecialchars($ln['qty'])?></td><td><?=htmlspecialchars($ln['unit_rate'])?></td><td><?=htmlspecialchars($ln['cost_rate'])?></td></tr>
    <?php endforeach; ?>
    </tbody></table>

    <h3>Add Line Item</h3>
    <form method="post">
      <input type="hidden" name="contract_id" value="<?=htmlspecialchars($contractId)?>">
      <label>Description</label><input name="description" required>
      <label>Qty</label><input name="qty" type="number" value="1">
      <label>Unit rate</label><input name="unit_rate" type="number" step="0.01">
      <label>Cost rate</label><input name="cost_rate" type="number" step="0.01">
      <div><button class="button" name="add_line" value="1">Add</button></div>
    </form>
    <?php
} else {
    $stmt = $pdo->query('SELECT c.*, u.name as client_name FROM contracts c JOIN clients cl ON c.client_id = cl.id JOIN users u ON cl.user_id = u.id ORDER BY c.id DESC');
    $contracts = $stmt->fetchAll();
    ?>
    <h2>All Contracts</h2>
    <a href="#" onclick="document.getElementById('create').style.display='block'">Create Contract</a>
    <div id="create" style="display:none">
      <h3>Create</h3>
      <form method="post">
        <label>Client ID</label><input name="client_id" type="number" required>
        <label>Placement ID (optional)</label><input name="placement_id" type="number">
        <label>Start date</label><input name="start_date" type="date">
        <label>End date</label><input name="end_date" type="date">
        <label>Terms</label><textarea name="terms"></textarea>
        <div><button class="button" name="create_contract" value="1">Create</button></div>
      </form>
    </div>

    <table>
      <thead><tr><th>#</th><th>Client</th><th>Status</th><th>Dates</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach($contracts as $c): ?>
        <tr><td><?=htmlspecialchars($c['id'])?></td><td><?=htmlspecialchars($c['client_name'])?></td><td><?=htmlspecialchars($c['status'])?></td><td><?=htmlspecialchars($c['start_date'])?>→<?=htmlspecialchars($c['end_date'])?></td><td><a href="contracts.php?id=<?=urlencode($c['id'])?>">View</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php
}
require 'footer.php';
