<?php
// ---------------------------------------------------------------
// Admin - Login History
// Security log of every login attempt, with filters.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Login History";
$root = "../";

$statusFilter = $_GET['status'] ?? "";
$roleFilter = $_GET['role'] ?? "";
$search = trim($_GET['search'] ?? "");

// Only allow known filter values
if ($statusFilter != "Success" && $statusFilter != "Failed") {
    $statusFilter = "";
}
if (!in_array($roleFilter, ["admin", "manager", "client", "freelancer"])) {
    $roleFilter = "";
}

// Numbers for the stat cards
$today = $conn->query("SELECT SUM(status = 'Success') AS ok, SUM(status = 'Failed') AS bad
                       FROM login_history WHERE DATE(login_time) = CURDATE()")->fetch_assoc();
$weekUsers = $conn->query("SELECT COUNT(DISTINCT user_id) FROM login_history
                           WHERE status = 'Success' AND login_time >= NOW() - INTERVAL 7 DAY")->fetch_row()[0];
$totalFailed = $conn->query("SELECT COUNT(*) FROM login_history WHERE status = 'Failed'")->fetch_row()[0];

// Build the query step by step, adding a filter only when one is chosen
$sql = "SELECT l.login_time, l.email_entered, l.status, l.ip_address, u.full_name, u.role
        FROM login_history l
        LEFT JOIN users u ON l.user_id = u.user_id
        WHERE (l.email_entered LIKE ? OR u.full_name LIKE ?)";
$types = "ss";
$like = "%" . $search . "%";
$params = [$like, $like];

if ($statusFilter != "") {
    $sql .= " AND l.status = ?";
    $types .= "s";
    $params[] = $statusFilter;
}
if ($roleFilter != "") {
    $sql .= " AND u.role = ?";
    $types .= "s";
    $params[] = $roleFilter;
}
$sql .= " ORDER BY l.login_time DESC LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$logs = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Login History</h1>
        <p>Who logged in, when, and failed login attempts</p>
    </div>
</div>

<!-- Section 2: Login Statistics -->
<div class="stats">
    <div class="stat-card green"><div class="number"><?php echo (int)$today['ok']; ?></div><div class="label">Successful Logins Today</div></div>
    <div class="stat-card red"><div class="number"><?php echo (int)$today['bad']; ?></div><div class="label">Failed Attempts Today</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $weekUsers; ?></div><div class="label">Active Users (7 days)</div></div>
    <div class="stat-card orange"><div class="number"><?php echo $totalFailed; ?></div><div class="label">All Failed Attempts</div></div>
</div>

<!-- Section 3: Filters -->
<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Status</label>
        <select name="status">
            <option value="">All</option>
            <option <?php if ($statusFilter == "Success") echo "selected"; ?>>Success</option>
            <option <?php if ($statusFilter == "Failed") echo "selected"; ?>>Failed</option>
        </select>
    </div>
    <div class="form-group">
        <label>Role</label>
        <select name="role">
            <option value="">All</option>
            <?php foreach (["admin", "manager", "client", "freelancer"] as $r) { ?>
                <option value="<?php echo $r; ?>" <?php if ($roleFilter == $r) echo "selected"; ?>><?php echo ucfirst($r); ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="form-group">
        <label>Search</label>
        <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="Name or email">
    </div>
    <button class="btn">Filter</button>
</form>

<!-- Section 4: Login Attempts Table -->
<div class="card table-wrap">
    <table class="table">
        <tr><th>Date &amp; Time</th><th>Name</th><th>Email Entered</th><th>Role</th><th>IP Address</th><th>Result</th></tr>
        <?php if ($logs->num_rows == 0) { echo '<tr><td colspan="6" class="muted">No login records found.</td></tr>'; } ?>
        <?php while ($l = $logs->fetch_assoc()) { ?>
            <tr>
                <td><?php echo date("d M Y, h:i A", strtotime($l['login_time'])); ?></td>
                <td><?php echo $l['full_name'] ? esc($l['full_name']) : '<span class="muted">Unknown user</span>'; ?></td>
                <td><?php echo esc($l['email_entered']); ?></td>
                <td><?php echo $l['role'] ? ucfirst($l['role']) : '-'; ?></td>
                <td><?php echo esc($l['ip_address']); ?></td>
                <td><?php echo status_badge($l['status']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
