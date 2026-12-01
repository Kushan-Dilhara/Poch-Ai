<?php
// ---------------------------------------------------------------
// Open Projects (public page)
// Anyone can see the open projects. ?id= shows one project with
// its skills and requirements. Freelancers can go straight to
// sending a proposal; visitors are asked to log in first.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Open Projects";
$root = "";

$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = trim($_GET['search'] ?? "");
$role = $_SESSION['role'] ?? "";

include "includes/header.php";

// Project detail view
if ($projectId > 0) {
    $stmt = $conn->prepare("SELECT p.*, c.category_name, IFNULL(cl.company_name, u.full_name) AS client_name
                            FROM projects p
                            JOIN ai_categories c ON p.category_id = c.category_id
                            JOIN clients cl ON p.client_id = cl.client_id
                            JOIN users u ON cl.user_id = u.user_id
                            WHERE p.project_id = ? AND p.status = 'Open'");
    $stmt->bind_param("i", $projectId);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();

    if (!$project) {
        echo '<div class="panel"><div class="alert alert-error">This project is not open or does not exist.</div>
              <a href="projects.php">&larr; Back to all projects</a></div>';
    } else {
        // Skills and requirements of the project
        $stmt = $conn->prepare("SELECT s.skill_name FROM project_skills ps JOIN skills s ON ps.skill_id = s.skill_id WHERE ps.project_id = ?");
        $stmt->bind_param("i", $projectId);
        $stmt->execute();
        $skills = $stmt->get_result();

        $stmt = $conn->prepare("SELECT requirement_text, priority FROM project_requirements WHERE project_id = ?
                                ORDER BY FIELD(priority, 'High', 'Medium', 'Low')");
        $stmt->bind_param("i", $projectId);
        $stmt->execute();
        $requirements = $stmt->get_result();
        ?>
        <!-- Section 1: Project Details -->
        <section class="panel">
            <p><a href="projects.php">&larr; Back to all projects</a></p>
            <div class="card" style="margin-top:12px;">
                <div class="page-header">
                    <div>
                        <span class="badge badge-open">Open</span>
                        <h1 style="margin-top:6px;"><?php echo esc($project['title']); ?></h1>
                        <p>by <?php echo esc($project['client_name']); ?> &middot; <span class="tag"><?php echo esc($project['category_name']); ?></span></p>
                    </div>
                    <div class="project-card" style="margin:0;">
                        <div class="muted">Budget</div>
                        <div class="budget"><?php echo money($project['budget']); ?></div>
                        <div class="muted">Deadline: <?php echo date("d M Y", strtotime($project['deadline'])); ?></div>
                    </div>
                </div>
                <p><?php echo nl2br(esc($project['description'])); ?></p>

                <h3 style="margin-top:18px;">Skills Needed</h3>
                <p><?php while ($s = $skills->fetch_assoc()) { echo '<span class="tag">' . esc($s['skill_name']) . '</span>'; } ?></p>

                <h3 style="margin-top:18px;">Requirements</h3>
                <table class="table">
                    <?php while ($r = $requirements->fetch_assoc()) { ?>
                        <tr><td><?php echo esc($r['requirement_text']); ?></td><td><?php echo status_badge($r['priority']); ?></td></tr>
                    <?php } ?>
                </table>

                <!-- Section 2: Send A Proposal -->
                <p style="margin-top:18px;">
                    <?php if ($role == "freelancer") { ?>
                        <a href="freelancer/submit_proposal.php?project_id=<?php echo $project['project_id']; ?>" class="btn btn-arrow">Send a Proposal</a>
                    <?php } elseif ($role == "") { ?>
                        <a href="login.php" class="btn">Log in as a freelancer to send a proposal</a>
                    <?php } else { ?>
                        <span class="muted">Only freelancers can send proposals.</span>
                    <?php } ?>
                </p>
            </div>
        </section>
        <?php
    }
    include "includes/footer.php";
    exit();
}

// All open projects, with optional category and keyword filters
$sql = "SELECT p.project_id, p.title, p.description, p.budget, p.deadline, c.category_name,
               IFNULL(cl.company_name, u.full_name) AS client_name,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count
        FROM projects p
        JOIN ai_categories c ON p.category_id = c.category_id
        JOIN clients cl ON p.client_id = cl.client_id
        JOIN users u ON cl.user_id = u.user_id
        WHERE p.status = 'Open'";
$types = "";
$params = [];
if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $types .= "i";
    $params[] = $category_id;
}
if ($search != "") {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $types .= "ss";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}
$sql .= " ORDER BY p.posted_date DESC";

$stmt = $conn->prepare($sql);
if ($types != "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$projects = $stmt->get_result();

$categories = $conn->query("SELECT category_id, category_name FROM ai_categories ORDER BY category_name");
?>

<!-- Section 3: Page Heading -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Open AI Projects</h2>
            <p><?php echo $projects->num_rows; ?> project(s) waiting for proposals</p>
        </div>
    </div>

    <!-- Section 4: Filters -->
    <form method="GET" class="filter-bar">
        <div class="form-group">
            <label>Category</label>
            <select name="category">
                <option value="0">All categories</option>
                <?php while ($c = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo $c['category_id']; ?>" <?php if ($c['category_id'] == $category_id) echo "selected"; ?>>
                        <?php echo esc($c['category_name']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label>Search</label>
            <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="e.g. chatbot">
        </div>
        <button type="submit" class="btn">Filter</button>
    </form>

    <!-- Section 5: Project List -->
    <?php if ($projects->num_rows == 0) { echo '<p class="muted">No projects match your search.</p>'; } ?>
    <div class="grid-3">
        <?php while ($p = $projects->fetch_assoc()) { ?>
            <div class="open-card">
                <div class="top">
                    <span class="badge badge-open">Open</span>
                    <strong><?php echo money($p['budget']); ?></strong>
                </div>
                <h3><?php echo esc($p['title']); ?></h3>
                <p class="muted">by <?php echo esc($p['client_name']); ?></p>
                <p><span class="tag"><?php echo esc($p['category_name']); ?></span>
                   <span class="muted"><?php echo $p['proposal_count']; ?> proposal(s)</span></p>
                <div class="bottom">
                    <span class="muted">Deadline: <?php echo date("d M Y", strtotime($p['deadline'])); ?></span>
                    <a href="projects.php?id=<?php echo $p['project_id']; ?>">Details &rarr;</a>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<?php include "includes/footer.php"; ?>
