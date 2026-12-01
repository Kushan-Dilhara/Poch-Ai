<?php
// ---------------------------------------------------------------
// Shared report content
// Used by manager/reports.php and by the admin's view-only admin/reports.php,
// so both always show exactly the same reports.
// ---------------------------------------------------------------
// Date range for the revenue report (default: this year)
$startDate = $_GET['start'] ?? date("Y-01-01");
$endDate   = $_GET['end'] ?? date("Y-m-d");

if (!strtotime($startDate)) { $startDate = date("Y-01-01"); }
if (!strtotime($endDate))   { $endDate = date("Y-m-d"); }

// sp_revenue_report is our stored procedure for monthly revenue
$revenue = call_procedure($conn, "CALL sp_revenue_report(?, ?)", "ss", [$startDate, $endDate]);

// The other reports come from our views
$categoryReport = $conn->query("SELECT * FROM vw_category_report ORDER BY total_projects DESC, category_name")->fetch_all(MYSQLI_ASSOC);

$statusReport = $conn->query("SELECT status, COUNT(*) AS total FROM projects GROUP BY status ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

$freelancerReport = $conn->query("SELECT * FROM vw_freelancer_summary ORDER BY total_received DESC");

$clientReport = $conn->query("SELECT * FROM vw_client_summary ORDER BY total_spent DESC");

// Biggest values, used to work out the bar widths
$maxRevenue = 1;
$sumPaid = 0;
$sumFee = 0;
foreach ($revenue as $r) {
    if ($r['total_paid'] > $maxRevenue) { $maxRevenue = $r['total_paid']; }
    $sumPaid += $r['total_paid'];
    $sumFee += $r['platform_revenue'];
}
$maxProjects = 1;
foreach ($categoryReport as $c) {
    if ($c['total_projects'] > $maxProjects) { $maxProjects = $c['total_projects']; }
}
?>

<!-- Section 1: Date Range -->
<form method="GET" class="filter-bar no-print">
    <div class="form-group">
        <label>From</label>
        <input type="date" name="start" value="<?php echo esc($startDate); ?>">
    </div>
    <div class="form-group">
        <label>To</label>
        <input type="date" name="end" value="<?php echo esc($endDate); ?>">
    </div>
    <button class="btn">Generate</button>
    <button type="button" class="btn btn-light" onclick="window.print();">Print / Save as PDF</button>
</form>

<!-- Section 2: Revenue Report -->
<div class="card">
    <h3>Revenue Report (<?php echo esc($startDate); ?> to <?php echo esc($endDate); ?>)</h3>
    <?php if (count($revenue) == 0) { ?>
        <p class="muted">No payments in this date range.</p>
    <?php } else { ?>
        <div class="bar-chart" style="margin-bottom:16px;">
            <?php foreach ($revenue as $r) { ?>
                <div class="bar-row">
                    <div class="bar-label"><?php echo date("F Y", strtotime($r['pay_month'] . "-01")); ?></div>
                    <div class="bar-track"><div class="bar green" style="width: <?php echo round($r['total_paid'] / $maxRevenue * 100); ?>%;"></div></div>
                    <div class="bar-value"><?php echo money($r['total_paid']); ?></div>
                </div>
            <?php } ?>
        </div>
        <table class="table">
            <tr><th>Month</th><th>Payments</th><th>Total Paid</th><th>Platform Revenue (10%)</th></tr>
            <?php foreach ($revenue as $r) { ?>
                <tr>
                    <td><?php echo $r['pay_month']; ?></td>
                    <td><?php echo $r['number_of_payments']; ?></td>
                    <td><?php echo money($r['total_paid']); ?></td>
                    <td><?php echo money($r['platform_revenue']); ?></td>
                </tr>
            <?php } ?>
            <tfoot><tr><td colspan="2">Total</td><td><?php echo money($sumPaid); ?></td><td><?php echo money($sumFee); ?></td></tr></tfoot>
        </table>
    <?php } ?>
</div>

<div class="two-col">

    <!-- Section 3: Projects By Category -->
    <div class="card">
        <h3>Projects by AI Category</h3>
        <div class="bar-chart">
            <?php foreach ($categoryReport as $c) { ?>
                <div class="bar-row">
                    <div class="bar-label"><?php echo esc($c['category_name']); ?></div>
                    <div class="bar-track"><div class="bar" style="width: <?php echo round($c['total_projects'] / $maxProjects * 100); ?>%;"></div></div>
                    <div class="bar-value"><?php echo $c['total_projects']; ?></div>
                </div>
            <?php } ?>
        </div>
    </div>

    <!-- Section 4: Project Status -->
    <div class="card">
        <h3>Project Status</h3>
        <table class="table">
            <tr><th>Status</th><th>Projects</th></tr>
            <?php foreach ($statusReport as $s) { ?>
                <tr><td><?php echo status_badge($s['status']); ?></td><td><?php echo $s['total']; ?></td></tr>
            <?php } ?>
        </table>
    </div>
</div>

<!-- Section 5: AI Category Report -->
<div class="card table-wrap">
    <h3>AI Category Report</h3>
    <table class="table">
        <tr><th>Category</th><th>Projects</th><th>Open</th><th>Completed</th><th>Total Budget</th><th>Total Paid</th></tr>
        <?php foreach ($categoryReport as $c) { ?>
            <tr>
                <td><?php echo esc($c['category_name']); ?></td>
                <td><?php echo $c['total_projects']; ?></td>
                <td><?php echo $c['open_projects']; ?></td>
                <td><?php echo $c['completed_projects']; ?></td>
                <td><?php echo money($c['total_budget']); ?></td>
                <td><?php echo money($c['total_paid']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<!-- Section 6: Freelancer Report -->
<div class="card table-wrap">
    <h3>Freelancer Report</h3>
    <table class="table">
        <tr><th>Freelancer</th><th>Title</th><th>Projects</th><th>Completed</th><th>Total Received</th><th>Rating</th></tr>
        <?php while ($f = $freelancerReport->fetch_assoc()) { ?>
            <tr>
                <td><?php echo esc($f['full_name']); ?></td>
                <td><?php echo esc($f['title']); ?></td>
                <td><?php echo $f['total_projects']; ?></td>
                <td><?php echo $f['completed_projects']; ?></td>
                <td><?php echo money($f['total_received']); ?></td>
                <td><?php echo stars($f['avg_rating']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>

<!-- Section 7: Client Report -->
<div class="card table-wrap">
    <h3>Client Report</h3>
    <table class="table">
        <tr><th>Client</th><th>Company</th><th>Projects</th><th>Open</th><th>Active</th><th>Completed</th><th>Total Spent</th></tr>
        <?php while ($c = $clientReport->fetch_assoc()) { ?>
            <tr>
                <td><?php echo esc($c['full_name']); ?></td>
                <td><?php echo esc($c['company_name']); ?></td>
                <td><?php echo $c['total_projects']; ?></td>
                <td><?php echo $c['open_projects']; ?></td>
                <td><?php echo $c['active_projects']; ?></td>
                <td><?php echo $c['completed_projects']; ?></td>
                <td><?php echo money($c['total_spent']); ?></td>
            </tr>
        <?php } ?>
    </table>
</div>
