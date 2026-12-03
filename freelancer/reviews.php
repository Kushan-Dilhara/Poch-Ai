<?php
// ---------------------------------------------------------------
// Freelancer - Reviews
// Rate clients after a completed project, and see reviews given and received.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "Reviews";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];
$user_id = $_SESSION['user_id'];

// Save a review (only for my completed projects, once each)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $assignment_id = (int)$_POST['assignment_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    $stmt = $conn->prepare("SELECT cl.user_id FROM assignments a
                            JOIN projects p ON a.project_id = p.project_id
                            JOIN clients cl ON p.client_id = cl.client_id
                            WHERE a.assignment_id = ? AND a.freelancer_id = ? AND a.status = 'Completed'");
    $stmt->bind_param("ii", $assignment_id, $freelancer_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        set_message("You can only review completed projects.", "error");
    } elseif ($rating < 1 || $rating > 5) {
        set_message("Rating must be between 1 and 5.", "error");
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO reviews (assignment_id, reviewer_id, reviewee_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiis", $assignment_id, $user_id, $row['user_id'], $rating, $comment);
            $stmt->execute();
            set_message("Thank you! Your review has been saved.");
        } catch (mysqli_sql_exception $e) {
            set_message("You have already reviewed this client for this project.", "error");
        }
    }
    header("Location: reviews.php");
    exit();
}

// Completed projects where I have not reviewed the client yet
$stmt = $conn->prepare("SELECT a.assignment_id, p.title, IFNULL(cl.company_name, u.full_name) AS client_name, a.end_date
                        FROM assignments a
                        JOIN projects p ON a.project_id = p.project_id
                        JOIN clients cl ON p.client_id = cl.client_id
                        JOIN users u ON cl.user_id = u.user_id
                        WHERE a.freelancer_id = ? AND a.status = 'Completed'
                          AND a.assignment_id NOT IN (SELECT assignment_id FROM reviews WHERE reviewer_id = ?)");
$stmt->bind_param("ii", $freelancer_id, $user_id);
$stmt->execute();
$toReview = $stmt->get_result();

// Reviews I received and reviews I gave
$stmt = $conn->prepare("SELECT r.*, u.full_name, p.title FROM reviews r
                        JOIN users u ON r.reviewer_id = u.user_id
                        JOIN assignments a ON r.assignment_id = a.assignment_id
                        JOIN projects p ON a.project_id = p.project_id
                        WHERE r.reviewee_id = ? ORDER BY r.review_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$received = $stmt->get_result();

$stmt = $conn->prepare("SELECT r.*, u.full_name, p.title FROM reviews r
                        JOIN users u ON r.reviewee_id = u.user_id
                        JOIN assignments a ON r.assignment_id = a.assignment_id
                        JOIN projects p ON a.project_id = p.project_id
                        WHERE r.reviewer_id = ? ORDER BY r.review_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$written = $stmt->get_result();

$stmt = $conn->prepare("SELECT fn_user_rating(?) AS r");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$myRating = $stmt->get_result()->fetch_assoc()['r'];

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Reviews</h1>
        <p>My rating from clients: <?php echo stars($myRating); ?></p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Review Your Clients -->
<div class="card">
    <h3>Review Your Clients</h3>
    <?php if ($toReview->num_rows == 0) { echo '<p class="muted">No completed projects to review.</p>'; } ?>
    <?php while ($t = $toReview->fetch_assoc()) { ?>
        <form method="POST" class="project-card" style="background:#f9fafb;">
            <input type="hidden" name="assignment_id" value="<?php echo $t['assignment_id']; ?>">
            <h3><?php echo esc($t['title']); ?></h3>
            <p class="muted">Client: <?php echo esc($t['client_name']); ?> &middot; finished <?php echo $t['end_date']; ?></p>
            <div class="filter-bar" style="margin:10px 0 0;">
                <select name="rating" style="min-width:140px;">
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Average</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Very poor</option>
                </select>
                <input type="text" name="comment" placeholder="Write a short comment" maxlength="500" style="flex:1;">
                <button class="btn btn-small">Submit Review</button>
            </div>
        </form>
    <?php } ?>
</div>

<div class="two-col">
    <!-- Section 3: Reviews I Received -->
    <div class="card">
        <h3>Reviews I Received</h3>
        <?php if ($received->num_rows == 0) { echo '<p class="muted">None yet.</p>'; } ?>
        <?php while ($r = $received->fetch_assoc()) { ?>
            <p><strong><?php echo esc($r['full_name']); ?></strong> &middot; <?php echo stars($r['rating']); ?><br>
               <span class="muted"><?php echo esc($r['title']); ?></span><br><?php echo esc($r['comment']); ?></p><hr style="border:none;border-top:1px solid #eee;margin:10px 0;">
        <?php } ?>
    </div>
    <!-- Section 4: Reviews I Gave -->
    <div class="card">
        <h3>Reviews I Gave</h3>
        <?php if ($written->num_rows == 0) { echo '<p class="muted">None yet.</p>'; } ?>
        <?php while ($r = $written->fetch_assoc()) { ?>
            <p><strong><?php echo esc($r['full_name']); ?></strong> &middot; <?php echo stars($r['rating']); ?><br>
               <span class="muted"><?php echo esc($r['title']); ?></span><br><?php echo esc($r['comment']); ?></p><hr style="border:none;border-top:1px solid #eee;margin:10px 0;">
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
