<?php
// ---------------------------------------------------------------
// Client - My Projects
// Track every project. Open projects can be cancelled,
// and projects in progress can be marked complete.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "My Projects";
$root = "../";
$client_id = $_SESSION['client_id'];

// Cancel or Complete button pressed
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $project_id = (int)$_POST['project_id'];
    $action = $_POST['action'];

    $stmt = $conn->prepare("SELECT status FROM projects WHERE project_id = ? AND client_id = ?");
    $stmt->bind_param("ii", $project_id, $client_id);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();

    if (!$project) {
        set_message("Project not found.", "error");
    } elseif ($action == "cancel" && $project['status'] == "Open") {
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE projects SET status = 'Cancelled' WHERE project_id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE proposals SET status = 'Rejected' WHERE project_id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $conn->commit();
        set_message("Project cancelled.");
    } elseif ($action == "complete" && $project['status'] == "In Progress") {
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE projects SET status = 'Completed' WHERE project_id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $stmt = $conn->prepare("UPDATE assignments SET status = 'Completed', end_date = CURDATE() WHERE project_id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $conn->commit();
        set_message("Project marked as completed. Please pay any balance and leave a review.");
    } else {
        set_message("This action is not allowed for the project's current status.", "error");
    }
    header("Location: my_projects.php");
    exit();
}

// All my projects with the number of proposals
$stmt = $conn->prepare("SELECT p.project_id, p.title, p.budget, p.deadline, p.status, p.posted_date, c.category_name,
                               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count,
                               fu.full_name AS freelancer_name, a.payment_status
                        FROM projects p
                        JOIN ai_categories c ON p.category_id = c.category_id
                        LEFT JOIN assignments a ON a.project_id = p.project_id
                        LEFT JOIN freelancers f ON a.freelancer_id = f.freelancer_id
                        LEFT JOIN users fu ON f.user_id = fu.user_id
                        WHERE p.client_id = ?
                        ORDER BY p.posted_date DESC");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$projects = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>My Projects</h1>
        <p>Track the status of every project you posted</p>
    </div>
    <a href="post_project.php" class="btn">+ Post a Project</a>
</div>

<?php show_message(); ?>

<!-- Section 2: Projects Table -->
<div class="card table-wrap">
    <table class="table">
        <tr><th>Project</th><th>Budget</th><th>Deadline</th><th>Proposals</th><th>Freelancer</th><th>Payment</th><th>Status</th><th>Actions</th></tr>
        <?php if ($projects->num_rows == 0) { echo '<tr><td colspan="8" class="muted">No projects yet.</td></tr>'; } ?>
        <?php while ($p = $projects->fetch_assoc()) { ?>
            <tr>
                <td><strong><?php echo esc($p['title']); ?></strong><br><span class="tag"><?php echo esc($p['category_name']); ?></span></td>
                <td><?php echo money($p['budget']); ?></td>
                <td><?php echo $p['deadline']; ?></td>
                <td><?php echo $p['proposal_count']; ?></td>
                <td><?php echo $p['freelancer_name'] ? esc($p['freelancer_name']) : '<span class="muted">-</span>'; ?></td>
                <td><?php echo $p['payment_status'] ? status_badge($p['payment_status']) : '<span class="muted">-</span>'; ?></td>
                <td><?php echo status_badge($p['status']); ?></td>
                <td class="actions">
                    <a href="proposals.php?project_id=<?php echo $p['project_id']; ?>" class="btn btn-small btn-light">Details</a>
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="project_id" value="<?php echo $p['project_id']; ?>">
                        <?php if ($p['status'] == "Open") { ?>
                            <button name="action" value="cancel" class="btn btn-small btn-danger" onclick="return confirm('Cancel this project?');">Cancel</button>
                        <?php } elseif ($p['status'] == "In Progress") { ?>
                            <button name="action" value="complete" class="btn btn-small btn-success" onclick="return confirm('Mark this project as completed?');">Mark Completed</button>
                        <?php } ?>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
