<?php
// ---------------------------------------------------------------
// Admin - Managers
// Only the admin can add manager accounts.
// Manager emails must end with @poch.lk.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Managers";
$root = "../";

$errors = [];
$full_name = "";
$email = "";
$phone = "";

// Check the new manager's details
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $password  = $_POST['password'];

    if ($full_name == "") {
        $errors[] = "Full name is required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email.";
    } elseif (substr(strtolower($email), -8) != "@poch.lk") {
        // Staff accounts must use the company email (the database checks this too)
        $errors[] = "Manager emails must end with @poch.lk (e.g. kamal@poch.lk).";
    }
    if ($phone != "" && !preg_match("/^0[0-9]{9}$/", $phone)) {
        $errors[] = "Please enter a Sri Lankan phone number with 10 digits, e.g. 0771234567.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if (count($errors) == 0) {
        // Save the manager with a hashed password
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, 'manager')");
            $stmt->bind_param("ssss", $full_name, $email, $hashed, $phone);
            $stmt->execute();
            set_message("Manager " . $full_name . " added. They can now log in with " . $email . ".");
            header("Location: managers.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            // 1062 = duplicate entry, the email is already taken
            if ($e->getCode() == 1062) {
                $errors[] = "This email is already used by another account.";
            } else {
                $errors[] = "Could not add the manager. Please try again.";
            }
        }
    }
}

// List of current managers
$managers = $conn->query("SELECT full_name, email, phone, status, created_at FROM users WHERE role = 'manager' ORDER BY created_at DESC");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Managers</h1>
        <p>Managers can log in to see platform reports</p>
    </div>
</div>

<?php show_message(); ?>

<div class="two-col">
    <!-- Section 2: Add Manager Form -->
    <div class="card">
        <h3>Add a Manager</h3>

        <?php if (count($errors) > 0) { ?>
            <div class="alert alert-error">
                <ul class="error-list"><?php foreach ($errors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul>
            </div>
        <?php } ?>

        <form method="POST">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" value="<?php echo esc($full_name); ?>" required>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="<?php echo esc($email); ?>" placeholder="name@poch.lk" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo esc($phone); ?>">
            </div>
            <div class="form-group">
                <label>Temporary Password * (min 6 characters)</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <button type="submit" class="btn">Add Manager</button>
        </form>
    </div>

    <!-- Section 3: Current Managers -->
    <div class="card">
        <h3>Current Managers (<?php echo $managers->num_rows; ?>)</h3>
        <table class="table">
            <tr><th>Name</th><th>Phone</th><th>Status</th><th>Added</th></tr>
            <?php while ($m = $managers->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($m['full_name']); ?></strong><br><span class="muted"><?php echo esc($m['email']); ?></span></td>
                    <td><?php echo esc($m['phone']); ?></td>
                    <td><?php echo status_badge($m['status']); ?></td>
                    <td><?php echo date("d M Y", strtotime($m['created_at'])); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
