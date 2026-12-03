<?php
// ---------------------------------------------------------------
// Freelancer - My Projects
// Projects I was hired for. An assigned project can be started.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "My Projects";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];

// Start Work button: project goes from Assigned to In Progress
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $project_id = (int)$_POST['project_id'];

    $stmt = $conn->prepare("UPDATE projects p
                            JOIN assignments a ON a.project_id = p.project_id
                            SET p.status = 'In Progress'
                            WHERE p.project_id = ? AND a.freelancer_id = ? AND p.status = 'Assigned'");
    $stmt->bind_param("ii", $project_id, $freelancer_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        set_message("Project started. Good luck!");
    } else {
        set_message("This project cannot be started.", "error");
    }
    header("Location: my_projects.php");
    exit();
}

// My assignments
$stmt = $conn->prepare("SELECT a.*, p.title, p.deadline, p.status AS project_status,
                               IFNULL(cl.company_name, u.full_name) AS client_name
                        FROM assignments a
                        JOIN projects p ON a.project_id = p.project_id
                        JOIN clients cl ON p.client_id = cl.client_id
                        JOIN users u ON cl.user_id = u.user_id
                        WHERE a.freelancer_id = ?
                        ORDER BY a.status = 'Completed', p.deadline");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$projects = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>My Projects</h1>
        <p>Projects clients have hired you for</p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Projects Table -->
<div class="card table-wrap">
    <table class="table">
        <tr><th>Project</th><th>Client</th><th>Started</th><th>Deadline</th><th>Agreed</th><th>Paid</th><th>Payment</th><th>Status</th><th></th></tr>
        <?php if ($projects->num_rows == 0) { echo '<tr><td colspan="9" class="muted">You have not been hired yet.</td></tr>'; } ?>
        <?php while ($p = $projects->fetch_assoc()) { ?>
            <tr>
                <td><strong><?php echo esc($p['title']); ?></strong></td>
                <td><?php echo esc($p['client_name']); ?></td>
                <td><?php echo $p['start_date']; ?></td>
                <td><?php echo $p['deadline']; ?></td>
                <td><?php echo money($p['agreed_amount']); ?></td>
                <td><?php echo money($p['amount_paid']); ?></td>
                <td><?php echo status_badge($p['payment_status']); ?></td>
                <td><?php echo status_badge($p['project_status']); ?></td>
                <td>
                    <?php if ($p['project_status'] == "Assigned") { ?>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="project_id" value="<?php echo $p['project_id']; ?>">
                            <button class="btn btn-small btn-success">Start Work</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
