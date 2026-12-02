<?php
// ---------------------------------------------------------------
// Client - My Profile
// The client can update their name, phone and company details.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "My Profile";
$root = "../";
$user_id = $_SESSION['user_id'];
$errors = [];

// Check and save the profile
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name    = trim($_POST['full_name']);
    $phone        = trim($_POST['phone']);
    $client_type  = $_POST['client_type'] == "Organization" ? "Organization" : "Individual";
    $company_name = trim($_POST['company_name']);
    $industry     = trim($_POST['industry']);
    $country      = trim($_POST['country']);

    if ($full_name == "") {
        $errors[] = "Full name is required.";
    }
    if ($phone != "" && !preg_match("/^0[0-9]{9}$/", $phone)) {
        $errors[] = "Please enter a Sri Lankan phone number with 10 digits, e.g. 0771234567.";
    }
    if ($client_type == "Organization" && $company_name == "") {
        $errors[] = "Company name is required for organizations.";
    }

    if (count($errors) == 0) {
        if ($client_type == "Individual") {
            $company_name = null;
        }
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $full_name, $phone, $user_id);
        $stmt->execute();
        $stmt = $conn->prepare("UPDATE clients SET client_type = ?, company_name = ?, industry = ?, country = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $client_type, $company_name, $industry, $country, $user_id);
        $stmt->execute();
        $conn->commit();

        $_SESSION['full_name'] = $full_name;
        set_message("Profile updated.");
        header("Location: profile.php");
        exit();
    }
}

// Load the current details
$stmt = $conn->prepare("SELECT u.full_name, u.email, u.phone, u.created_at, c.*
                        FROM users u JOIN clients c ON u.user_id = c.user_id WHERE u.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();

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
<?php if (count($errors) > 0) { ?>
    <div class="alert alert-error"><ul class="error-list"><?php foreach ($errors as $e) { echo "<li>" . esc($e) . "</li>"; } ?></ul></div>
<?php } ?>

<!-- Section 2: Profile Form -->
<form method="POST" class="card" style="max-width:700px;">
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
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo esc($me['phone']); ?>">
        </div>
        <div class="form-group">
            <label>Client Type</label>
            <select name="client_type">
                <option <?php if ($me['client_type'] == "Individual") echo "selected"; ?>>Individual</option>
                <option <?php if ($me['client_type'] == "Organization") echo "selected"; ?>>Organization</option>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Company Name</label>
            <input type="text" name="company_name" value="<?php echo esc($me['company_name']); ?>">
        </div>
        <div class="form-group">
            <label>Industry</label>
            <input type="text" name="industry" value="<?php echo esc($me['industry']); ?>">
        </div>
    </div>
    <div class="form-group">
        <label>Country</label>
        <input type="text" name="country" value="<?php echo esc($me['country']); ?>">
    </div>
    <button class="btn">Save Changes</button>
</form>

<?php include "../includes/footer.php"; ?>
