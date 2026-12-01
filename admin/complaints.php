<?php
// ---------------------------------------------------------------
// Admin - Disputes Resolution
// The admin reads complaints and disputes and writes a response to resolve them.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Disputes Resolution";
$root = "../";

// Save the admin's response and mark the complaint Resolved
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $complaint_id = (int)$_POST['complaint_id'];
    $response = trim($_POST['admin_response']);

    if ($response == "") {
        set_message("Please write a response before resolving.", "error");
    } else {
        $stmt = $conn->prepare("UPDATE complaints SET status = 'Resolved', admin_response = ? WHERE complaint_id = ?");
        $stmt->bind_param("si", $response, $complaint_id);
        $stmt->execute();
        set_message("Complaint marked as resolved.");
    }
    header("Location: complaints.php");
    exit();
}

// Open complaints first, then the newest
$complaints = $conn->query("SELECT c.*, u.full_name, u.role, p.title AS project_title
                            FROM complaints c
                            JOIN users u ON c.user_id = u.user_id
                            LEFT JOIN projects p ON c.project_id = p.project_id
                            ORDER BY c.status = 'Resolved', c.created_at DESC");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Disputes Resolution</h1>
        <p>Open complaints are shown first</p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Complaint Cards -->
<?php while ($c = $complaints->fetch_assoc()) { ?>
    <div class="card">
        <div class="page-header" style="margin-bottom:6px;">
            <h3 style="margin:0;"><?php echo esc($c['subject']); ?></h3>
            <?php echo status_badge($c['status']); ?>
        </div>
        <p class="muted">
            From <strong><?php echo esc($c['full_name']); ?></strong> (<?php echo ucfirst($c['role']); ?>)
            &middot; <?php echo date("d M Y", strtotime($c['created_at'])); ?>
            <?php if ($c['project_title']) echo " &middot; Project: " . esc($c['project_title']); ?>
        </p>
        <p style="margin:10px 0;"><?php echo nl2br(esc($c['description'])); ?></p>

        <?php if ($c['status'] == "Resolved") { ?>
            <div class="alert alert-success" style="margin:0;"><strong>Admin response:</strong> <?php echo esc($c['admin_response']); ?></div>
        <?php } else { ?>
            <form method="POST" class="filter-bar" style="margin:0;">
                <input type="hidden" name="complaint_id" value="<?php echo $c['complaint_id']; ?>">
                <div class="form-group" style="flex:1;">
                    <input type="text" name="admin_response" placeholder="Write how this was resolved..." style="width:100%;" required>
                </div>
                <button class="btn btn-success">Resolve</button>
            </form>
        <?php } ?>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
