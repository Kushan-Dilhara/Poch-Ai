<?php
// ---------------------------------------------------------------
// Client - Reviews
// Rate freelancers after a completed project, and see reviews given and received.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Reviews";
$root = "../";
$client_id = $_SESSION['client_id'];
$user_id = $_SESSION['user_id'];

// Save a review (only for my completed projects, once each)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $assignment_id = (int)$_POST['assignment_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    $stmt = $conn->prepare("SELECT f.user_id FROM assignments a
                            JOIN projects p ON a.project_id = p.project_id
                            JOIN freelancers f ON a.freelancer_id = f.freelancer_id
                            WHERE a.assignment_id = ? AND p.client_id = ? AND a.status = 'Completed'");
    $stmt->bind_param("ii", $assignment_id, $client_id);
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
            set_message("You have already reviewed this project.", "error");
        }
    }
    header("Location: reviews.php");
    exit();
}

// Completed projects I have not reviewed yet
$stmt = $conn->prepare("SELECT a.assignment_id, p.title, u.full_name AS freelancer_name, a.end_date
                        FROM assignments a
                        JOIN projects p ON a.project_id = p.project_id
                        JOIN freelancers f ON a.freelancer_id = f.freelancer_id
                        JOIN users u ON f.user_id = u.user_id
                        WHERE p.client_id = ? AND a.status = 'Completed'
                          AND a.assignment_id NOT IN (SELECT assignment_id FROM reviews WHERE reviewer_id = ?)");
$stmt->bind_param("ii", $client_id, $user_id);
$stmt->execute();
$toReview = $stmt->get_result();

// Reviews I gave and reviews I received
$stmt = $conn->prepare("SELECT r.*, u.full_name, p.title FROM reviews r
                        JOIN users u ON r.reviewee_id = u.user_id
                        JOIN assignments a ON r.assignment_id = a.assignment_id
                        JOIN projects p ON a.project_id = p.project_id
                        WHERE r.reviewer_id = ? ORDER BY r.review_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$written = $stmt->get_result();

$stmt = $conn->prepare("SELECT r.*, u.full_name, p.title FROM reviews r
                        JOIN users u ON r.reviewer_id = u.user_id
                        JOIN assignments a ON r.assignment_id = a.assignment_id
                        JOIN projects p ON a.project_id = p.project_id
                        WHERE r.reviewee_id = ? ORDER BY r.review_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$received = $stmt->get_result();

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
        <p>My rating from freelancers: <?php echo stars($myRating); ?></p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Waiting For Review -->
<div class="card">
    <h3>Waiting for Your Review</h3>
    <?php if ($toReview->num_rows == 0) { echo '<p class="muted">No completed projects to review.</p>'; } ?>
    <?php while ($t = $toReview->fetch_assoc()) { ?>
        <form method="POST" class="project-card" style="background:#f9fafb;">
            <input type="hidden" name="assignment_id" value="<?php echo $t['assignment_id']; ?>">
            <h3><?php echo esc($t['title']); ?></h3>
            <p class="muted">Freelancer: <?php echo esc($t['freelancer_name']); ?> &middot; finished <?php echo $t['end_date']; ?></p>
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
    <!-- Section 3: Reviews I Gave -->
    <div class="card">
        <h3>Reviews I Gave</h3>
        <?php if ($written->num_rows == 0) { echo '<p class="muted">None yet.</p>'; } ?>
        <?php while ($r = $written->fetch_assoc()) { ?>
            <p><strong><?php echo esc($r['full_name']); ?></strong> &middot; <?php echo stars($r['rating']); ?><br>
               <span class="muted"><?php echo esc($r['title']); ?></span><br><?php echo esc($r['comment']); ?></p><hr style="border:none;border-top:1px solid #eee;margin:10px 0;">
        <?php } ?>
    </div>
    <!-- Section 4: Reviews I Received -->
    <div class="card">
        <h3>Reviews I Received</h3>
        <?php if ($received->num_rows == 0) { echo '<p class="muted">None yet.</p>'; } ?>
        <?php while ($r = $received->fetch_assoc()) { ?>
            <p><strong><?php echo esc($r['full_name']); ?></strong> &middot; <?php echo stars($r['rating']); ?><br>
               <span class="muted"><?php echo esc($r['title']); ?></span><br><?php echo esc($r['comment']); ?></p><hr style="border:none;border-top:1px solid #eee;margin:10px 0;">
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
