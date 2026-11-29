<?php
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Manage Users";
$root = "../";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $user_id = (int)$_POST['user_id'];
    $action  = $_POST['action'];

    $stmt = $conn->prepare("SELECT full_name, role, fn_shared_project_count(user_id) AS shared FROM users WHERE user_id = ? AND role IN ('client','freelancer')");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        set_message("User not found.", "error");
    } elseif ($action == "suspend" || $action == "activate") {
        $newStatus = ($action == "suspend") ? "Suspended" : "Active";
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $stmt->bind_param("si", $newStatus, $user_id);
        $stmt->execute();
        set_message($user['full_name'] . " is now " . $newStatus . ".");
    } elseif ($action == "delete") {
        if ($user['shared'] > 0) {
            set_message($user['full_name'] . " cannot be removed because they share " . $user['shared'] . " project(s) with another user.", "error");
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                set_message($user['full_name'] . " has been removed.");
            } catch (mysqli_sql_exception $e) {
                set_message("This user cannot be removed because they are linked to other records.", "error");
            }
        }
    }

    header("Location: users.php?role=" . urlencode($_POST['current_role']) . "&search=" . urlencode($_POST['current_search']));
    exit();
}

$roleFilter = $_GET['role'] ?? "freelancer";
if ($roleFilter != "client") {
    $roleFilter = "freelancer";
}
$search = trim($_GET['search'] ?? "");
$like = "%" . $search . "%";

$stmt = $conn->prepare("SELECT user_id, full_name, email, phone, status, created_at,
                               fn_shared_project_count(user_id) AS shared,
                               fn_user_rating(user_id) AS rating
                        FROM users
                        WHERE role = ? AND (full_name LIKE ? OR email LIKE ?)
                        ORDER BY full_name");
$stmt->bind_param("sss", $roleFilter, $like, $like);
$stmt->execute();
$users = $stmt->get_result();

include "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Manage Users</h1>
        <p>Suspend, activate or remove client and freelancer accounts</p>
    </div>
</div>

<?php show_message(); ?>

<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Account type</label>
        <select name="role">
            <option value="freelancer" <?php if ($roleFilter == "freelancer") echo "selected"; ?>>Freelancers</option>
            <option value="client" <?php if ($roleFilter == "client") echo "selected"; ?>>Clients</option>
        </select>
    </div>
    <div class="form-group">
        <label>Search</label>
        <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="Name or email">
    </div>
    <button type="submit" class="btn">Filter</button>
</form>

<div class="alert alert-info">
    Users who share a project with another user (an assigned project) <strong>cannot be removed</strong>.
    You can suspend them instead.
</div>

<div class="card table-wrap">
    <table class="table">
        <tr>
            <th>Name</th>
            <th>Phone</th>
            <th>Rating</th>
            <th>Shared Projects</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
        <?php if ($users->num_rows == 0) { echo '<tr><td colspan="7" class="muted">No users found.</td></tr>'; } ?>
        <?php while ($u = $users->fetch_assoc()) { ?>
            <tr>
                <td><strong><?php echo esc($u['full_name']); ?></strong><br><span class="muted"><?php echo esc($u['email']); ?></span></td>
                <td><?php echo esc($u['phone']); ?></td>
                <td><?php echo stars($u['rating']); ?></td>
                <td><?php echo $u['shared']; ?></td>
                <td><?php echo status_badge($u['status']); ?></td>
                <td><?php echo date("d M Y", strtotime($u['created_at'])); ?></td>
                <td class="actions">
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                        <input type="hidden" name="current_role" value="<?php echo esc($roleFilter); ?>">
                        <input type="hidden" name="current_search" value="<?php echo esc($search); ?>">

                        <?php if ($u['status'] == "Active") { ?>
                            <button name="action" value="suspend" class="btn btn-small btn-warning">Suspend</button>
                        <?php } else { ?>
                            <button name="action" value="activate" class="btn btn-small btn-success">Activate</button>
                        <?php } ?>

                        <?php if ($u['shared'] > 0) { ?>
                            <button type="button" class="btn btn-small" disabled title="Shares a project with another user">Remove</button>
                        <?php } else { ?>
                            <button name="action" value="delete" class="btn btn-small btn-danger"
                                    onclick="return confirm('Remove this user permanently?');">Remove</button>
                        <?php } ?>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
