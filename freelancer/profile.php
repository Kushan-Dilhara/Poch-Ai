<?php
// ---------------------------------------------------------------
// Freelancer - My Profile
// Update profile details, and add or remove AI skills and services.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "My Profile";
$root = "../";
$user_id = $_SESSION['user_id'];
$freelancer_id = $_SESSION['freelancer_id'];

// Which form was submitted is in $action
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action = $_POST['action'];

    try {
        // Save profile details
        if ($action == "profile") {
            $full_name = trim($_POST['full_name']);
            $phone     = trim($_POST['phone']);
            $title     = trim($_POST['title']);
            $bio       = trim($_POST['bio']);
            $rate      = (float)$_POST['hourly_rate'];
            $years     = (int)$_POST['experience_years'];
            $country   = trim($_POST['country']);

            if ($full_name == "") {
                throw new Exception("Full name is required.");
            }
            if ($phone != "" && !preg_match("/^0[0-9]{9}$/", $phone)) {
                throw new Exception("Please enter a Sri Lankan phone number with 10 digits, e.g. 0771234567.");
            }
            if ($rate < 0 || $years < 0) {
                throw new Exception("Hourly rate and experience cannot be negative.");
            }

            $conn->begin_transaction();
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $full_name, $phone, $user_id);
            $stmt->execute();
            $stmt = $conn->prepare("UPDATE freelancers SET title = ?, bio = ?, hourly_rate = ?, experience_years = ?, country = ? WHERE freelancer_id = ?");
            $stmt->bind_param("ssdisi", $title, $bio, $rate, $years, $country, $freelancer_id);
            $stmt->execute();
            $conn->commit();

            $_SESSION['full_name'] = $full_name;
            set_message("Profile updated.");
        }

        // Add a skill
        if ($action == "add_skill") {
            $skill_id = (int)$_POST['skill_id'];
            $level = $_POST['skill_level'];
            if (!in_array($level, ["Beginner", "Intermediate", "Expert"])) {
                $level = "Intermediate";
            }
            $stmt = $conn->prepare("INSERT INTO freelancer_skills (freelancer_id, skill_id, skill_level) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $freelancer_id, $skill_id, $level);
            $stmt->execute();
            set_message("Skill added.");
        }

        // Remove a skill
        if ($action == "remove_skill") {
            $skill_id = (int)$_POST['skill_id'];
            $stmt = $conn->prepare("DELETE FROM freelancer_skills WHERE freelancer_id = ? AND skill_id = ?");
            $stmt->bind_param("ii", $freelancer_id, $skill_id);
            $stmt->execute();
            set_message("Skill removed.");
        }

        // Add a service with my price
        if ($action == "add_service") {
            $service_id = (int)$_POST['service_id'];
            $price = (float)$_POST['price'];
            if ($price <= 0) {
                throw new Exception("Service price must be greater than 0.");
            }
            $stmt = $conn->prepare("INSERT INTO freelancer_services (freelancer_id, service_id, price) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $freelancer_id, $service_id, $price);
            $stmt->execute();
            set_message("Service added.");
        }

        // Remove a service
        if ($action == "remove_service") {
            $service_id = (int)$_POST['service_id'];
            $stmt = $conn->prepare("DELETE FROM freelancer_services WHERE freelancer_id = ? AND service_id = ?");
            $stmt->bind_param("ii", $freelancer_id, $service_id);
            $stmt->execute();
            set_message("Service removed.");
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            set_message("You already have that skill / service.", "error");
        } else {
            set_message("Database error. Please try again.", "error");
        }
    } catch (Exception $e) {
        set_message($e->getMessage(), "error");
    }

    header("Location: profile.php");
    exit();
}

