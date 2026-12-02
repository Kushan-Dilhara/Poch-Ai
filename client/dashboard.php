<?php
// ---------------------------------------------------------------
// Client Dashboard
// Summary of the client's projects and money still to pay.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Client Dashboard";
$root = "../";
$client_id = $_SESSION['client_id'];

// Totals from the vw_client_summary view
$stmt = $conn->prepare("SELECT * FROM vw_client_summary WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

// Money still to pay, from vw_project_payment_summary
$stmt = $conn->prepare("SELECT IFNULL(SUM(outstanding), 0) AS due FROM vw_project_payment_summary WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$due = $stmt->get_result()->fetch_assoc()['due'];

// The 5 newest projects
$stmt = $conn->prepare("SELECT p.project_id, p.title, p.budget, p.deadline, p.status,
                               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count
                        FROM projects p
                        WHERE p.client_id = ?
                        ORDER BY p.posted_date DESC LIMIT 5");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$projects = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Welcome, <?php echo esc($_SESSION['full_name']); ?></h1>
        <p><?php echo esc($summary['company_name']); ?></p>
    </div>
    <a href="post_project.php" class="btn">+ Post a Project</a>
</div>

<?php show_message(); ?>

<!-- Section 2: Project Statistics -->
<div class="stats">
    <div class="stat-card"><div class="number"><?php echo $summary['total_projects']; ?></div><div class="label">Projects Posted</div></div>
    <div class="stat-card orange"><div class="number"><?php echo $summary['open_projects']; ?></div><div class="label">Open (waiting)</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $summary['active_projects']; ?></div><div class="label">Active</div></div>
    <div class="stat-card green"><div class="number"><?php echo $summary['completed_projects']; ?></div><div class="label">Completed</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($summary['total_spent']); ?></div><div class="label">Total Spent</div></div>
    <div class="stat-card red"><div class="number money"><?php echo money($due); ?></div><div class="label">Amount Due</div></div>
</div>

<!-- Section 3: Recent Projects -->
<div class="card">
    <h3>Recent Projects</h3>
    <?php if ($projects->num_rows == 0) { ?>
        <p class="muted">You have not posted any projects yet. <a href="post_project.php">Post your first project</a>.</p>
    <?php } else { ?>
        <table class="table">
            <tr><th>Project</th><th>Budget</th><th>Deadline</th><th>Proposals</th><th>Status</th><th></th></tr>
            <?php while ($p = $projects->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($p['title']); ?></td>
                    <td><?php echo money($p['budget']); ?></td>
                    <td><?php echo $p['deadline']; ?></td>
                    <td><?php echo $p['proposal_count']; ?></td>
                    <td><?php echo status_badge($p['status']); ?></td>
                    <td><a href="proposals.php?project_id=<?php echo $p['project_id']; ?>" class="btn btn-small btn-light">View</a></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</div>

<?php include "../includes/footer.php"; ?>
