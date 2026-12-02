<?php
// ---------------------------------------------------------------
// Client - Find Freelancers
// Search freelancers by skill using the sp_find_freelancers_by_skill procedure.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Find Freelancers";
$root = "../";

$skill_id = (int)($_GET['skill_id'] ?? 0);
$results = [];
// Only search when a skill is chosen
if ($skill_id > 0) {
    $results = call_procedure($conn, "CALL sp_find_freelancers_by_skill(?)", "i", [$skill_id]);
}

$skills = $conn->query("SELECT s.skill_id, s.skill_name, c.category_name
                        FROM skills s JOIN ai_categories c ON s.category_id = c.category_id
                        ORDER BY c.category_name, s.skill_name");

// Services a freelancer offers, shown on their card
function freelancer_services($conn, $freelancer_id)
{
    $stmt = $conn->prepare("SELECT s.service_name, fs.price FROM freelancer_services fs
                            JOIN services s ON fs.service_id = s.service_id
                            WHERE fs.freelancer_id = ?");
    $stmt->bind_param("i", $freelancer_id);
    $stmt->execute();
    return $stmt->get_result();
}

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Find Freelancers</h1>
        <p>Choose a skill to see freelancers who have it, best rated first</p>
    </div>
</div>

<!-- Section 2: Skill Search -->
<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Skill</label>
        <select name="skill_id">
            <option value="0">-- choose a skill --</option>
            <?php
            $lastCategory = "";
            while ($s = $skills->fetch_assoc()) {
                if ($s['category_name'] != $lastCategory) {
                    if ($lastCategory != "") { echo "</optgroup>"; }
                    echo '<optgroup label="' . esc($s['category_name']) . '">';
                    $lastCategory = $s['category_name'];
                }
                $selected = ($skill_id == $s['skill_id']) ? "selected" : "";
                echo '<option value="' . $s['skill_id'] . '" ' . $selected . '>' . esc($s['skill_name']) . '</option>';
            }
            echo "</optgroup>";
            ?>
        </select>
    </div>
    <button class="btn">Search</button>
</form>

<?php if ($skill_id > 0 && count($results) == 0) { ?>
    <div class="alert alert-info">No freelancers found with this skill.</div>
<?php } ?>

<!-- Section 3: Freelancer Results -->
<?php foreach ($results as $f) { ?>
    <div class="project-card">
        <div class="top">
            <div>
                <h3><?php echo esc($f['full_name']); ?></h3>
                <span class="muted"><?php echo esc($f['title']); ?> &middot; <?php echo $f['experience_years']; ?> years experience &middot; <?php echo esc($f['skill_level']); ?></span>
            </div>
            <div class="budget"><?php echo money($f['hourly_rate']); ?>/hr</div>
        </div>
        <p><?php echo stars($f['rating']); ?>
           &nbsp; <a href="../freelancer_profile.php?id=<?php echo $f['freelancer_id']; ?>" class="btn btn-small btn-outline">View Profile</a></p>
        <p>
            <?php $services = freelancer_services($conn, $f['freelancer_id']);
            while ($sv = $services->fetch_assoc()) {
                echo '<span class="tag">' . esc($sv['service_name']) . ' - ' . money($sv['price']) . '</span>';
            } ?>
        </p>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
