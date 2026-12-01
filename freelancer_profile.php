<?php
// ---------------------------------------------------------------
// Freelancer Profile (public page)
// Anyone can view a freelancer's profile: details, skills,
// services with prices and the reviews clients gave them.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Freelancer Profile";
$root = "";

$freelancer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Profile details and totals from the vw_freelancer_summary view
$stmt = $conn->prepare("SELECT f.*, u.full_name, u.created_at, v.total_projects, v.completed_projects, v.avg_rating
                        FROM freelancers f
                        JOIN users u ON f.user_id = u.user_id
                        JOIN vw_freelancer_summary v ON v.freelancer_id = f.freelancer_id
                        WHERE f.freelancer_id = ? AND u.status = 'Active'");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$fl = $stmt->get_result()->fetch_assoc();

include "includes/header.php";

// Stop here if the freelancer does not exist or is suspended
if (!$fl) {
    echo '<div class="panel"><div class="alert alert-error">Freelancer not found.</div><a href="index.php">&larr; Back to home</a></div>';
    include "includes/footer.php";
    exit();
}

// Skills, expert ones first
$stmt = $conn->prepare("SELECT s.skill_name, fs.skill_level FROM freelancer_skills fs
                        JOIN skills s ON fs.skill_id = s.skill_id
                        WHERE fs.freelancer_id = ?
                        ORDER BY FIELD(fs.skill_level, 'Expert', 'Intermediate', 'Beginner'), s.skill_name");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$skills = $stmt->get_result();

// Services and prices
$stmt = $conn->prepare("SELECT s.service_name, s.description, fs.price FROM freelancer_services fs
                        JOIN services s ON fs.service_id = s.service_id
                        WHERE fs.freelancer_id = ? ORDER BY fs.price");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$services = $stmt->get_result();

// Reviews this freelancer received
$stmt = $conn->prepare("SELECT r.rating, r.comment, r.review_date, p.title, IFNULL(cl.company_name, u.full_name) AS reviewer
                        FROM reviews r
                        JOIN assignments a ON r.assignment_id = a.assignment_id
                        JOIN projects p ON a.project_id = p.project_id
                        JOIN users u ON r.reviewer_id = u.user_id
                        LEFT JOIN clients cl ON cl.user_id = u.user_id
                        WHERE r.reviewee_id = ?
                        ORDER BY r.review_date DESC");
$stmt->bind_param("i", $fl['user_id']);
$stmt->execute();
$reviews = $stmt->get_result();

$role = $_SESSION['role'] ?? "";
?>

<section class="panel">
    <p><a href="index.php">&larr; Back to home</a></p>

    <!-- Section 1: Profile Heading -->
    <div class="card" style="margin-top:12px;">
        <div class="page-header" style="margin-bottom:0;">
            <div class="profile-head">
                <div class="avatar big"><?php echo strtoupper(substr($fl['full_name'], 0, 1)); ?></div>
                <div>
                    <h1><?php echo esc($fl['full_name']); ?><span class="verified">&#10004;</span></h1>
                    <p class="muted"><?php echo esc($fl['title']); ?> &middot; <?php echo esc($fl['country']); ?></p>
                    <p><?php echo stars($fl['avg_rating']); ?></p>
                </div>
            </div>
            <div>
                <?php if ($role == "client") { ?>
                    <a href="client/post_project.php" class="btn">Post a Project</a>
                <?php } elseif ($role == "") { ?>
                    <a href="register.php?role=client" class="btn">Hire Me</a>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Section 2: Quick Facts -->
    <div class="stats">
        <div class="stat-card"><div class="number money"><?php echo money($fl['hourly_rate']); ?></div><div class="label">Per hour</div></div>
        <div class="stat-card blue"><div class="number"><?php echo $fl['experience_years']; ?></div><div class="label">Years experience</div></div>
        <div class="stat-card green"><div class="number"><?php echo $fl['completed_projects']; ?></div><div class="label">Projects completed</div></div>
        <div class="stat-card orange"><div class="number"><?php echo date("Y", strtotime($fl['created_at'])); ?></div><div class="label">Member since</div></div>
    </div>

    <div class="two-col">
        <!-- Section 3: About And Skills -->
        <div class="card">
            <h3>About</h3>
            <p><?php echo $fl['bio'] ? nl2br(esc($fl['bio'])) : '<span class="muted">No bio yet.</span>'; ?></p>

            <h3 style="margin-top:18px;">AI Skills</h3>
            <?php if ($skills->num_rows == 0) { echo '<p class="muted">No skills added yet.</p>'; } ?>
            <?php while ($s = $skills->fetch_assoc()) { ?>
                <span class="tag"><?php echo esc($s['skill_name']); ?> <span class="skill-level">(<?php echo $s['skill_level']; ?>)</span></span>
            <?php } ?>
        </div>

        <!-- Section 4: Services -->
        <div class="card">
            <h3>Services</h3>
            <?php if ($services->num_rows == 0) { echo '<p class="muted">No services listed yet.</p>'; } ?>
            <table class="table">
                <?php while ($sv = $services->fetch_assoc()) { ?>
                    <tr>
                        <td><strong><?php echo esc($sv['service_name']); ?></strong><br><span class="muted"><?php echo esc($sv['description']); ?></span></td>
                        <td class="rate" style="white-space:nowrap;"><?php echo money($sv['price']); ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </div>

    <!-- Section 5: Reviews -->
    <div class="card">
        <h3>Reviews (<?php echo $reviews->num_rows; ?>)</h3>
        <?php if ($reviews->num_rows == 0) { echo '<p class="muted">No reviews yet.</p>'; } ?>
        <div class="grid-3">
            <?php while ($r = $reviews->fetch_assoc()) { ?>
                <div class="review-card">
                    <div class="top">
                        <span class="stars"><?php echo str_repeat("&#9733;", $r['rating']) . str_repeat("&#9734;", 5 - $r['rating']); ?></span>
                        <span class="score"><?php echo $r['rating']; ?> / 5</span>
                    </div>
                    <blockquote>"<?php echo esc($r['comment']); ?>"</blockquote>
                    <strong><?php echo esc($r['reviewer']); ?></strong><br>
                    <span class="muted"><?php echo esc($r['title']); ?> &middot; <?php echo date("M Y", strtotime($r['review_date'])); ?></span>
                </div>
            <?php } ?>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
