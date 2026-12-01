<?php
// ---------------------------------------------------------------
// My Account
// Every logged in user (admin, manager, client, freelancer) can
// change their name, email and password here.
// The current password is needed before anything is changed.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

// Only logged in users can open this page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$pageTitle = "My Account";
$root = "";
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$isStaff = ($role == "admin" || $role == "manager");

$detailErrors = [];
$passwordErrors = [];

// Load the user's current details
function load_user($conn, $user_id)
{
    $stmt = $conn->prepare("SELECT full_name, email, phone, role, created_at, password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

$me = load_user($conn, $user_id);
$full_name = $me['full_name'];
$email = $me['email'];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action = $_POST['action'];
    $current = $_POST['current_password'];

    // Form 1: change name and email
    if ($action == "details") {
        $full_name = trim($_POST['full_name']);
        $email     = trim($_POST['email']);

        if (!password_verify($current, $me['password'])) {
            $detailErrors[] = "Your current password is not correct.";
        }
        if ($full_name == "") {
            $detailErrors[] = "Name is required.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $detailErrors[] = "Please enter a valid email.";
        } elseif ($isStaff && substr(strtolower($email), -8) != "@poch.lk") {
            // Staff must keep a company email (the database checks this too)
            $detailErrors[] = "Admin and manager emails must end with @poch.lk.";
        } elseif (!$isStaff && substr(strtolower($email), -8) == "@poch.lk") {
            $detailErrors[] = "@poch.lk emails are only for Poch AI staff.";
        }

        // The new email must not belong to another account
        if (count($detailErrors) == 0) {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $detailErrors[] = "This email is already used by another account.";
            }
        }

        if (count($detailErrors) == 0) {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $full_name, $email, $user_id);
            $stmt->execute();

            // Update the name shown in the top bar
            $_SESSION['full_name'] = $full_name;
            set_message("Your details were updated. Use " . $email . " the next time you log in.");
            header("Location: account.php");
            exit();
        }
    }

    // Form 2: change password
    if ($action == "password") {
        $new     = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (!password_verify($current, $me['password'])) {
            $passwordErrors[] = "Your current password is not correct.";
        }
        if (strlen($new) < 6) {
            $passwordErrors[] = "The new password must be at least 6 characters.";
        }
        if ($new != $confirm) {
            $passwordErrors[] = "The new passwords do not match.";
        }
        if ($new == $current) {
            $passwordErrors[] = "The new password must be different from the old one.";
        }

        if (count($passwordErrors) == 0) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();

            set_message("Your password was changed.");
            header("Location: account.php");
            exit();
        }
    }
}

include "includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>My Account</h1>
        <p><?php echo ucfirst($me['role']); ?> account &middot; member since <?php echo date("d M Y", strtotime($me['created_at'])); ?></p>
    </div>
    <?php if ($role == "client" || $role == "freelancer") { ?>
        <a href="<?php echo $role; ?>/profile.php" class="btn btn-small">Edit <?php echo ucfirst($role); ?> Profile</a>
    <?php } ?>
</div>

<?php show_message(); ?>

<div class="two-col">
    <!-- Section 2: Change Name And Email -->
    <form method="POST" class="card">
        <h3>Name and Email</h3>
        <?php if (count($detailErrors) > 0) { ?>
            <div class="alert alert-error"><ul class="error-list"><?php foreach ($detailErrors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul></div>
        <?php } ?>
        <input type="hidden" name="action" value="details">
        <div class="form-group">
            <label>Name *</label>
            <input type="text" name="full_name" value="<?php echo esc($full_name); ?>" required>
        </div>
        <div class="form-group">
            <label>Email (used to log in) *</label>
            <input type="email" name="email" value="<?php echo esc($email); ?>" required>
            <?php if ($isStaff) { ?><small class="muted">Staff emails must end with @poch.lk</small><?php } ?>
        </div>
        <div class="form-group">
            <label>Current Password *</label>
            <input type="password" name="current_password" required>
        </div>
        <button type="submit" class="btn">Save Details</button>
    </form>

    <!-- Section 3: Change Password -->
    <form method="POST" class="card">
        <h3>Change Password</h3>
        <?php if (count($passwordErrors) > 0) { ?>
            <div class="alert alert-error"><ul class="error-list"><?php foreach ($passwordErrors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul></div>
        <?php } ?>
        <input type="hidden" name="action" value="password">
        <div class="form-group">
            <label>Current Password *</label>
            <input type="password" name="current_password" required>
        </div>
        <div class="form-group">
            <label>New Password * (min 6 characters)</label>
            <input type="password" name="new_password" required minlength="6">
        </div>
        <div class="form-group">
            <label>Confirm New Password *</label>
            <input type="password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn">Change Password</button>
    </form>
</div>

<?php include "includes/footer.php"; ?>
