<?php
// ---------------------------------------------------------------
// Freelancer Dashboard
// Summary of the freelancer's work and projects that match their skills.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "Freelancer Dashboard";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];

// Totals from the vw_freelancer_summary view
$stmt = $conn->prepare("SELECT * FROM vw_freelancer_summary WHERE freelancer_id = ?");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM proposals WHERE freelancer_id = ? AND status = 'Pending'");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['c'];

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM freelancer_skills WHERE freelancer_id = ?");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$skillCount = $stmt->get_result()->fetch_assoc()['c'];

// Projects I am working on now
$stmt = $conn->prepare("SELECT p.title, p.deadline, p.status, a.agreed_amount, a.amount_paid
                        FROM assignments a JOIN projects p ON a.project_id = p.project_id
                        WHERE a.freelancer_id = ? AND a.status = 'Active'
                        ORDER BY p.deadline");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$active = $stmt->get_result();

// Open projects that need at least one of my skills
$stmt = $conn->prepare("SELECT DISTINCT p.project_id, p.title, p.budget, p.deadline
                        FROM projects p
                        JOIN project_skills ps ON p.project_id = ps.project_id
                        JOIN freelancer_skills fs ON ps.skill_id = fs.skill_id
                        WHERE fs.freelancer_id = ? AND p.status = 'Open'
                          AND p.project_id NOT IN (SELECT project_id FROM proposals WHERE freelancer_id = ?)
                        ORDER BY p.posted_date DESC LIMIT 5");
$stmt->bind_param("ii", $freelancer_id, $freelancer_id);
$stmt->execute();
$matches = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Welcome, <?php echo esc($_SESSION['full_name']); ?></h1>
        <p><?php echo esc($summary['title']); ?> &middot; <?php echo stars($summary['avg_rating']); ?></p>
    </div>
    <a href="browse_projects.php" class="btn">Browse Projects</a>
</div>

<?php show_message(); ?>

<?php if ($skillCount == 0) { ?>
    <div class="alert alert-info">Add your AI skills in <a href="profile.php">My Profile</a> so clients can find you.</div>
<?php } ?>

<!-- Section 2: My Statistics -->
<div class="stats">
    <div class="stat-card orange"><div class="number"><?php echo $pending; ?></div><div class="label">Pending Proposals</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $active->num_rows; ?></div><div class="label">Active Projects</div></div>
    <div class="stat-card green"><div class="number"><?php echo $summary['completed_projects']; ?></div><div class="label">Completed</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($summary['total_received']); ?></div><div class="label">Total Received</div></div>
</div>

<div class="two-col">
    <!-- Section 3: Current Work -->
    <div class="card">
        <h3>Current Work</h3>
        <?php if ($active->num_rows == 0) { echo '<p class="muted">No active projects.</p>'; } ?>
        <table class="table">
            <?php while ($a = $active->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($a['title']); ?></strong><br><span class="muted">Due <?php echo $a['deadline']; ?></span></td>
                    <td><?php echo status_badge($a['status']); ?></td>
                    <td><?php echo money($a['amount_paid']); ?> / <?php echo money($a['agreed_amount']); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <!-- Section 4: Projects Matching My Skills -->
    <div class="card">
        <h3>Projects Matching My Skills</h3>
        <?php if ($matches->num_rows == 0) { echo '<p class="muted">No new matching projects.</p>'; } ?>
        <table class="table">
            <?php while ($m = $matches->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($m['title']); ?></strong><br><span class="muted">Deadline <?php echo $m['deadline']; ?></span></td>
                    <td><?php echo money($m['budget']); ?></td>
                    <td><a href="submit_proposal.php?project_id=<?php echo $m['project_id']; ?>" class="btn btn-small">Apply</a></td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
