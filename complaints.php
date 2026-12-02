<?php
// ---------------------------------------------------------------
// Complaints
// Clients and freelancers send complaints or disputes to the admin here.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

// Only logged in clients and freelancers can use this page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] != "client" && $_SESSION['role'] != "freelancer") {
    header("Location: index.php");
    exit();
}

$pageTitle = "Complaints";
$root = "";
$user_id = $_SESSION['user_id'];

// Projects this user is part of (for the drop-down)
if ($_SESSION['role'] == "client") {
    $stmt = $conn->prepare("SELECT project_id, title FROM projects WHERE client_id = ? ORDER BY title");
    $stmt->bind_param("i", $_SESSION['client_id']);
} else {
    $stmt = $conn->prepare("SELECT p.project_id, p.title FROM assignments a JOIN projects p ON a.project_id = p.project_id
                            WHERE a.freelancer_id = ? ORDER BY p.title");
    $stmt->bind_param("i", $_SESSION['freelancer_id']);
}
$stmt->execute();
$myProjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Save a new complaint
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $project_id = (int)$_POST['project_id'];

    $allowed = false;
    foreach ($myProjects as $p) {
        if ($p['project_id'] == $project_id) { $allowed = true; }
    }
    if (!$allowed) {
        $project_id = null;
    }

    if ($subject == "" || $description == "") {
        set_message("Please fill in the subject and description.", "error");
    } else {
        $stmt = $conn->prepare("INSERT INTO complaints (user_id, project_id, subject, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $user_id, $project_id, $subject, $description);
        $stmt->execute();
        set_message("Your complaint was sent to the admin.");
    }
    header("Location: complaints.php");
    exit();
}

// My complaints and the admin's replies
$stmt = $conn->prepare("SELECT c.*, p.title FROM complaints c LEFT JOIN projects p ON c.project_id = p.project_id
                        WHERE c.user_id = ? ORDER BY c.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$complaints = $stmt->get_result();

include "includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Complaints</h1>
        <p>Report a problem or dispute to the admin</p>
    </div>
</div>

<?php show_message(); ?>

<div class="two-col">
    <!-- Section 2: New Complaint Form -->
    <form method="POST" class="card">
        <h3>New Complaint</h3>
        <div class="form-group">
            <label>Subject *</label>
            <input type="text" name="subject" maxlength="150" required>
        </div>
        <div class="form-group">
            <label>Related Project</label>
            <select name="project_id">
                <option value="0">-- none --</option>
                <?php foreach ($myProjects as $p) { ?>
                    <option value="<?php echo $p['project_id']; ?>"><?php echo esc($p['title']); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label>Description *</label>
            <textarea name="description" required></textarea>
        </div>
        <button class="btn">Send Complaint</button>
    </form>

    <!-- Section 3: My Complaints -->
    <div class="card">
        <h3>My Complaints</h3>
        <?php if ($complaints->num_rows == 0) { echo '<p class="muted">You have not sent any complaints.</p>'; } ?>
        <?php while ($c = $complaints->fetch_assoc()) { ?>
            <div style="border-bottom:1px solid #eee; padding:10px 0;">
                <strong><?php echo esc($c['subject']); ?></strong> <?php echo status_badge($c['status']); ?><br>
                <span class="muted"><?php echo date("d M Y", strtotime($c['created_at'])); ?>
                    <?php if ($c['title']) echo " &middot; " . esc($c['title']); ?></span>
                <p><?php echo esc($c['description']); ?></p>
                <?php if ($c['admin_response']) { ?>
                    <p class="muted"><strong>Admin:</strong> <?php echo esc($c['admin_response']); ?></p>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>

<?php include "includes/footer.php"; ?>
