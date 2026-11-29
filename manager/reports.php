<?php
include "../config/db.php";
include "../includes/functions.php";
check_role("manager");

$pageTitle = "Reports";
$root = "../";

include "../includes/header.php";
?>

<div class="page-header">
    <div>
        <h1>Platform Reports</h1>
        <p>Choose a date range for the revenue report, then print or save as PDF</p>
    </div>
</div>

<?php include "../includes/reports_content.php"; ?>

<?php include "../includes/footer.php"; ?>
