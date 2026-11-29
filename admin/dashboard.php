<?php
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Admin Dashboard";
$root = "../";

function count_of($conn, $sql)
{
    return $conn->query($sql)->fetch_row()[0];
}

$freelancers    = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'freelancer'");
$clients        = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'client'");
$managers       = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'manager'");
$openProjects   = count_of($conn, "SELECT COUNT(*) FROM projects WHERE status = 'Open'");
$activeProjects = count_of($conn, "SELECT COUNT(*) FROM projects WHERE status IN ('Assigned','In Progress')");
$openComplaints = count_of($conn, "SELECT COUNT(*) FROM complaints WHERE status = 'Open'");
$totalPaid      = count_of($conn, "SELECT IFNULL(SUM(amount), 0) FROM payments WHERE payment_status = 'Completed'");
$platformFee    = count_of($conn, "SELECT fn_platform_fee(IFNULL(SUM(amount), 0)) FROM payments WHERE payment_status = 'Completed'");

$newUsers = $conn->query("SELECT full_name, email, role, status, created_at
                          FROM users WHERE role IN ('client','freelancer')
                          ORDER BY created_at DESC LIMIT 6");

$complaints = $conn->query("SELECT c.subject, c.created_at, u.full_name
                            FROM complaints c JOIN users u ON c.user_id = u.user_id
                            WHERE c.status = 'Open'
                            ORDER BY c.created_at DESC LIMIT 5");

include "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Admin Dashboard</h1>
        <p>Manage accounts, categories, projects and complaints</p>
    </div>
</div>

<?php show_message(); ?>

<div class="stats">
    <div class="stat-card"><div class="number"><?php echo $freelancers; ?></div><div class="label">Freelancers</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $clients; ?></div><div class="label">Clients</div></div>
    <div class="stat-card"><div class="number"><?php echo $managers; ?></div><div class="label">Managers</div></div>
    <div class="stat-card orange"><div class="number"><?php echo $openProjects; ?></div><div class="label">Open Projects</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $activeProjects; ?></div><div class="label">Active Projects</div></div>
    <div class="stat-card red"><div class="number"><?php echo $openComplaints; ?></div><div class="label">Open Complaints</div></div>
    <div class="stat-card green"><div class="number"><?php echo money($totalPaid); ?></div><div class="label">Total Payments</div></div>
    <div class="stat-card green"><div class="number"><?php echo money($platformFee); ?></div><div class="label">Platform Fees (10%)</div></div>
</div>

<div class="two-col">
    <div class="card">
        <h3>Newest Users</h3>
        <table class="table">
            <tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th></tr>
            <?php while ($u = $newUsers->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($u['full_name']); ?><br><span class="muted"><?php echo esc($u['email']); ?></span></td>
                    <td><?php echo ucfirst($u['role']); ?></td>
                    <td><?php echo status_badge($u['status']); ?></td>
                    <td><?php echo date("d M Y", strtotime($u['created_at'])); ?></td>
                </tr>
            <?php } ?>
        </table>
        <p style="margin-top:12px;"><a href="users.php">Manage all users &rarr;</a></p>
    </div>

    <div class="card">
        <h3>Open Complaints</h3>
        <?php if ($complaints->num_rows == 0) { echo '<p class="muted">No open complaints.</p>'; } ?>
        <table class="table">
            <?php while ($c = $complaints->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($c['subject']); ?></strong><br>
                        <span class="muted"><?php echo esc($c['full_name']); ?> &middot; <?php echo date("d M Y", strtotime($c['created_at'])); ?></span></td>
                </tr>
            <?php } ?>
        </table>
        <p style="margin-top:12px;"><a href="complaints.php">Handle complaints &rarr;</a></p>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
