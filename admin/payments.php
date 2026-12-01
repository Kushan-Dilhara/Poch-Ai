<?php
// ---------------------------------------------------------------
// Admin - Payments
// Payment summary per project (from vw_project_payment_summary) and every payment record.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("admin");

$pageTitle = "Payments";
$root = "../";

// Projects with the most money still to pay come first
$summary = $conn->query("SELECT * FROM vw_project_payment_summary ORDER BY outstanding DESC");

$payments = $conn->query("SELECT pay.payment_id, pay.amount, pay.payment_method, pay.payment_status, pay.payment_date,
                                 fn_platform_fee(pay.amount) AS fee, v.title, v.client_name, v.freelancer_name
                          FROM payments pay
                          JOIN vw_project_payment_summary v ON pay.assignment_id = v.assignment_id
                          ORDER BY pay.payment_date DESC");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Payments</h1>
        <p>Outstanding amounts and every payment recorded on the platform</p>
    </div>
</div>

<!-- Section 2: Project Payment Summary -->
<div class="card table-wrap">
    <h3>Project Payment Summary</h3>
    <table class="table">
        <tr><th>Project</th><th>Client</th><th>Freelancer</th><th>Agreed</th><th>Paid</th><th>Outstanding</th><th>Platform Fee</th><th>Payment Status</th></tr>
        <?php
        $totalAgreed = 0; $totalPaid = 0; $totalOutstanding = 0; $totalFee = 0;
        while ($s = $summary->fetch_assoc()) {
            $totalAgreed += $s['agreed_amount'];
            $totalPaid += $s['amount_paid'];
            $totalOutstanding += $s['outstanding'];
            $totalFee += $s['platform_fee'];
        ?>
            <tr>
                <td><?php echo esc($s['title']); ?></td>
                <td><?php echo esc($s['client_name']); ?></td>
                <td><?php echo esc($s['freelancer_name']); ?></td>
                <td><?php echo money($s['agreed_amount']); ?></td>
                <td><?php echo money($s['amount_paid']); ?></td>
                <td><?php echo money($s['outstanding']); ?></td>
                <td><?php echo money($s['platform_fee']); ?></td>
                <td><?php echo status_badge($s['payment_status']); ?></td>
            </tr>
        <?php } ?>
        <tfoot>
            <tr><td colspan="3">Total</td>
                <td><?php echo money($totalAgreed); ?></td>
                <td><?php echo money($totalPaid); ?></td>
                <td><?php echo money($totalOutstanding); ?></td>
                <td><?php echo money($totalFee); ?></td>
                <td></td></tr>
        </tfoot>
    </table>
</div>

<!-- Section 3: All Payment Records -->
<div class="card table-wrap">
    <h3>All Payment Records</h3>
    <table class="table">
        <tr><th>#</th><th>Date</th><th>Project</th><th>From</th><th>To</th><th>Amount</th><th>Fee</th><th>Method</th><th>Status</th></tr>
        <?php while ($p = $payments->fetch_assoc()) { ?>
            <tr>
                <td><?php echo $p['payment_id']; ?></td>
                <td><?php echo date("d M Y", strtotime($p['payment_date'])); ?></td>
                <td><?php echo esc($p['title']); ?></td>
                <td><?php echo esc($p['client_name']); ?></td>
                <td><?php echo esc($p['freelancer_name']); ?></td>
                <td><?php echo money($p['amount']); ?></td>
                <td><?php echo money($p['fee']); ?></td>
                <td><?php echo esc($p['payment_method']); ?></td>
                <td><?php echo status_badge($p['payment_status']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
