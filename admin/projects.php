<?php
// ---------------------------------------------------------------
// Admin - Monitor Projects
// List of every project with a status filter.
// Click a project (?id=) to see its details and all its proposals.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Monitor Projects";
$root = "../";

$statusList = ["Open", "Assigned", "In Progress", "Completed", "Cancelled"];
$statusFilter = $_GET['status'] ?? "";
$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

include "../includes/header.php";

// Project detail view
if ($projectId > 0) {
    $stmt = $conn->prepare("SELECT p.*, c.category_name, u.full_name AS client_name, cl.company_name
                            FROM projects p
                            JOIN ai_categories c ON p.category_id = c.category_id
                            JOIN clients cl ON p.client_id = cl.client_id
                            JOIN users u ON cl.user_id = u.user_id
                            WHERE p.project_id = ?");
    $stmt->bind_param("i", $projectId);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();

    if (!$project) {
        echo '<div class="alert alert-error">Project not found.</div>';
    } else {
        $stmt = $conn->prepare("SELECT pr.*, u.full_name, f.title
                                FROM proposals pr
                                JOIN freelancers f ON pr.freelancer_id = f.freelancer_id
                                JOIN users u ON f.user_id = u.user_id
                                WHERE pr.project_id = ?
                                ORDER BY pr.bid_amount");
        $stmt->bind_param("i", $projectId);
        $stmt->execute();
        $proposals = $stmt->get_result();
        ?>
        <p><a href="projects.php">&larr; Back to all projects</a></p>
        <!-- Section 1: Project Details -->
        <div class="card" style="margin-top:12px;">
            <div class="page-header" style="margin-bottom:8px;">
                <h1><?php echo esc($project['title']); ?></h1>
                <?php echo status_badge($project['status']); ?>
            </div>
            <p><span class="tag"><?php echo esc($project['category_name']); ?></span>
               Client: <strong><?php echo esc($project['client_name']); ?></strong>
               <?php if ($project['company_name']) echo "(" . esc($project['company_name']) . ")"; ?>
               &middot; Budget: <strong><?php echo money($project['budget']); ?></strong>
               &middot; Deadline: <?php echo $project['deadline']; ?></p>
            <p style="margin-top:10px;"><?php echo nl2br(esc($project['description'])); ?></p>
        </div>

        <!-- Section 2: Proposals For This Project -->
        <div class="card">
            <h3>Proposals (<?php echo $proposals->num_rows; ?>)</h3>
            <table class="table">
                <tr><th>Freelancer</th><th>Bid</th><th>Days</th><th>Cover Letter</th><th>Status</th><th>Sent</th></tr>
                <?php while ($pr = $proposals->fetch_assoc()) { ?>
                    <tr>
                        <td><strong><?php echo esc($pr['full_name']); ?></strong><br><span class="muted"><?php echo esc($pr['title']); ?></span></td>
                        <td><?php echo money($pr['bid_amount']); ?></td>
                        <td><?php echo $pr['delivery_days']; ?></td>
                        <td><?php echo esc($pr['cover_letter']); ?></td>
                        <td><?php echo status_badge($pr['status']); ?></td>
                        <td><?php echo date("d M Y", strtotime($pr['submitted_at'])); ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php
    }
    include "../includes/footer.php";
    exit();
}

// All projects list (with optional status filter)
$sql = "SELECT p.project_id, p.title, p.budget, p.deadline, p.status, c.category_name,
               IFNULL(cl.company_name, u.full_name) AS client_name,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count,
               fu.full_name AS freelancer_name
        FROM projects p
        JOIN ai_categories c ON p.category_id = c.category_id
        JOIN clients cl ON p.client_id = cl.client_id
        JOIN users u ON cl.user_id = u.user_id
        LEFT JOIN assignments a ON a.project_id = p.project_id
        LEFT JOIN freelancers f ON a.freelancer_id = f.freelancer_id
        LEFT JOIN users fu ON f.user_id = fu.user_id";

if (in_array($statusFilter, $statusList)) {
    $stmt = $conn->prepare($sql . " WHERE p.status = ? ORDER BY p.posted_date DESC");
    $stmt->bind_param("s", $statusFilter);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY p.posted_date DESC");
}
$stmt->execute();
$projects = $stmt->get_result();
?>

<!-- Section 3: Page Heading -->
<div class="page-header">
    <div>
        <h1>Monitor Projects</h1>
        <p>All projects posted on the platform</p>
    </div>
</div>

<!-- Section 4: Status Filter -->
<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Status</label>
        <select name="status">
            <option value="">All</option>
            <?php foreach ($statusList as $s) { ?>
                <option <?php if ($statusFilter == $s) echo "selected"; ?>><?php echo $s; ?></option>
            <?php } ?>
        </select>
    </div>
    <button class="btn">Filter</button>
</form>

<!-- Section 5: Projects Table -->
<div class="card table-wrap">
    <table class="table">
        <tr><th>#</th><th>Project</th><th>Client</th><th>Budget</th><th>Deadline</th><th>Proposals</th><th>Freelancer</th><th>Status</th><th></th></tr>
        <?php while ($p = $projects->fetch_assoc()) { ?>
            <tr>
                <td><?php echo $p['project_id']; ?></td>
                <td><strong><?php echo esc($p['title']); ?></strong><br><span class="tag"><?php echo esc($p['category_name']); ?></span></td>
                <td><?php echo esc($p['client_name']); ?></td>
                <td><?php echo money($p['budget']); ?></td>
                <td><?php echo $p['deadline']; ?></td>
                <td><?php echo $p['proposal_count']; ?></td>
                <td><?php echo $p['freelancer_name'] ? esc($p['freelancer_name']) : '<span class="muted">-</span>'; ?></td>
                <td><?php echo status_badge($p['status']); ?></td>
                <td><a class="btn btn-small btn-light" href="projects.php?id=<?php echo $p['project_id']; ?>">View</a></td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
