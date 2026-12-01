<?php
// ---------------------------------------------------------------
// Manager - Reports
// Revenue, category, freelancer and client reports. Can be printed or saved as PDF.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("manager");

$pageTitle = "Reports";
$root = "../";

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Platform Reports</h1>
        <p>Choose a date range for the revenue report, then print or save as PDF</p>
    </div>
</div>

<!-- Section 2: Reports -->
<?php include "../includes/reports_content.php"; ?>

<?php include "../includes/footer.php"; ?>
