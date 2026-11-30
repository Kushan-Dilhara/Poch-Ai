<?php
// ---------------------------------------------------------------
// Login page
// Checks the email and password, saves the attempt in login_history,
// then sends the user to the dashboard for their role.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Login";
$root = "";

// Already logged in? Go straight to the dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: " . $_SESSION['role'] . "/dashboard.php");
    exit();
}

$error = "";
$email = "";

// Save every login attempt (success or failed) for the admin's Login History page
function save_login($conn, $user_id, $email, $status)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? "";
    $stmt = $conn->prepare("INSERT INTO login_history (user_id, email_entered, status, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $email, $status, $ip);
    $stmt->execute();
}

// The form was submitted
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($email == "" || $password == "") {
        $error = "Please enter your email and password.";
    } else {
        // Prepared statement, so the email cannot be used for SQL injection
        $stmt = $conn->prepare("SELECT user_id, full_name, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // password_verify() compares the typed password with the stored hash
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] == "Suspended") {
                save_login($conn, $user['user_id'], $email, "Failed");
                $error = "Your account has been suspended. Please contact the admin.";
            } else {
                save_login($conn, $user['user_id'], $email, "Success");
                // New session id after login (protects against session fixation)
                session_regenerate_id(true);

                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];

                // Remember the client_id or freelancer_id, the pages need it a lot
                if ($user['role'] == "client") {
                    $stmt = $conn->prepare("SELECT client_id FROM clients WHERE user_id = ?");
                    $stmt->bind_param("i", $user['user_id']);
                    $stmt->execute();
                    $_SESSION['client_id'] = $stmt->get_result()->fetch_assoc()['client_id'];
                } elseif ($user['role'] == "freelancer") {
                    $stmt = $conn->prepare("SELECT freelancer_id FROM freelancers WHERE user_id = ?");
                    $stmt->bind_param("i", $user['user_id']);
                    $stmt->execute();
                    $_SESSION['freelancer_id'] = $stmt->get_result()->fetch_assoc()['freelancer_id'];
                }

                header("Location: " . $user['role'] . "/dashboard.php");
                exit();
            }
        } else {
            $user_id = $user ? $user['user_id'] : null;
            save_login($conn, $user_id, $email, "Failed");
            $error = "Incorrect email or password.";
        }
    }
}

include "includes/header.php";
?>

<div class="auth-page">
    <!-- Section 1: Welcome Panel -->
    <div class="auth-side">
        <div>
            <span class="eyebrow">Welcome To Poch AI</span>
            <h2>Smart AI Work Starts With One Login</h2>
            <p>Clients, freelancers, managers and admins all sign in here and go straight to their own dashboard.</p>
        </div>
        <ul>
            <li>Post AI projects and hire experts</li>
            <li>Send proposals and get paid safely</li>
            <li>Track every project from start to finish</li>
        </ul>
    </div>
    <!-- Section 2: Login Form -->
    <div class="auth-box">
        <h1>Welcome back</h1>
        <p class="muted" style="margin-bottom: 20px;">Log in to your Poch AI account</p>

        <?php show_message(); ?>

        <?php if ($error != "") { ?>
            <div class="alert alert-error"><?php echo esc($error); ?></div>
        <?php } ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Log In</button>
        </form>

        <p class="bottom-text">No account yet? <a href="register.php">Register here</a></p>

        <!-- Section 3: Demo Accounts -->
        <div class="alert alert-info" style="margin-top: 20px; font-size: 0.85em;">
            <strong>Demo logins</strong> (password: password123)<br>
            Admin: admin@poch.lk<br>
            Manager: nimal@poch.lk<br>
            Client: ruwan@lankamart.lk<br>
            Freelancer: kasunj@sltnet.lk
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>
