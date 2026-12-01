<?php
// ---------------------------------------------------------------
// Admin - AI Skills Management
// Add or delete AI categories, skills and services.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "AI Skills Management";
$root = "../";

// One of the add or delete forms was submitted
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action = $_POST['action'];

    try {
        // Add a new AI category
        if ($action == "add_category") {
            $name = trim($_POST['category_name']);
            $desc = trim($_POST['description']);
            if ($name == "") {
                throw new Exception("Category name is required.");
            }
            $stmt = $conn->prepare("INSERT INTO ai_categories (category_name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $desc);
            $stmt->execute();
            set_message("Category added.");
        }

        // Add a skill under a category
        if ($action == "add_skill") {
            $name = trim($_POST['skill_name']);
            $cat  = (int)$_POST['category_id'];
            if ($name == "") {
                throw new Exception("Skill name is required.");
            }
            $stmt = $conn->prepare("INSERT INTO skills (skill_name, category_id) VALUES (?, ?)");
            $stmt->bind_param("si", $name, $cat);
            $stmt->execute();
            set_message("Skill added.");
        }

        // Add a service under a category
        if ($action == "add_service") {
            $name = trim($_POST['service_name']);
            $cat  = (int)$_POST['category_id'];
            $desc = trim($_POST['description']);
            if ($name == "") {
                throw new Exception("Service name is required.");
            }
            $stmt = $conn->prepare("INSERT INTO services (service_name, category_id, description) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $name, $cat, $desc);
            $stmt->execute();
            set_message("Service added.");
        }

        // Delete: ON DELETE RESTRICT stops deleting anything that is still in use
        if ($action == "delete_category" || $action == "delete_skill" || $action == "delete_service") {
            $id = (int)$_POST['id'];
            if ($action == "delete_category") {
                $stmt = $conn->prepare("DELETE FROM ai_categories WHERE category_id = ?");
            } elseif ($action == "delete_skill") {
                $stmt = $conn->prepare("DELETE FROM skills WHERE skill_id = ?");
            } else {
                $stmt = $conn->prepare("DELETE FROM services WHERE service_id = ?");
            }
            $stmt->bind_param("i", $id);
            $stmt->execute();
            set_message("Deleted successfully.");
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            set_message("That name already exists.", "error");
        } elseif ($e->getCode() == 1451) {
            set_message("Cannot delete - it is being used by projects, freelancers or skills.", "error");
        } else {
            set_message("Database error. Please try again.", "error");
        }
    } catch (Exception $e) {
        set_message($e->getMessage(), "error");
    }

    header("Location: categories.php");
    exit();
}

// Lists for the three tables
$categories = $conn->query("SELECT c.category_id, c.category_name, c.description,
                                   (SELECT COUNT(*) FROM skills s WHERE s.category_id = c.category_id) AS skill_count,
                                   (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.category_id) AS project_count
                            FROM ai_categories c ORDER BY c.category_name")->fetch_all(MYSQLI_ASSOC);

$skills = $conn->query("SELECT s.skill_id, s.skill_name, c.category_name,
                               (SELECT COUNT(*) FROM freelancer_skills fs WHERE fs.skill_id = s.skill_id) AS freelancer_count
                        FROM skills s JOIN ai_categories c ON s.category_id = c.category_id
                        ORDER BY c.category_name, s.skill_name");

$services = $conn->query("SELECT s.service_id, s.service_name, s.description, c.category_name,
                                 (SELECT COUNT(*) FROM freelancer_services fs WHERE fs.service_id = s.service_id) AS freelancer_count
                          FROM services s JOIN ai_categories c ON s.category_id = c.category_id
                          ORDER BY c.category_name, s.service_name");

include "../includes/header.php";

// Builds the <option> list for the category drop-downs
function category_options($categories)
{
    foreach ($categories as $c) {
        echo '<option value="' . $c['category_id'] . '">' . esc($c['category_name']) . '</option>';
    }
}
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>AI Skills Management</h1>
        <p>Items that are in use cannot be deleted</p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: AI Categories -->
<div class="card">
    <h3>AI Categories</h3>
    <form method="POST" class="filter-bar">
        <input type="hidden" name="action" value="add_category">
        <div class="form-group"><input type="text" name="category_name" placeholder="New category name" required></div>
        <div class="form-group"><input type="text" name="description" placeholder="Short description"></div>
        <button class="btn">Add Category</button>
    </form>
    <table class="table">
        <tr><th>Category</th><th>Description</th><th>Skills</th><th>Projects</th><th></th></tr>
        <?php foreach ($categories as $c) { ?>
            <tr>
                <td><strong><?php echo esc($c['category_name']); ?></strong></td>
                <td><?php echo esc($c['description']); ?></td>
                <td><?php echo $c['skill_count']; ?></td>
                <td><?php echo $c['project_count']; ?></td>
                <td class="actions">
                    <form method="POST" class="inline-form" onsubmit="return confirm('Delete this category?');">
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?php echo $c['category_id']; ?>">
                        <button class="btn btn-small btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<div class="two-col">

    <!-- Section 3: AI Skills -->
    <div class="card">
        <h3>AI Skills</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_skill">
            <div class="form-row">
                <div class="form-group"><input type="text" name="skill_name" placeholder="New skill" required></div>
                <div class="form-group"><select name="category_id"><?php category_options($categories); ?></select></div>
            </div>
            <button class="btn btn-small">Add Skill</button>
        </form>
        <table class="table" style="margin-top:14px;">
            <tr><th>Skill</th><th>Category</th><th>Freelancers</th><th></th></tr>
            <?php while ($s = $skills->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($s['skill_name']); ?></td>
                    <td class="muted"><?php echo esc($s['category_name']); ?></td>
                    <td><?php echo $s['freelancer_count']; ?></td>
                    <td>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Delete this skill?');">
                            <input type="hidden" name="action" value="delete_skill">
                            <input type="hidden" name="id" value="<?php echo $s['skill_id']; ?>">
                            <button class="btn btn-small btn-danger">X</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <!-- Section 4: AI Services -->
    <div class="card">
        <h3>AI Services</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_service">
            <div class="form-row">
                <div class="form-group"><input type="text" name="service_name" placeholder="New service" required></div>
                <div class="form-group"><select name="category_id"><?php category_options($categories); ?></select></div>
            </div>
            <div class="form-group"><input type="text" name="description" placeholder="Description"></div>
            <button class="btn btn-small">Add Service</button>
        </form>
        <table class="table" style="margin-top:14px;">
            <tr><th>Service</th><th>Category</th><th>Freelancers</th><th></th></tr>
            <?php while ($s = $services->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($s['service_name']); ?></td>
                    <td class="muted"><?php echo esc($s['category_name']); ?></td>
                    <td><?php echo $s['freelancer_count']; ?></td>
                    <td>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Delete this service?');">
                            <input type="hidden" name="action" value="delete_service">
                            <input type="hidden" name="id" value="<?php echo $s['service_id']; ?>">
                            <button class="btn btn-small btn-danger">X</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
