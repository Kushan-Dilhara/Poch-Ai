<?php
// ---------------------------------------------------------------
// Admin Dashboard
// The admin's home page. Shows platform totals, the AI skill
// categories, open disputes and the newest users, with links to
// the pages where each one is managed.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Admin Dashboard";
$root = "../";

// Small helper: run a query that returns one number
function count_of($conn, $sql)
{
    return $conn->query($sql)->fetch_row()[0];
}

// Platform totals for the statistic cards
$freelancers    = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'freelancer'");
$clients        = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'client'");
$managers       = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'manager'");
$openProjects   = count_of($conn, "SELECT COUNT(*) FROM projects WHERE status = 'Open'");
$activeProjects = count_of($conn, "SELECT COUNT(*) FROM projects WHERE status IN ('Assigned','In Progress')");
$openComplaints = count_of($conn, "SELECT COUNT(*) FROM complaints WHERE status = 'Open'");
$totalPaid      = count_of($conn, "SELECT IFNULL(SUM(amount), 0) FROM payments WHERE payment_status = 'Completed'");
// fn_platform_fee() is our UDF that works out the 10% service fee
$platformFee    = count_of($conn, "SELECT fn_platform_fee(IFNULL(SUM(amount), 0)) FROM payments WHERE payment_status = 'Completed'");

// AI categories with how many skills, services and projects each one has
$categories = $conn->query("SELECT c.category_name,
                                   (SELECT COUNT(*) FROM skills s WHERE s.category_id = c.category_id) AS skill_count,
                                   (SELECT COUNT(*) FROM services sv WHERE sv.category_id = c.category_id) AS service_count,
                                   v.total_projects
                            FROM ai_categories c
                            JOIN vw_category_report v ON c.category_id = v.category_id
                            ORDER BY v.total_projects DESC, c.category_name
                            LIMIT 6");

// Open complaints / disputes, oldest first so they are handled in order
$complaints = $conn->query("SELECT c.subject, c.created_at, u.full_name, u.role, p.title AS project_title
                            FROM complaints c
                            JOIN users u ON c.user_id = u.user_id
                            LEFT JOIN projects p ON c.project_id = p.project_id
                            WHERE c.status = 'Open'
                            ORDER BY c.created_at
                            LIMIT 5");

// The 6 newest client and freelancer accounts
$newUsers = $conn->query("SELECT full_name, email, role, status, created_at
                          FROM users WHERE role IN ('client','freelancer')
                          ORDER BY created_at DESC LIMIT 6");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Admin Dashboard</h1>
        <p>Manage accounts, AI skills, projects and disputes</p>
    </div>
    <a href="managers.php" class="btn btn-small">+ Add Manager</a>
</div>

<?php show_message(); ?>

<!-- Section 2: Platform Statistics -->
<div class="stats">
    <div class="stat-card"><div class="number"><?php echo $freelancers; ?></div><div class="label">Freelancers</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $clients; ?></div><div class="label">Clients</div></div>
    <div class="stat-card"><div class="number"><?php echo $managers; ?></div><div class="label">Managers</div></div>
    <div class="stat-card orange"><div class="number"><?php echo $openProjects; ?></div><div class="label">Open Projects</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $activeProjects; ?></div><div class="label">Active Projects</div></div>
    <div class="stat-card red"><div class="number"><?php echo $openComplaints; ?></div><div class="label">Open Disputes</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($totalPaid); ?></div><div class="label">Total Payments</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($platformFee); ?></div><div class="label">Platform Fees (10%)</div></div>
</div>

<div class="two-col">
    <!-- Section 3: AI Skills Management -->
    <div class="card">
        <h3>AI Skills Management</h3>
        <table class="table">
            <tr><th>Category</th><th>Skills</th><th>Services</th><th>Projects</th></tr>
            <?php while ($cat = $categories->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($cat['category_name']); ?></td>
                    <td><?php echo $cat['skill_count']; ?></td>
                    <td><?php echo $cat['service_count']; ?></td>
                    <td><?php echo $cat['total_projects']; ?></td>
                </tr>
            <?php } ?>
        </table>
        <p style="margin-top:12px;"><a href="categories.php">Manage categories, skills and services &rarr;</a></p>
    </div>

    <!-- Section 4: Disputes Resolution -->
    <div class="card">
        <h3>Disputes Resolution</h3>
        <?php if ($complaints->num_rows == 0) { echo '<p class="muted">No open complaints or disputes.</p>'; } ?>
        <table class="table">
            <?php while ($c = $complaints->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($c['subject']); ?></strong><br>
                        <span class="muted">
                            <?php echo esc($c['full_name']); ?> (<?php echo ucfirst($c['role']); ?>)
                            <?php if ($c['project_title'] != "") { echo "&middot; " . esc($c['project_title']); } ?>
                            &middot; <?php echo date("d M Y", strtotime($c['created_at'])); ?>
                        </span>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <p style="margin-top:12px;"><a href="complaints.php">Resolve complaints and disputes &rarr;</a></p>
    </div>
</div>

<!-- Section 5: Newest Users -->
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
    <p style="margin-top:12px;"><a href="users.php">Manage all users &rarr;</a> &nbsp;&middot;&nbsp; <a href="reports.php">View manager reports &rarr;</a></p>
</div>

<?php include "../includes/footer.php"; ?>
