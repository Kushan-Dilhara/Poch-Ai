<?php
// ---------------------------------------------------------------
// Client - Payments
// Pay for assigned projects, in parts or in full.
// Trigger 2 updates amount_paid and payment_status after each payment.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("client");

$pageTitle = "Payments";
$root = "../";
$client_id = $_SESSION['client_id'];
$methods = ["Credit Card", "Bank Transfer", "PayPal"];

// Pay button pressed: the amount cannot be more than what is still due
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $assignment_id = (int)$_POST['assignment_id'];
    $amount = (float)$_POST['amount'];
    $method = $_POST['payment_method'];

    $stmt = $conn->prepare("SELECT outstanding, title FROM vw_project_payment_summary WHERE assignment_id = ? AND client_id = ?");
    $stmt->bind_param("ii", $assignment_id, $client_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        set_message("Assignment not found.", "error");
    } elseif ($amount <= 0) {
        set_message("Amount must be greater than 0.", "error");
    } elseif ($amount > $row['outstanding']) {
        set_message("You cannot pay more than the outstanding amount (" . money($row['outstanding']) . ").", "error");
    } elseif (!in_array($method, $methods)) {
        set_message("Please choose a payment method.", "error");
    } else {
        $stmt = $conn->prepare("INSERT INTO payments (assignment_id, amount, payment_method, payment_status) VALUES (?, ?, ?, 'Completed')");
        $stmt->bind_param("ids", $assignment_id, $amount, $method);
        $stmt->execute();
        set_message("Payment of " . money($amount) . " for \"" . $row['title'] . "\" was successful.");
    }
    header("Location: payments.php");
    exit();
}

// Assigned projects from vw_project_payment_summary
$stmt = $conn->prepare("SELECT * FROM vw_project_payment_summary WHERE client_id = ? ORDER BY outstanding DESC");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$assignments = $stmt->get_result();

// Payment history
$stmt = $conn->prepare("SELECT pay.*, v.title, v.freelancer_name
                        FROM payments pay
                        JOIN vw_project_payment_summary v ON pay.assignment_id = v.assignment_id
                        WHERE v.client_id = ?
                        ORDER BY pay.payment_date DESC");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$history = $stmt->get_result();

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Payments</h1>
        <p>Pay freelancers in parts or in full</p>
    </div>
</div>

<?php show_message(); ?>

<!-- Section 2: Make A Payment -->
<div class="card table-wrap">
    <h3>Assigned Projects</h3>
    <table class="table">
        <tr><th>Project</th><th>Freelancer</th><th>Agreed</th><th>Paid</th><th>Outstanding</th><th>Status</th><th>Make a Payment</th></tr>
        <?php if ($assignments->num_rows == 0) { echo '<tr><td colspan="7" class="muted">You have not hired anyone yet.</td></tr>'; } ?>
        <?php while ($a = $assignments->fetch_assoc()) { ?>
            <tr>
                <td><?php echo esc($a['title']); ?><br><?php echo status_badge($a['project_status']); ?></td>
                <td><?php echo esc($a['freelancer_name']); ?></td>
                <td><?php echo money($a['agreed_amount']); ?></td>
                <td><?php echo money($a['amount_paid']); ?></td>
                <td><strong><?php echo money($a['outstanding']); ?></strong></td>
                <td><?php echo status_badge($a['payment_status']); ?></td>
                <td>
                    <?php if ($a['outstanding'] > 0) { ?>
                        <form method="POST" class="filter-bar" style="margin:0;">
                            <input type="hidden" name="assignment_id" value="<?php echo $a['assignment_id']; ?>">
                            <input type="number" name="amount" class="small-input" step="0.01" min="1"
                                   max="<?php echo $a['outstanding']; ?>" value="<?php echo $a['outstanding']; ?>" required>
                            <select name="payment_method" style="min-width:auto; padding:6px;">
                                <?php foreach ($methods as $m) { echo "<option>$m</option>"; } ?>
                            </select>
                            <button class="btn btn-small btn-success">Pay</button>
                        </form>
                    <?php } else { ?>
                        <span class="muted">Nothing to pay</span>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<!-- Section 3: Payment History -->
<div class="card table-wrap">
    <h3>Payment History</h3>
    <table class="table">
        <tr><th>Date</th><th>Project</th><th>Freelancer</th><th>Amount</th><th>Method</th><th>Status</th></tr>
        <?php if ($history->num_rows == 0) { echo '<tr><td colspan="6" class="muted">No payments yet.</td></tr>'; } ?>
        <?php while ($h = $history->fetch_assoc()) { ?>
            <tr>
                <td><?php echo date("d M Y", strtotime($h['payment_date'])); ?></td>
                <td><?php echo esc($h['title']); ?></td>
                <td><?php echo esc($h['freelancer_name']); ?></td>
                <td><?php echo money($h['amount']); ?></td>
                <td><?php echo esc($h['payment_method']); ?></td>
                <td><?php echo status_badge($h['payment_status']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