// Load my details, skills and services
$stmt = $conn->prepare("SELECT u.full_name, u.email, u.phone, u.created_at, f.*
                        FROM users u JOIN freelancers f ON u.user_id = f.user_id WHERE u.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT s.skill_id, s.skill_name, fs.skill_level FROM freelancer_skills fs
                        JOIN skills s ON fs.skill_id = s.skill_id WHERE fs.freelancer_id = ? ORDER BY s.skill_name");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$mySkills = $stmt->get_result();

$stmt = $conn->prepare("SELECT s.service_id, s.service_name, fs.price FROM freelancer_services fs
                        JOIN services s ON fs.service_id = s.service_id WHERE fs.freelancer_id = ? ORDER BY s.service_name");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$myServices = $stmt->get_result();

// Skills and services I do not have yet (for the drop-downs)
$stmt = $conn->prepare("SELECT skill_id, skill_name FROM skills
                        WHERE skill_id NOT IN (SELECT skill_id FROM freelancer_skills WHERE freelancer_id = ?) ORDER BY skill_name");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$otherSkills = $stmt->get_result();

$stmt = $conn->prepare("SELECT service_id, service_name FROM services
                        WHERE service_id NOT IN (SELECT service_id FROM freelancer_services WHERE freelancer_id = ?) ORDER BY service_name");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$otherServices = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>My Profile</h1>
        <p>Member since <?php echo date("F Y", strtotime($me['created_at'])); ?></p>
    </div>
</div>

<?php show_message(); ?>

<form method="POST" class="card">
    <input type="hidden" name="action" value="profile">
    <!-- Section 2: Profile Details -->
    <h3>Profile Details</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" value="<?php echo esc($me['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Email (change it in <a href="../account.php">My Account</a>)</label>
            <input type="email" value="<?php echo esc($me['email']); ?>" disabled>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Professional Title</label>
            <input type="text" name="title" value="<?php echo esc($me['title']); ?>">
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo esc($me['phone']); ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-row">
            <div class="form-group">
                <label>Hourly Rate (USD)</label>
                <input type="number" name="hourly_rate" step="0.01" min="0" value="<?php echo esc($me['hourly_rate']); ?>">
            </div>
            <div class="form-group">
                <label>Experience (years)</label>
                <input type="number" name="experience_years" min="0" value="<?php echo esc($me['experience_years']); ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Country</label>
            <input type="text" name="country" value="<?php echo esc($me['country']); ?>">
        </div>
    </div>
    <div class="form-group">
        <label>About Me</label>
        <textarea name="bio"><?php echo esc($me['bio']); ?></textarea>
    </div>
    <button class="btn">Save Profile</button>
</form>

<div class="two-col">

    <!-- Section 3: My AI Skills -->
    <div class="card">
        <h3>My AI Skills</h3>
        <table class="table">
            <?php if ($mySkills->num_rows == 0) { echo '<tr><td class="muted">No skills added yet.</td></tr>'; } ?>
            <?php while ($s = $mySkills->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($s['skill_name']); ?></td>
                    <td><span class="tag"><?php echo $s['skill_level']; ?></span></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="action" value="remove_skill">
                            <input type="hidden" name="skill_id" value="<?php echo $s['skill_id']; ?>">
                            <button class="btn btn-small btn-danger">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <?php if ($otherSkills->num_rows > 0) { ?>
            <form method="POST" class="filter-bar" style="margin-top:14px;">
                <input type="hidden" name="action" value="add_skill">
                <select name="skill_id">
                    <?php while ($s = $otherSkills->fetch_assoc()) { echo '<option value="' . $s['skill_id'] . '">' . esc($s['skill_name']) . '</option>'; } ?>
                </select>
                <select name="skill_level" style="min-width:auto;">
                    <option>Beginner</option><option selected>Intermediate</option><option>Expert</option>
                </select>
                <button class="btn btn-small">Add</button>
            </form>
        <?php } ?>
    </div>

    <!-- Section 4: My AI Services -->
    <div class="card">
        <h3>My AI Services</h3>
        <table class="table">
            <?php if ($myServices->num_rows == 0) { echo '<tr><td class="muted">No services added yet.</td></tr>'; } ?>
            <?php while ($s = $myServices->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($s['service_name']); ?></td>
                    <td><?php echo money($s['price']); ?></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="action" value="remove_service">
                            <input type="hidden" name="service_id" value="<?php echo $s['service_id']; ?>">
                            <button class="btn btn-small btn-danger">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <?php if ($otherServices->num_rows > 0) { ?>
            <form method="POST" class="filter-bar" style="margin-top:14px;">
                <input type="hidden" name="action" value="add_service">
                <select name="service_id">
                    <?php while ($s = $otherServices->fetch_assoc()) { echo '<option value="' . $s['service_id'] . '">' . esc($s['service_name']) . '</option>'; } ?>
                </select>
                <input type="number" name="price" class="small-input" min="1" step="0.01" placeholder="Price" required>
                <button class="btn btn-small">Add</button>
            </form>
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
