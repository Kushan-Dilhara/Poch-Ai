<?php
// ---------------------------------------------------------------
// Freelancer - My Proposals
// All proposals I sent. Pending ones can be withdrawn.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "My Proposals";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];

// Withdraw a pending proposal
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $proposal_id = (int)$_POST['proposal_id'];

    $stmt = $conn->prepare("DELETE FROM proposals WHERE proposal_id = ? AND freelancer_id = ? AND status = 'Pending'");
    $stmt->bind_param("ii", $proposal_id, $freelancer_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        set_message("Proposal withdrawn.");
    } else {
        set_message("Only pending proposals can be withdrawn.", "error");
    }
    header("Location: my_proposals.php");
    exit();
}

// My proposals with the project status
$stmt = $conn->prepare("SELECT pr.*, p.title, p.budget, p.status AS project_status
                        FROM proposals pr JOIN projects p ON pr.project_id = p.project_id
                        WHERE pr.freelancer_id = ?
                        ORDER BY pr.submitted_at DESC");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$proposals = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>My Proposals</h1>
        <p>Proposals you have sent to clients</p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Proposals Table -->
<div class="card table-wrap">
    <table class="table">
        <tr><th>Project</th><th>Budget</th><th>My Bid</th><th>Days</th><th>Sent</th><th>Status</th><th></th></tr>
        <?php if ($proposals->num_rows == 0) { echo '<tr><td colspan="7" class="muted">No proposals yet. <a href="browse_projects.php">Browse projects</a>.</td></tr>'; } ?>
        <?php while ($p = $proposals->fetch_assoc()) { ?>
            <tr>
                <td><strong><?php echo esc($p['title']); ?></strong><br><span class="muted">Project: <?php echo esc($p['project_status']); ?></span></td>
                <td><?php echo money($p['budget']); ?></td>
                <td><?php echo money($p['bid_amount']); ?></td>
                <td><?php echo $p['delivery_days']; ?></td>
                <td><?php echo date("d M Y", strtotime($p['submitted_at'])); ?></td>
                <td><?php echo status_badge($p['status']); ?></td>
                <td>
                    <?php if ($p['status'] == "Pending") { ?>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Withdraw this proposal?');">
                            <input type="hidden" name="proposal_id" value="<?php echo $p['proposal_id']; ?>">
                            <button class="btn btn-small btn-danger">Withdraw</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
