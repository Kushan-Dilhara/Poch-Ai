<?php
// ---------------------------------------------------------------
// Page header and menu
// Included at the top of every page.
// Before including it, a page sets $pageTitle and $root ("" or "../").
// ---------------------------------------------------------------
if (!isset($root)) {
    $root = "";
}
if (!isset($pageTitle)) {
    $pageTitle = "Poch AI";
}

// Side menu links for each role
$navMenu = [
    "admin" => [
        "Dashboard"     => "admin/dashboard.php",
        "Users"         => "admin/users.php",
        "Managers"      => "admin/managers.php",
        "AI Skills"     => "admin/categories.php",
        "Projects"      => "admin/projects.php",
        "Payments"      => "admin/payments.php",
        "Disputes"      => "admin/complaints.php",
        "Reports"       => "admin/reports.php",
        "Login History" => "admin/login_history.php",
        "My Account"    => "account.php",
    ],
    "manager" => [
        "Dashboard"     => "manager/dashboard.php",
        "Reports"       => "manager/reports.php",
        "My Account"    => "account.php",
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
        "My Account"       => "account.php",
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
        "My Account"      => "account.php",
    ],
];

// Who is logged in, and which page is open (to highlight the menu link)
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
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $root; ?>css/style.css">
</head>
<body>

<!-- Section 1: Top Navigation Bar -->
<header class="topbar">
    <a href="<?php echo $root; ?>index.php" class="logo">Poch<span>AI</span></a>
    <nav>
        <?php if ($navLoggedIn) { ?>
            <a href="<?php echo $root; ?>account.php" class="hello">Hi, <?php echo esc($_SESSION['full_name']); ?> (<?php echo ucfirst($navRole); ?>)</a>
            <div class="nav-pill">
                <a href="<?php echo $root; ?>index.php" class="<?php if ($navPage == "index.php") echo "active"; ?>">Home</a>
                <a href="<?php echo $root . $navRole; ?>/dashboard.php" class="<?php if ($navPage != "index.php") echo "active"; ?>">Dashboard</a>
            </div>
            <a href="<?php echo $root; ?>logout.php" class="btn btn-small btn-light">Logout</a>
        <?php } else { ?>
            <div class="nav-pill">
                <a href="<?php echo $root; ?>index.php" class="<?php if ($navPage == "index.php") echo "active"; ?>">Home</a>
                <a href="<?php echo $root; ?>projects.php" class="<?php if ($navPage == "projects.php") echo "active"; ?>">Projects</a>
                <a href="<?php echo $root; ?>login.php" class="<?php if ($navPage == "login.php") echo "active"; ?>">Login</a>
                <a href="<?php echo $root; ?>register.php" class="<?php if ($navPage == "register.php") echo "active"; ?>">Register</a>
            </div>
            <a href="<?php echo $root; ?>register.php" class="btn btn-small btn-arrow">Get Started</a>
        <?php } ?>
    </nav>
</header>

<!-- Section 2: Side Menu (only when logged in) -->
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
