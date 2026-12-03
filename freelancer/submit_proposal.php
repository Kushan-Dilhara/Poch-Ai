<?php
// ---------------------------------------------------------------
// Freelancer - Submit Proposal
// Send a bid for an open project (one proposal per project).
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "Send Proposal";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];
$project_id = (int)($_GET['project_id'] ?? 0);

$stmt = $conn->prepare("SELECT p.*, c.category_name, IFNULL(cl.company_name, u.full_name) AS client_name
                        FROM projects p
                        JOIN ai_categories c ON p.category_id = c.category_id
                        JOIN clients cl ON p.client_id = cl.client_id
                        JOIN users u ON cl.user_id = u.user_id
                        WHERE p.project_id = ? AND p.status = 'Open'");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

// Only open projects can get proposals
if (!$project) {
    set_message("This project is not open for proposals.", "error");
    header("Location: browse_projects.php");
    exit();
}

$errors = [];
$bid = $project['budget'];
$days = "";
$cover = "";

// Check and save the proposal
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $bid = $_POST['bid_amount'];
    $days = $_POST['delivery_days'];
    $cover = trim($_POST['cover_letter']);

    if (!is_numeric($bid) || $bid <= 0) {
        $errors[] = "Bid amount must be greater than 0.";
    }
    if (!ctype_digit((string)$days) || $days <= 0) {
        $errors[] = "Delivery days must be a whole number greater than 0.";
    }
    if (strlen($cover) < 20) {
        $errors[] = "Please write a cover letter (at least 20 characters).";
    }

    if (count($errors) == 0) {
        try {
            $stmt = $conn->prepare("INSERT INTO proposals (project_id, freelancer_id, bid_amount, delivery_days, cover_letter) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iidis", $project_id, $freelancer_id, $bid, $days, $cover);
            $stmt->execute();
            set_message("Proposal sent! You will see the result in My Proposals.");
            header("Location: my_proposals.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $errors[] = "You have already sent a proposal for this project.";
            } else {
                $errors[] = "Could not send the proposal. Please try again.";
            }
        }
    }
}

$stmt = $conn->prepare("SELECT requirement_text, priority FROM project_requirements WHERE project_id = ? ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$requirements = $stmt->get_result();

include "../includes/header.php";
?>

<p><a href="browse_projects.php">&larr; Back to projects</a></p>

<!-- Section 1: Project Details -->
<div class="card" style="margin-top:12px;">
    <div class="page-header" style="margin-bottom:6px;">
        <h1><?php echo esc($project['title']); ?></h1>
        <div class="budget" style="color:#059669; font-weight:bold; font-size:1.3em;"><?php echo money($project['budget']); ?></div>
    </div>
    <p><span class="tag"><?php echo esc($project['category_name']); ?></span>
       <span class="muted">by <?php echo esc($project['client_name']); ?> &middot; deadline <?php echo $project['deadline']; ?></span></p>
    <p style="margin:12px 0;"><?php echo nl2br(esc($project['description'])); ?></p>
    <?php if ($requirements->num_rows > 0) { ?>
        <strong>Requirements:</strong>
        <ul class="error-list">
            <?php while ($r = $requirements->fetch_assoc()) { ?>
                <li><?php echo esc($r['requirement_text']); ?> <span class="muted">(<?php echo $r['priority']; ?>)</span></li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="alert alert-error"><ul class="error-list"><?php foreach ($errors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul></div>
<?php } ?>

<!-- Section 2: Proposal Form -->
<form method="POST" class="card" style="max-width:700px;">
    <h3>Your Proposal</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Bid Amount (USD) *</label>
            <input type="number" name="bid_amount" step="0.01" min="1" value="<?php echo esc($bid); ?>" required>
        </div>
        <div class="form-group">
            <label>Delivery Time (days) *</label>
            <input type="number" name="delivery_days" min="1" value="<?php echo esc($days); ?>" required>
        </div>
    </div>
    <div class="form-group">
        <label>Cover Letter *</label>
        <textarea name="cover_letter" placeholder="Explain why you are a good fit for this project" required><?php echo esc($cover); ?></textarea>
    </div>
    <p class="muted" style="margin-bottom:12px;">Note: the platform keeps a 10% service fee from each payment.</p>
    <button class="btn">Send Proposal</button>
</form>

<?php include "../includes/footer.php"; ?>
