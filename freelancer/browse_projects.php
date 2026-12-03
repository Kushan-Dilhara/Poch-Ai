<?php
// ---------------------------------------------------------------
// Freelancer - Browse Projects
// All open projects, with category and keyword filters.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "Browse Projects";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];

$category_id = (int)($_GET['category_id'] ?? 0);
$search = trim($_GET['search'] ?? "");
$like = "%" . $search . "%";

// Open projects, and whether I already sent a proposal
$sql = "SELECT p.project_id, p.title, p.description, p.budget, p.deadline, p.posted_date, c.category_name,
               IFNULL(cl.company_name, u.full_name) AS client_name,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.freelancer_id = ?) AS already_applied
        FROM projects p
        JOIN ai_categories c ON p.category_id = c.category_id
        JOIN clients cl ON p.client_id = cl.client_id
        JOIN users u ON cl.user_id = u.user_id
        WHERE p.status = 'Open'
          AND (p.title LIKE ? OR p.description LIKE ?)";

// Add the filters only when they are used
if ($category_id > 0) {
    $stmt = $conn->prepare($sql . " AND p.category_id = ? ORDER BY p.posted_date DESC");
    $stmt->bind_param("issi", $freelancer_id, $like, $like, $category_id);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY p.posted_date DESC");
    $stmt->bind_param("iss", $freelancer_id, $like, $like);
}
$stmt->execute();
$projects = $stmt->get_result();

$categories = $conn->query("SELECT category_id, category_name FROM ai_categories ORDER BY category_name");

$skillStmt = $conn->prepare("SELECT s.skill_name FROM project_skills ps JOIN skills s ON ps.skill_id = s.skill_id WHERE ps.project_id = ?");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Browse Projects</h1>
        <p><?php echo $projects->num_rows; ?> open project(s)</p>
    </div>
</div>

<!-- Section 2: Filters -->
<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Category</label>
        <select name="category_id">
            <option value="0">All categories</option>
            <?php while ($c = $categories->fetch_assoc()) { ?>
                <option value="<?php echo $c['category_id']; ?>" <?php if ($category_id == $c['category_id']) echo "selected"; ?>><?php echo esc($c['category_name']); ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="form-group">
        <label>Search</label>
        <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="e.g. chatbot">
    </div>
    <button class="btn">Search</button>
</form>

<?php if ($projects->num_rows == 0) { ?>
    <div class="alert alert-info">No open projects match your search.</div>
<?php } ?>

<!-- Section 3: Project List -->
<?php while ($p = $projects->fetch_assoc()) { ?>
    <div class="project-card">
        <div class="top">
            <div>
                <h3><?php echo esc($p['title']); ?></h3>
                <span class="tag"><?php echo esc($p['category_name']); ?></span>
                <span class="muted">by <?php echo esc($p['client_name']); ?> &middot; deadline <?php echo $p['deadline']; ?> &middot; <?php echo $p['proposal_count']; ?> proposal(s)</span>
            </div>
            <div class="budget"><?php echo money($p['budget']); ?></div>
        </div>
        <p><?php echo esc($p['description']); ?></p>
        <p>
            <?php
            $skillStmt->bind_param("i", $p['project_id']);
            $skillStmt->execute();
            $skills = $skillStmt->get_result();
            while ($s = $skills->fetch_assoc()) { echo '<span class="tag">' . esc($s['skill_name']) . '</span>'; }
            ?>
        </p>
        <?php if ($p['already_applied'] > 0) { ?>
            <span class="badge badge-pending">You already applied</span>
        <?php } else { ?>
            <a href="submit_proposal.php?project_id=<?php echo $p['project_id']; ?>" class="btn btn-small">Send Proposal</a>
        <?php } ?>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
