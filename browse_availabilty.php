<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();

$role = current_user_role();
if ($role !== 'client') {
    die("<div style='text-align:center; color:red; margin-top:50px;'>Access denied. Only clients can view available crew.</div>");
}

// FILTERS
$filterName = $_GET['name'] ?? '';
$filterDate = $_GET['date'] ?? '';

// Build query
$query = "SELECT a.*, u.name AS employee_name FROM availability a 
          JOIN users u ON a.employee_id = u.id 
          WHERE u.role='employee'";
$params = [];

if ($filterName) {
    $query .= " AND u.name LIKE ?";
    $params[] = "%$filterName%";
}
if ($filterDate) {
    $query .= " AND a.date = ?";
    $params[] = $filterDate;
}

$query .= " ORDER BY a.date ASC, a.start_time ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$availabilityList = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div style="max-width:1100px; margin:40px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h2 style="text-align:center; color:#00bfff;">Available Crew</h2>

    <!-- FILTER -->
    <form method="get" style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
        <input type="text" name="name" value="<?= htmlspecialchars($filterName) ?>" placeholder="Search by Name" class="input">
        <input type="date" name="date" value="<?= htmlspecialchars($filterDate) ?>" class="input">
        <button type="submit" class="btn">Filter</button>
        <a href="browse_availability.php" class="btn" style="background:#999;">Reset</a>
    </form>

    <!-- TABLE -->
    <?php if (empty($availabilityList)): ?>
        <p style="text-align:center; color:#777; margin-top:20px;">No available crew found.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:25px;">
            <thead>
                <tr style="background:#00bfff; color:white;">
                    <th>#</th>
                    <th>Name</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($availabilityList as $i => $a): ?>
                    <tr style="border-bottom:1px solid #ddd;">
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($a['employee_name']) ?></td>
                        <td><?= htmlspecialchars($a['date']) ?></td>
                        <td><?= htmlspecialchars(substr($a['start_time'],0,5)) ?></td>
                        <td><?= htmlspecialchars(substr($a['end_time'],0,5)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.input {width:100%; padding:8px; border:1px solid #ccc; border-radius:5px; margin:5px 0;}
.btn {margin-top:10px; background:#00bfff; color:white; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;}
.btn:hover {opacity:0.85;}
table th, table td {padding:10px; text-align:left;}
</style>

<?php require_once 'footer.php'; ?>
