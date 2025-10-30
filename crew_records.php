<?php
// crew_records.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();

$role = current_user_role();
if (!in_array($role, ['admin'])) {
    die("<div style='text-align:center; color:red; margin-top:50px;'>Access denied.</div>");
}

$success = $error = '';

// --- ADD CREW MEMBER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_crew'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $role_user = 'employee';

    if (!$name || !$email || !$password) {
        $error = "Name, Email, and Password are required.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,?)");
        $stmt->execute([$name,$email,$phone,$hashed,$role_user]);
        $success = "Crew member added successfully.";
    }
}

// --- EDIT CREW MEMBER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_crew'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);

    if (!$name || !$email) {
        $error = "Name and Email are required.";
    } else {
        if ($password) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=? AND role='employee'");
            $stmt->execute([$name,$email,$phone,$hashed,$id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=? AND role='employee'");
            $stmt->execute([$name,$email,$phone,$id]);
        }
        $success = "Crew member updated successfully.";
    }
}

// --- DELETE CREW MEMBER ---
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND role='employee'");
    $stmt->execute([$_POST['delete_id']]);
    $success = "Crew member deleted successfully.";
}

// --- FILTER / SEARCH ---
$filterName = $_GET['name'] ?? '';
$filterPhone = $_GET['phone'] ?? '';

$query = "SELECT * FROM users WHERE role='employee'";
$params = [];
if ($filterName) {
    $query .= " AND name LIKE ?";
    $params[] = "%$filterName%";
}
if ($filterPhone) {
    $query .= " AND phone LIKE ?";
    $params[] = "%$filterPhone%";
}
$query .= " ORDER BY name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$crewMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:1100px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h2 style="text-align:center; color:#00bfff;">Crew Records</h2>

    <?php if ($success): ?><p style="color:green; text-align:center;"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p style="color:red; text-align:center;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <!-- FILTER -->
    <form method="get" style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
        <input type="text" name="name" value="<?= htmlspecialchars($filterName) ?>" placeholder="Search by Name" class="input">
        <input type="text" name="phone" value="<?= htmlspecialchars($filterPhone) ?>" placeholder="Search by Phone" class="input">
        <button type="submit" class="btn">Filter</button>
        <a href="crew_records.php" class="btn" style="background:#999;">Reset</a>
    </form>

    <!-- EXPORT -->
    <div style="text-align:right; margin-top:10px;">
        <a href="export_crew_excel.php" class="btn" style="background:#1a535c;">Export Excel</a>
        <a href="export_crew_pdf.php" class="btn" style="background:#ff7f50;">Export PDF</a>
    </div>

    <!-- ADD CREW -->
    <form method="post" style="margin-top:25px; background:#f9f9f9; padding:15px; border-radius:8px;">
        <h3 style="color:#00bfff;">Add New Crew Member</h3>
        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:15px;">
            <div><label>Name *</label><input name="name" required class="input"></div>
            <div><label>Email *</label><input type="email" name="email" required class="input"></div>
            <div><label>Phone</label><input name="phone" class="input"></div>
            <div><label>Password *</label><input type="password" name="password" required class="input"></div>
        </div>
        <button type="submit" name="add_crew" class="btn">Add Crew Member</button>
    </form>

    <hr style="margin:30px 0;">

    <!-- CREW TABLE -->
    <h3 style="color:#00bfff;">Crew List</h3>
    <?php if (empty($crewMembers)): ?>
        <p style="text-align:center; color:#777;">No crew members found.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:15px;">
            <thead>
                <tr style="background:#00bfff; color:white;">
                    <th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($crewMembers as $i => $c): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
                        <td>
                            <!-- EDIT BUTTON -->
                            <button class="btn editBtn" 
                                data-id="<?= $c['id'] ?>" 
                                data-name="<?= htmlspecialchars($c['name']) ?>" 
                                data-email="<?= htmlspecialchars($c['email']) ?>" 
                                data-phone="<?= htmlspecialchars($c['phone'] ?? '') ?>" 
                                style="background:#ffc107;">Edit</button>

                            <!-- DELETE -->
                            <form method="post" onsubmit="return confirm('Delete this crew member?');" style="display:inline;">
                                <input type="hidden" name="delete_id" value="<?= $c['id'] ?>">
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
        <h3 style="color:#00bfff;">Edit Crew Member</h3>
        <form method="post" id="editForm">
            <input type="hidden" name="id" id="edit_id">
            <label>Name *</label>
            <input type="text" name="name" id="edit_name" required class="input">
            <label>Email *</label>
            <input type="email" name="email" id="edit_email" required class="input">
            <label>Phone</label>
            <input type="text" name="phone" id="edit_phone" class="input">
            <label>Password (leave blank to keep current)</label>
            <input type="password" name="password" id="edit_password" class="input">
            <button type="submit" name="edit_crew" class="btn">Update</button>
            <button type="button" onclick="closeModal()" class="btn" style="background:#999;">Cancel</button>
        </form>
    </div>
</div>

<style>
.input {width:100%; padding:8px; border:1px solid #ccc; border-radius:5px; margin:5px 0;}
.btn {margin-top:10px; background:#00bfff; color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;}
.btn:hover {opacity:0.85;}
</style>

<script>
const modal = document.getElementById('editModal');
function closeModal() { modal.style.display='none'; }

document.querySelectorAll('.editBtn').forEach(btn=>{
    btn.addEventListener('click',()=>{
        document.getElementById('edit_id').value = btn.dataset.id;
        document.getElementById('edit_name').value = btn.dataset.name;
        document.getElementById('edit_email').value = btn.dataset.email;
        document.getElementById('edit_phone').value = btn.dataset.phone;
        document.getElementById('edit_password').value = '';
        modal.style.display='flex';
    });
});
</script>

<?php require_once 'footer.php'; ?>
