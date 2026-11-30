<?php
// ---------------------------------------------------------------
// Register page
// New clients and freelancers create an account here.
// Staff accounts (admin and managers) are not created here, the admin adds managers.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Register";
$root = "";

$errors = [];

$full_name    = "";
$email        = "";
$phone        = "";
$role         = isset($_GET['role']) ? $_GET['role'] : "client";
$client_type  = "Individual";
$company_name = "";
$title        = "";
$country      = "Sri Lanka";

// Read the form and check every field
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name    = trim($_POST['full_name']);
    $email        = trim($_POST['email']);
    $phone        = trim($_POST['phone']);
    $password     = $_POST['password'];
    $confirm      = $_POST['confirm_password'];
    $role         = $_POST['role'];
    $client_type  = $_POST['client_type'] ?? "Individual";
    $company_name = trim($_POST['company_name'] ?? "");
    $title        = trim($_POST['title'] ?? "");
    $country      = trim($_POST['country']);

    if ($full_name == "") {
        $errors[] = "Full name is required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (substr(strtolower($email), -8) == "@poch.lk") {
        // @poch.lk emails are only for Poch AI staff (admin and managers)
        $errors[] = "@poch.lk emails are only for Poch AI staff. Please use your own email.";
    }
    if ($phone != "" && !preg_match("/^0[0-9]{9}$/", $phone)) {
        $errors[] = "Please enter a Sri Lankan phone number with 10 digits, e.g. 0771234567.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($password != $confirm) {
        $errors[] = "Passwords do not match.";
    }
    if ($role != "client" && $role != "freelancer") {
        $errors[] = "Please choose client or freelancer.";
    }
    if ($role == "client" && $client_type == "Organization" && $company_name == "") {
        $errors[] = "Company name is required for organizations.";
    }

    // Check the email is not already used
    if (count($errors) == 0) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "This email is already registered. Please log in.";
        }
        $stmt->close();
    }

    if (count($errors) == 0) {
        // Never store the real password, only its hash
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Transaction: the users row and the clients/freelancers row are saved together, or not at all
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $full_name, $email, $hashed, $phone, $role);
            $stmt->execute();
            $new_user_id = $conn->insert_id;

            if ($role == "client") {
                if ($client_type == "Individual") {
                    $company_name = null;
                }
                $stmt = $conn->prepare("INSERT INTO clients (user_id, client_type, company_name, country) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $new_user_id, $client_type, $company_name, $country);
            } else {
                $stmt = $conn->prepare("INSERT INTO freelancers (user_id, title, country) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $new_user_id, $title, $country);
            }
            $stmt->execute();

            $conn->commit();
            set_message("Account created successfully. You can now log in.");
            header("Location: login.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $errors[] = "Something went wrong while creating your account. Please try again.";
        }
    }
}

include "includes/header.php";
?>

<div class="auth-page">
    <!-- Section 1: Welcome Panel -->
    <div class="auth-side">
        <div>
            <span class="eyebrow">Join Poch AI</span>
            <h2>Create Your Free Account In One Minute</h2>
            <p>Choose Client if you want to hire AI talent, or Freelancer if you want to work on AI projects.</p>
        </div>
        <ul>
            <li>Free to join for clients and freelancers</li>
            <li>Passwords are stored securely as hashes</li>
            <li>Only a 10% fee when a payment is made</li>
        </ul>
    </div>
    <!-- Section 2: Registration Form -->
    <div class="auth-box">
        <h1>Create an account</h1>
        <p class="muted" style="margin-bottom: 20px;">Join Poch AI as a client or a freelancer</p>

        <?php if (count($errors) > 0) { ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error) { echo "<li>" . esc($error) . "</li>"; } ?>
                </ul>
            </div>
        <?php } ?>

        <form method="POST" action="register.php">
            <div class="form-group radio-group">
                <label style="display:block;">I want to join as</label>
                <label><input type="radio" name="role" value="client" <?php if ($role == "client") echo "checked"; ?> onclick="showRoleFields()"> Client (hire)</label>
                <label><input type="radio" name="role" value="freelancer" <?php if ($role == "freelancer") echo "checked"; ?> onclick="showRoleFields()"> Freelancer (work)</label>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo esc($full_name); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?php echo esc($phone); ?>" placeholder="0771234567">
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password * (min 6 characters)</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
            </div>

            <!-- Section 3: Client Only Fields -->
            <div id="client-fields">
                <div class="form-row">
                    <div class="form-group">
                        <label for="client_type">Client Type</label>
                        <select id="client_type" name="client_type">
                            <option value="Individual" <?php if ($client_type == "Individual") echo "selected"; ?>>Individual</option>
                            <option value="Organization" <?php if ($client_type == "Organization") echo "selected"; ?>>Organization</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="company_name">Company Name</label>
                        <input type="text" id="company_name" name="company_name" value="<?php echo esc($company_name); ?>">
                    </div>
                </div>
            </div>

            <!-- Section 4: Freelancer Only Fields -->
            <div id="freelancer-fields">
                <div class="form-group">
                    <label for="title">Professional Title</label>
                    <input type="text" id="title" name="title" value="<?php echo esc($title); ?>" placeholder="e.g. Machine Learning Engineer">
                </div>
            </div>

            <div class="form-group">
                <label for="country">Country</label>
                <input type="text" id="country" name="country" value="<?php echo esc($country); ?>">
            </div>

            <button type="submit" class="btn">Create Account</button>
        </form>

        <p class="bottom-text">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</div>

<!-- Section 5: Show Client Or Freelancer Fields -->
<script>

function showRoleFields() {
    var role = document.querySelector('input[name="role"]:checked').value;
    document.getElementById("client-fields").style.display = (role == "client") ? "block" : "none";
    document.getElementById("freelancer-fields").style.display = (role == "freelancer") ? "block" : "none";
}
showRoleFields();
</script>

<?php include "includes/footer.php"; ?>
