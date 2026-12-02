<?php
// ---------------------------------------------------------------
// Client - Post Project
// Posts a new AI project using the sp_create_project stored procedure,
// then saves the required skills and requirements.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Post a Project";
$root = "../";
$client_id = $_SESSION['client_id'];

$errors = [];

$title = "";
$description = "";
$budget = "";
$deadline = "";
$category_id = 0;
$chosenSkills = [];
$reqTexts = ["", "", ""];
$reqPriorities = ["High", "Medium", "Low"];

// Check the form
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $title         = trim($_POST['title']);
    $description   = trim($_POST['description']);
    $budget        = $_POST['budget'];
    $deadline      = $_POST['deadline'];
    $category_id   = (int)$_POST['category_id'];
    $chosenSkills  = $_POST['skills'] ?? [];
    $reqTexts      = $_POST['req_text'];
    $reqPriorities = $_POST['req_priority'];

    if ($title == "" || $description == "") {
        $errors[] = "Title and description are required.";
    }
    if (!is_numeric($budget) || $budget <= 0) {
        $errors[] = "Budget must be a number greater than 0.";
    }
    if ($deadline == "") {
        $errors[] = "Please choose a deadline.";
    }
    if (count($chosenSkills) == 0) {
        $errors[] = "Choose at least one required skill.";
    }

    if (count($errors) == 0) {
        $conn->begin_transaction();
        try {
            // sp_create_project checks the budget and deadline again inside the database
            $result = call_procedure($conn, "CALL sp_create_project(?, ?, ?, ?, ?, ?)", "iissds",
                                     [$client_id, $category_id, $title, $description, $budget, $deadline]);
            $newProjectId = $result[0]['new_project_id'];

            $stmt = $conn->prepare("INSERT INTO project_skills (project_id, skill_id) VALUES (?, ?)");
            foreach ($chosenSkills as $skill_id) {
                $skill_id = (int)$skill_id;
                $stmt->bind_param("ii", $newProjectId, $skill_id);
                $stmt->execute();
            }

            $stmt = $conn->prepare("INSERT INTO project_requirements (project_id, requirement_text, priority) VALUES (?, ?, ?)");
            for ($i = 0; $i < count($reqTexts); $i++) {
                $text = trim($reqTexts[$i]);
                if ($text != "") {
                    $priority = in_array($reqPriorities[$i], ["High", "Medium", "Low"]) ? $reqPriorities[$i] : "Medium";
                    $stmt->bind_param("iss", $newProjectId, $text, $priority);
                    $stmt->execute();
                }
            }

            $conn->commit();
            set_message("Your project has been posted. Freelancers can now send proposals.");
            header("Location: my_projects.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();

            if ($e->getCode() == 1644) {
                $errors[] = $e->getMessage();
            } else {
                $errors[] = "Could not post the project. Please check the details.";
            }
        }
    }
}

// Lists for the drop-downs and skill boxes
$categories = $conn->query("SELECT category_id, category_name FROM ai_categories ORDER BY category_name");
$skills = $conn->query("SELECT s.skill_id, s.skill_name, c.category_name
                        FROM skills s JOIN ai_categories c ON s.category_id = c.category_id
                        ORDER BY s.skill_name");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Post a New Project</h1>
        <p>Describe your AI project so freelancers can send proposals</p>
    </div>
</div>

<?php if (count($errors) > 0) { ?>
    <div class="alert alert-error">
        <ul class="error-list"><?php foreach ($errors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul>
    </div>
<?php } ?>

<!-- Section 2: Project Form -->
<form method="POST" class="card">
    <div class="form-group">
        <label>Project Title *</label>
        <input type="text" name="title" value="<?php echo esc($title); ?>" maxlength="150" required>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>AI Category *</label>
            <select name="category_id">
                <?php while ($c = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo $c['category_id']; ?>" <?php if ($category_id == $c['category_id']) echo "selected"; ?>>
                        <?php echo esc($c['category_name']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Budget (USD) *</label>
                <input type="number" name="budget" min="1" step="0.01" value="<?php echo esc($budget); ?>" required>
            </div>
            <div class="form-group">
                <label>Deadline *</label>
                <input type="date" name="deadline" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo esc($deadline); ?>" required>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Description *</label>
        <textarea name="description" required><?php echo esc($description); ?></textarea>
    </div>

    <div class="form-group">
        <label>Required Skills * (choose at least one)</label>
        <div class="checkbox-list">
            <?php while ($s = $skills->fetch_assoc()) { ?>
                <label>
                    <input type="checkbox" name="skills[]" value="<?php echo $s['skill_id']; ?>"
                        <?php if (in_array($s['skill_id'], $chosenSkills)) echo "checked"; ?>>
                    <?php echo esc($s['skill_name']); ?>
                </label>
            <?php } ?>
        </div>
    </div>

    <div class="form-group">
        <label>Project Requirements (optional)</label>
        <?php for ($i = 0; $i < 3; $i++) { ?>
            <div class="filter-bar" style="margin-bottom:8px;">
                <input type="text" name="req_text[]" value="<?php echo esc($reqTexts[$i]); ?>" placeholder="Requirement <?php echo $i + 1; ?>" style="flex:1;">
                <select name="req_priority[]" style="min-width:120px;">
                    <?php foreach (["High", "Medium", "Low"] as $pr) { ?>
                        <option <?php if ($reqPriorities[$i] == $pr) echo "selected"; ?>><?php echo $pr; ?></option>
                    <?php } ?>
                </select>
            </div>
        <?php } ?>
    </div>

    <button type="submit" class="btn">Post Project</button>
</form>

<?php include "../includes/footer.php"; ?>
