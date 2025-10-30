<?php
// availability.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();

$role = current_user_role();
$userId = current_user_id();

// Only employees can access this page
if ($role !== 'employee') {
    die("<div style='text-align:center; color:red; margin-top:50px;'>Access denied. Only employees can access this page.</div>");
}

$success = $error = '';

// --- ADD AVAILABILITY ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_availability'])) {
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';

    if (!$date || !$start_time || !$end_time) {
        $error = "All fields are required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO availability (employee_id, available_date, start_time, end_time) VALUES (?,?,?,?)");
        $stmt->execute([$userId, $date, $start_time, $end_time]);
        $success = "Availability added successfully.";
    }
}

// --- EDIT AVAILABILITY ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_availability'])) {
    $id = $_POST['id'] ?? '';
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';

    if (!$id || !$date || !$start_time || !$end_time) {
        $error = "All fields are required.";
    } else {
        $stmt = $pdo->prepare("UPDATE availability SET available_date=?, start_time=?, end_time=? WHERE id=? AND employee_id=?");
        $stmt->execute([$date, $start_time, $end_time, $id, $userId]);
        $success = "Availability updated successfully.";
    }
}

// --- DELETE AVAILABILITY ---
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM availability WHERE id=? AND employee_id=?");
    $stmt->execute([$_POST['delete_id'], $userId]);
    $success = "Availability deleted successfully.";
}

// --- FETCH AVAILABILITY ---
$stmt = $pdo->prepare("SELECT * FROM availability WHERE employee_id=? ORDER BY available_date ASC, start_time ASC");
$stmt->execute([$userId]);
$availability = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:900px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h2 style="text-align:center; color:#00bfff;">My Availability</h2>

    <?php if ($success): ?><p style="color:green; text-align:center;"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p style="color:red; text-align:center;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <!-- ADD AVAILABILITY -->
    <form method="post" style="margin-top:20px; background:#f9f9f9; padding:15px; border-radius:8px;">
        <h3 style="color:#00bfff;">Add Availability</h3>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <div>
                <label>Date *</label>
                <input type="date" name="date" required class="input">
            </div>
            <div>
                <label>Start Time *</label>
                <input type="time" name="start_time" required class="input">
            </div>
            <div>
                <label>End Time *</label>
                <input type="time" name="end_time" required class="input">
            </div>
            <div style="align-self:flex-end;">
                <button type="submit" name="add_availability" class="btn">Add</button>
            </div>
        </div>
    </form>

    <hr style="margin:30px 0;">

    <!-- AVAILABILITY TABLE -->
    <h3 style="color:#00bfff;">My Scheduled Availability</h3>
    <?php if (empty($availability)): ?>
        <p style="text-align:center; color:#777;">No availability scheduled.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:15px;">
            <thead>
                <tr style="background:#00bfff; color:white;">
                    <th>#</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($availability as $i => $a): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($a['available_date']) ?></td>
                        <td><?= htmlspecialchars($a['start_time']) ?></td>
                        <td><?= htmlspecialchars($a['end_time']) ?></td>
                        <td>
                            <button class="btn editBtn" 
                                data-id="<?= $a['id'] ?>" 
                                data-date="<?= $a['available_date'] ?>" 
                                data-start="<?= $a['start_time'] ?>" 
                                data-end="<?= $a['end_time'] ?>" 
                                style="background:#ffc107;">Edit</button>

                            <form method="post" onsubmit="return confirm('Delete this availability?');" style="display:inline;">
                                <input type="hidden" name="delete_id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn" style="background:#dc3545;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- EDIT MODAL -->
<div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
    <div style="background:#fff; padding:20px; border-radius:8px; width:400px; position:relative;">
        <h3 style="color:#00bfff;">Edit Availability</h3>
        <form method="post" id="editForm">
            <input type="hidden" name="id" id="edit_id">
            <label>Date *</label>
            <input type="date" name="date" id="edit_date" required class="input">
            <label>Start Time *</label>
            <input type="time" name="start_time" id="edit_start" required class="input">
            <label>End Time *</label>
            <input type="time" name="end_time" id="edit_end" required class="input">
            <button type="submit" name="edit_availability" class="btn">Update</button>
            <button type="button" onclick="closeModal()" class="btn" style="background:#999;">Cancel</button>
        </form>
    </div>
</div>

<style>
.input {width:100%; padding:8px; border:1px solid #ccc; border-radius:5px; margin:5px 0;}
.btn {margin-top:5px; background:#00bfff; color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;}
.btn:hover {opacity:0.85;}
</style>

<script>
const modal = document.getElementById('editModal');

function closeModal() { modal.style.display='none'; }

document.querySelectorAll('.editBtn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        document.getElementById('edit_id').value = btn.dataset.id;
        document.getElementById('edit_date').value = btn.dataset.date;
        document.getElementById('edit_start').value = btn.dataset.start;
        document.getElementById('edit_end').value = btn.dataset.end;
        modal.style.display='flex';
    });
});
</script>

<?php require_once 'footer.php'; ?>
