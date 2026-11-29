<?php
if (!isset($root)) {
    $root = "";
}
if (!isset($pageTitle)) {
    $pageTitle = "Poch AI";
}

$navMenu = [
    "admin" => [
        "Dashboard"     => "admin/dashboard.php",
        "Users"         => "admin/users.php",
        "Managers"      => "admin/managers.php",
        "Categories"    => "admin/categories.php",
        "Projects"      => "admin/projects.php",
        "Payments"      => "admin/payments.php",
        "Complaints"    => "admin/complaints.php",
        "Reports"       => "admin/reports.php",
        "Login History" => "admin/login_history.php",
    ],
    "manager" => [
        "Dashboard"     => "manager/dashboard.php",
        "Reports"       => "manager/reports.php",
    ],
    "client" => [
        "Dashboard"        => "client/dashboard.php",
        "Post Project"     => "client/post_project.php",
        "My Projects"      => "client/my_projects.php",
        "Find Freelancers" => "client/find_freelancers.php",
        "Payments"         => "client/payments.php",
        "Reviews"          => "client/reviews.php",
        "Complaints"       => "complaints.php",
        "My Profile"       => "client/profile.php",
    ],
    "freelancer" => [
        "Dashboard"       => "freelancer/dashboard.php",
        "Browse Projects" => "freelancer/browse_projects.php",
        "My Proposals"    => "freelancer/my_proposals.php",
        "My Projects"     => "freelancer/my_projects.php",
        "Payments"        => "freelancer/payments.php",
        "Reviews"         => "freelancer/reviews.php",
        "Complaints"      => "complaints.php",
        "My Profile"      => "freelancer/profile.php",
    ],
];

$navLoggedIn = isset($_SESSION['user_id']);
$navRole = $navLoggedIn ? $_SESSION['role'] : "";
$navCurrent = $_SERVER['PHP_SELF'];
$navPage = basename($navCurrent);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc($pageTitle); ?> | Poch AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $root; ?>css/style.css">
</head>
<body>

<header class="topbar">
    <a href="<?php echo $root; ?>index.php" class="logo">Poch<span>AI</span></a>
    <nav>
        <?php if ($navLoggedIn) { ?>
            <span class="hello">Hi, <?php echo esc($_SESSION['full_name']); ?> (<?php echo ucfirst($navRole); ?>)</span>
            <div class="nav-pill">
                <a href="<?php echo $root; ?>index.php" class="<?php if ($navPage == "index.php") echo "active"; ?>">Home</a>
                <a href="<?php echo $root . $navRole; ?>/dashboard.php" class="<?php if ($navPage != "index.php") echo "active"; ?>">Dashboard</a>
            </div>
            <a href="<?php echo $root; ?>logout.php" class="btn btn-small btn-light">Logout</a>
        <?php } else { ?>
            <div class="nav-pill">
                <a href="<?php echo $root; ?>index.php" class="<?php if ($navPage == "index.php") echo "active"; ?>">Home</a>
                <a href="<?php echo $root; ?>login.php" class="<?php if ($navPage == "login.php") echo "active"; ?>">Login</a>
                <a href="<?php echo $root; ?>register.php" class="<?php if ($navPage == "register.php") echo "active"; ?>">Register</a>
            </div>
            <a href="<?php echo $root; ?>register.php" class="btn btn-small btn-arrow">Get Started</a>
        <?php } ?>
    </nav>
</header>

<?php if ($navLoggedIn && isset($navMenu[$navRole])) { ?>
<div class="layout">
    <aside class="sidebar">
        <p class="sidebar-title"><?php echo ucfirst($navRole); ?> Menu</p>
        <?php foreach ($navMenu[$navRole] as $navText => $navLink) {
            $navActive = (strpos($navCurrent, $navLink) !== false) ? "active" : "";
            echo '<a class="' . $navActive . '" href="' . $root . $navLink . '">' . $navText . '</a>';
        } ?>
    </aside>
    <main class="content">
<?php } else { ?>
<div class="layout-public">
    <main>
<?php } ?>
