<?php
// ---------------------------------------------------------------
// Client - Proposals
// See every proposal for one project and hire a freelancer.
// Hiring adds an assignment row, and Trigger 1 updates the project and proposal statuses.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Project Proposals";
$root = "../";
$client_id = $_SESSION['client_id'];
$project_id = (int)($_GET['project_id'] ?? 0);

$stmt = $conn->prepare("SELECT p.*, c.category_name FROM projects p
                        JOIN ai_categories c ON p.category_id = c.category_id
                        WHERE p.project_id = ? AND p.client_id = ?");
$stmt->bind_param("ii", $project_id, $client_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

// Stop if the project is not this client's
if (!$project) {
    set_message("Project not found.", "error");
    header("Location: my_projects.php");
    exit();
}

// Hire button pressed
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['proposal_id'])) {
    $proposal_id = (int)$_POST['proposal_id'];

    $stmt = $conn->prepare("SELECT freelancer_id, bid_amount FROM proposals WHERE proposal_id = ? AND project_id = ? AND status = 'Pending'");
    $stmt->bind_param("ii", $proposal_id, $project_id);
    $stmt->execute();
    $proposal = $stmt->get_result()->fetch_assoc();

    if ($project['status'] != "Open") {
        set_message("A freelancer is already hired for this project.", "error");
    } elseif (!$proposal) {
        set_message("Proposal not found.", "error");
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO assignments (project_id, freelancer_id, proposal_id, agreed_amount, start_date)
                                    VALUES (?, ?, ?, ?, CURDATE())");
            $stmt->bind_param("iiid", $project_id, $proposal['freelancer_id'], $proposal_id, $proposal['bid_amount']);
            $stmt->execute();
            set_message("Freelancer hired! The project is now Assigned and the other proposals were rejected automatically.");
        } catch (mysqli_sql_exception $e) {
            set_message("Could not hire this freelancer. Please try again.", "error");
        }
    }
    header("Location: proposals.php?project_id=" . $project_id);
    exit();
}

// Skills and requirements of the project
$stmt = $conn->prepare("SELECT s.skill_name FROM project_skills ps JOIN skills s ON ps.skill_id = s.skill_id WHERE ps.project_id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$skills = $stmt->get_result();

$stmt = $conn->prepare("SELECT requirement_text, priority FROM project_requirements WHERE project_id = ? ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$requirements = $stmt->get_result();

// Proposals with each freelancer's rating (fn_user_rating UDF)
$stmt = $conn->prepare("SELECT pr.*, u.full_name, f.title, f.experience_years, fn_user_rating(u.user_id) AS rating
                        FROM proposals pr
                        JOIN freelancers f ON pr.freelancer_id = f.freelancer_id
                        JOIN users u ON f.user_id = u.user_id
                        WHERE pr.project_id = ?
                        ORDER BY pr.status = 'Accepted' DESC, pr.bid_amount");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$proposals = $stmt->get_result();

include "../includes/header.php";
?>

<p><a href="my_projects.php">&larr; Back to my projects</a></p>

<?php show_message(); ?>

<!-- Section 1: Project Details -->
<div class="card" style="margin-top:12px;">
    <div class="page-header" style="margin-bottom:8px;">
        <h1><?php echo esc($project['title']); ?></h1>
        <?php echo status_badge($project['status']); ?>
    </div>
    <p><span class="tag"><?php echo esc($project['category_name']); ?></span>
       Budget: <strong><?php echo money($project['budget']); ?></strong> &middot; Deadline: <?php echo $project['deadline']; ?></p>
    <p style="margin:12px 0;"><?php echo nl2br(esc($project['description'])); ?></p>

    <p><strong>Skills:</strong>
        <?php while ($s = $skills->fetch_assoc()) { echo '<span class="tag">' . esc($s['skill_name']) . '</span>'; } ?>
    </p>

    <?php if ($requirements->num_rows > 0) { ?>
        <p style="margin-top:10px;"><strong>Requirements:</strong></p>
        <ul class="error-list">
            <?php while ($r = $requirements->fetch_assoc()) { ?>
                <li><?php echo esc($r['requirement_text']); ?> <span class="muted">(<?php echo $r['priority']; ?>)</span></li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>

<!-- Section 2: Proposals -->
<div class="card table-wrap">
    <h3>Proposals (<?php echo $proposals->num_rows; ?>)</h3>
    <?php if ($proposals->num_rows == 0) { ?>
        <p class="muted">No proposals yet. Freelancers will see your project in their "Browse Projects" page.</p>
    <?php } else { ?>
        <table class="table">
            <tr><th>Freelancer</th><th>Rating</th><th>Bid</th><th>Days</th><th>Cover Letter</th><th>Status</th><th></th></tr>
            <?php while ($pr = $proposals->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($pr['full_name']); ?></strong><br>
                        <span class="muted"><?php echo esc($pr['title']); ?> &middot; <?php echo $pr['experience_years']; ?> yrs</span></td>
                    <td><?php echo stars($pr['rating']); ?></td>
                    <td><?php echo money($pr['bid_amount']); ?></td>
                    <td><?php echo $pr['delivery_days']; ?></td>
                    <td><?php echo esc($pr['cover_letter']); ?></td>
                    <td><?php echo status_badge($pr['status']); ?></td>
                    <td>
                        <?php if ($project['status'] == "Open" && $pr['status'] == "Pending") { ?>
                            <form method="POST" class="inline-form">
                                <input type="hidden" name="proposal_id" value="<?php echo $pr['proposal_id']; ?>">
                                <button class="btn btn-small btn-success" onclick="return confirm('Hire this freelancer for <?php echo money($pr['bid_amount']); ?>?');">Hire</button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</div>

<?php include "../includes/footer.php"; ?>
