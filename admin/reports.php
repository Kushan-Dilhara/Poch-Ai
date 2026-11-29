<?php
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Manager Reports";
$root = "../";

include "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Manager Reports</h1>
        <p>View only - the same reports the managers see</p>
    </div>
</div>

<?php include "../includes/reports_content.php"; ?>

<?php include "../includes/footer.php"; ?>
