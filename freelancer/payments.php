<?php
// ---------------------------------------------------------------
// Freelancer - Payments
// Money received per project and every payment, after the 10% platform fee.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("freelancer");

$pageTitle = "Payments";
$root = "../";
$freelancer_id = $_SESSION['freelancer_id'];

// Per project totals from vw_project_payment_summary
$stmt = $conn->prepare("SELECT * FROM vw_project_payment_summary WHERE freelancer_id = ? ORDER BY assignment_id DESC");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$projects = $stmt->get_result();

// Each payment with its fee (fn_platform_fee UDF)
$stmt = $conn->prepare("SELECT pay.*, fn_platform_fee(pay.amount) AS fee, v.title, v.client_name
                        FROM payments pay
                        JOIN vw_project_payment_summary v ON pay.assignment_id = v.assignment_id
                        WHERE v.freelancer_id = ?
                        ORDER BY pay.payment_date DESC");
$stmt->bind_param("i", $freelancer_id);
$stmt->execute();
$payments = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Payments</h1>
        <p>The platform keeps a 10% service fee from each payment</p>
    </div>
</div>

<!-- Section 2: Payments By Project -->
<div class="card table-wrap">
    <h3>By Project</h3>
    <table class="table">
        <tr><th>Project</th><th>Client</th><th>Agreed</th><th>Paid</th><th>Outstanding</th><th>Platform Fee</th><th>You Receive</th><th>Status</th></tr>
        <?php if ($projects->num_rows == 0) { echo '<tr><td colspan="8" class="muted">No projects yet.</td></tr>'; } ?>
        <?php
        $totalNet = 0;
        while ($p = $projects->fetch_assoc()) {
            $net = $p['amount_paid'] - $p['platform_fee'];
            $totalNet += $net;
        ?>
            <tr>
                <td><?php echo esc($p['title']); ?></td>
                <td><?php echo esc($p['client_name']); ?></td>
                <td><?php echo money($p['agreed_amount']); ?></td>
                <td><?php echo money($p['amount_paid']); ?></td>
                <td><?php echo money($p['outstanding']); ?></td>
                <td><?php echo money($p['platform_fee']); ?></td>
                <td><strong><?php echo money($net); ?></strong></td>
                <td><?php echo status_badge($p['payment_status']); ?></td>
            </tr>
        <?php } ?>
        <tfoot><tr><td colspan="6">Total received after fees</td><td><?php echo money($totalNet); ?></td><td></td></tr></tfoot>
    </table>
</div>

<!-- Section 3: Payment History -->
<div class="card table-wrap">
    <h3>Payment History</h3>
    <table class="table">
        <tr><th>Date</th><th>Project</th><th>Client</th><th>Amount</th><th>Fee</th><th>Method</th><th>Status</th></tr>
        <?php if ($payments->num_rows == 0) { echo '<tr><td colspan="7" class="muted">No payments yet.</td></tr>'; } ?>
        <?php while ($p = $payments->fetch_assoc()) { ?>
            <tr>
                <td><?php echo date("d M Y", strtotime($p['payment_date'])); ?></td>
                <td><?php echo esc($p['title']); ?></td>
                <td><?php echo esc($p['client_name']); ?></td>
                <td><?php echo money($p['amount']); ?></td>
                <td><?php echo money($p['fee']); ?></td>
                <td><?php echo esc($p['payment_method']); ?></td>
                <td><?php echo status_badge($p['payment_status']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
