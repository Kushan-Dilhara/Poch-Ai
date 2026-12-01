<?php
// ---------------------------------------------------------------
// Admin - Manager Reports (view only)
// The admin can see the same reports as the managers but cannot change anything.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Manager Reports";
$root = "../";

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Manager Reports</h1>
        <p>View only - the same reports the managers see</p>
    </div>
</div>

<!-- Section 2: Manager Reports (read only) -->
<?php include "../includes/reports_content.php"; ?>

<?php include "../includes/footer.php"; ?>
