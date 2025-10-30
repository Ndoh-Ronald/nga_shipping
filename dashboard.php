<?php
// dashboard.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'helpers.php';
require_login();
require_once 'header.php';

$role = current_user_role();

// Fetch counts dynamically
$counts = [
    'pending_accounts' => 0,
    'employees' => 0,
    'clients' => 0,
    'job_requests' => 0,
    'placements' => 0,
    'invoices' => 0,
    'deployments' => 0,
    'crew' => 0, // Admin: employees count
];

// Admin counts
if ($role === 'admin') {
    $counts['pending_accounts'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE status='pending'")->fetch()['cnt'];
    $counts['employees'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role='employee'")->fetch()['cnt'];
    $counts['clients'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role='client'")->fetch()['cnt'];
    $counts['job_requests'] = $pdo->query("SELECT COUNT(*) as cnt FROM job_requests")->fetch()['cnt'];
    $counts['placements'] = $pdo->query("SELECT COUNT(*) as cnt FROM placements")->fetch()['cnt'];
    $counts['deployments'] = $pdo->query("SELECT COUNT(*) as cnt FROM deployments")->fetch()['cnt'];
    $counts['crew'] = $counts['employees']; // same as employees
}

// Client counts
elseif ($role === 'client') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM job_requests WHERE client_id=?");
    $stmt->execute([current_user_id()]);
    $counts['job_requests'] = $stmt->fetch()['cnt'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM invoices WHERE client_id=?");
    $stmt->execute([current_user_id()]);
    $counts['invoices'] = $stmt->fetch()['cnt'];
}

// Employee counts
else {
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM job_assignments WHERE employee_id=?");
    $stmt->execute([current_user_id()]);
    $counts['job_requests'] = $stmt->fetch()['cnt'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM clients");
    $stmt->execute();
    $counts['clients'] = $stmt->fetch()['cnt'];
}
?>

<h2 style="color:#00bfff; text-align:center; margin-top:20px;">Dashboard</h2>
<p style="text-align:center; font-weight:bold;">Role: <strong><?=htmlspecialchars($role)?></strong></p>

<div style="display:flex; flex-wrap:wrap; gap:20px; justify-content:center; margin-top:30px;">

<?php if ($role === 'admin'): ?>
    <?php
    $admin_cards = [
        ['title'=>'Pending Accounts', 'count'=>$counts['pending_accounts'], 'link'=>'approve_accounts.php', 'color'=>'#ff6b6b', 'icon'=>'🕒'],
        ['title'=>'Employees', 'count'=>$counts['employees'], 'link'=>'employees.php', 'color'=>'#4ecdc4', 'icon'=>'👷'],
        ['title'=>'Crew Records', 'count'=>$counts['crew'], 'link'=>'crew_records.php', 'color'=>'#00bfff', 'icon'=>'👷‍♂️'],
        ['title'=>'Clients', 'count'=>$counts['clients'], 'link'=>'clients.php', 'color'=>'#1a535c', 'icon'=>'👤'],
        ['title'=>'Job Requests', 'count'=>$counts['job_requests'], 'link'=>'job_requests.php', 'color'=>'#ffa502', 'icon'=>'📄'],
        ['title'=>'Placements', 'count'=>$counts['placements'], 'link'=>'placements.php', 'color'=>'#ff7f50', 'icon'=>'📌'],
        ['title'=>'Deployments', 'count'=>$counts['deployments'], 'link'=>'deployments.php', 'color'=>'#6c5ce7', 'icon'=>'📍'],
        ['title'=>'Run Payroll', 'count'=>'', 'link'=>'payroll_run.php', 'color'=>'#00bfff', 'icon'=>'💰'],
        ['title'=>'Tax/Payments', 'count'=>'', 'link'=>'tax_config.php', 'color'=>'#a29bfe', 'icon'=>'⚙️'],
        ['title'=>'Profit Reports', 'count'=>'', 'link'=>'profit_reports.php', 'color'=>'#6c5ce7', 'icon'=>'📊'],
    ];
    foreach($admin_cards as $card):
    ?>
        <a href="<?= $card['link'] ?>" style="text-decoration:none;">
            <div style="background:<?= $card['color'] ?>; color:white; width:180px; padding:20px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.2); text-align:center; transition: transform 0.2s;">
                <div style="font-size:30px;"><?= $card['icon'] ?></div>
                <h4 style="margin:10px 0 5px 0;"><?= $card['title'] ?></h4>
                <?php if($card['count'] !== ''): ?>
                    <span style="font-size:18px; font-weight:bold;"><?= $card['count'] ?></span>
                <?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>

<?php elseif ($role === 'client'): ?>
    <?php
    $client_cards = [
        ['title'=>'Post Job Request', 'count'=>'', 'link'=>'job_requests.php', 'color'=>'#00bfff', 'icon'=>'📄'],
        ['title'=>'Browse Available Crew', 'count'=>'', 'link'=>'browse_availability.php', 'color'=>'#1dd1a1', 'icon'=>'📅'], // added
        ['title'=>'My Job Requests', 'count'=>$counts['job_requests'], 'link'=>'my_job_requests.php', 'color'=>'#ffa502', 'icon'=>'📝'],
        ['title'=>'Invoices', 'count'=>$counts['invoices'], 'link'=>'invoices.php', 'color'=>'#1a535c', 'icon'=>'💵'],
    ];
    foreach($client_cards as $card):
    ?>
        <a href="<?= $card['link'] ?>" style="text-decoration:none;">
            <div style="background:<?= $card['color'] ?>; color:white; width:180px; padding:20px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.2); text-align:center; transition: transform 0.2s;">
                <div style="font-size:30px;"><?= $card['icon'] ?></div>
                <h4 style="margin:10px 0 5px 0;"><?= $card['title'] ?></h4>
                <?php if($card['count'] !== ''): ?>
                    <span style="font-size:18px; font-weight:bold;"><?= $card['count'] ?></span>
                <?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>

<?php else: // employee ?>
    <?php
    $employee_cards = [
        ['title'=>'My Profile', 'count'=>'', 'link'=>'employee_profile.php', 'color'=>'#00bfff', 'icon'=>'👤'],
        ['title'=>'Assigned Jobs', 'count'=>$counts['job_requests'], 'link'=>'job_requests.php', 'color'=>'#ff7f50', 'icon'=>'📄'],
        ['title'=>'Manage Clients', 'count'=>$counts['clients'], 'link'=>'manage_clients.php', 'color'=>'#4ecdc4', 'icon'=>'👷'],
        ['title'=>'Crew Records', 'count'=>'', 'link'=>'crew_records.php', 'color'=>'#ffa502', 'icon'=>'📂'],
        ['title'=>'Documents', 'count'=>'', 'link'=>'employee_documents.php', 'color'=>'#6c5ce7', 'icon'=>'📑'],
        ['title'=>'Availability', 'count'=>'', 'link'=>'availability.php', 'color'=>'#1dd1a1', 'icon'=>'📅'], // updated
    ];
    foreach($employee_cards as $card):
    ?>
        <a href="<?= $card['link'] ?>" style="text-decoration:none;">
            <div style="background:<?= $card['color'] ?>; color:white; width:180px; padding:20px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.2); text-align:center; transition: transform 0.2s;">
                <div style="font-size:30px;"><?= $card['icon'] ?></div>
                <h4 style="margin:10px 0 5px 0;"><?= $card['title'] ?></h4>
                <?php if($card['count'] !== ''): ?>
                    <span style="font-size:18px; font-weight:bold;"><?= $card['count'] ?></span>
                <?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
<?php endif; ?>

</div>

<!-- Hover effect -->
<style>
a div:hover {
    transform: translateY(-5px);
    box-shadow:0 8px 15px rgba(0,0,0,0.3);
}
</style>

<?php require_once 'footer.php'; ?>
