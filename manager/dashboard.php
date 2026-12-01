<?php
// ---------------------------------------------------------------
// Manager Dashboard
// Platform activity at a glance: projects, money, top freelancers and categories.
// ---------------------------------------------------------------
include "../config/db.php";
include "../includes/functions.php";
check_role("manager");

$pageTitle = "Manager Dashboard";
$root = "../";

// Project totals
$row = $conn->query("SELECT COUNT(*) AS total,
                            SUM(status = 'Completed') AS completed,
                            SUM(status = 'Open') AS open_count,
                            AVG(budget) AS avg_budget
                     FROM projects")->fetch_assoc();
$totalProjects = $row['total'];
$completedProjects = $row['completed'];
$openProjects = $row['open_count'];
$avgBudget = $row['avg_budget'];
$completionRate = $totalProjects > 0 ? round($completedProjects / $totalProjects * 100) : 0;

// Money totals (fn_platform_fee is our UDF)
$money = $conn->query("SELECT IFNULL(SUM(amount), 0) AS paid, fn_platform_fee(IFNULL(SUM(amount), 0)) AS fee
                       FROM payments WHERE payment_status = 'Completed'")->fetch_assoc();

$outstanding = $conn->query("SELECT IFNULL(SUM(outstanding), 0) FROM vw_project_payment_summary")->fetch_row()[0];
$activeFreelancers = $conn->query("SELECT COUNT(DISTINCT freelancer_id) FROM assignments WHERE status = 'Active'")->fetch_row()[0];

$trend = call_procedure($conn, "CALL sp_revenue_report(?, ?)", "ss",
                        [date("Y-m-01", strtotime("-5 months")), date("Y-m-d")]);
$maxTrend = 1;
foreach ($trend as $t) {
    if ($t['total_paid'] > $maxTrend) { $maxTrend = $t['total_paid']; }
}

// Best rated freelancers from vw_freelancer_summary
$topFreelancers = $conn->query("SELECT full_name, title, completed_projects, avg_rating
                                FROM vw_freelancer_summary
                                WHERE completed_projects > 0
                                ORDER BY avg_rating DESC, total_received DESC LIMIT 5");

// Most popular categories from vw_category_report
$topCategories = $conn->query("SELECT category_name, total_projects, total_paid
                               FROM vw_category_report
                               ORDER BY total_projects DESC, total_paid DESC LIMIT 5");

include "../includes/header.php";
?>

<!-- Section 1: Page Heading -->
<div class="page-header">
    <div>
        <h1>Manager Dashboard</h1>
        <p>Platform activity at a glance</p>
    </div>
    <a href="reports.php" class="btn">Full Reports</a>
</div>

<!-- Section 2: Platform Statistics -->
<div class="stats">
    <div class="stat-card"><div class="number"><?php echo $totalProjects; ?></div><div class="label">Total Projects</div></div>
    <div class="stat-card orange"><div class="number"><?php echo $openProjects; ?></div><div class="label">Open Projects</div></div>
    <div class="stat-card green"><div class="number"><?php echo $completionRate; ?>%</div><div class="label">Completion Rate</div></div>
    <div class="stat-card blue"><div class="number"><?php echo $activeFreelancers; ?></div><div class="label">Freelancers Working Now</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($money['paid']); ?></div><div class="label">Total Payments</div></div>
    <div class="stat-card green"><div class="number money"><?php echo money($money['fee']); ?></div><div class="label">Platform Revenue</div></div>
    <div class="stat-card red"><div class="number money"><?php echo money($outstanding); ?></div><div class="label">Outstanding</div></div>
    <div class="stat-card"><div class="number money"><?php echo money($avgBudget); ?></div><div class="label">Average Budget</div></div>
</div>

<!-- Section 3: Payment Trend -->
<div class="card">
    <h3>Payment Trend - Last 6 Months</h3>
    <?php if (count($trend) == 0) { echo '<p class="muted">No payments in the last 6 months.</p>'; } ?>
    <div class="bar-chart">
        <?php foreach ($trend as $t) { ?>
            <div class="bar-row">
                <div class="bar-label"><?php echo date("M Y", strtotime($t['pay_month'] . "-01")); ?></div>
                <div class="bar-track"><div class="bar green" style="width: <?php echo round($t['total_paid'] / $maxTrend * 100); ?>%;"></div></div>
                <div class="bar-value"><?php echo money($t['total_paid']); ?></div>
            </div>
        <?php } ?>
    </div>
</div>

<div class="two-col">
    <!-- Section 4: Top Rated Freelancers -->
    <div class="card">
        <h3>Top Rated Freelancers</h3>
        <table class="table">
            <tr><th>Freelancer</th><th>Done</th><th>Rating</th></tr>
            <?php while ($f = $topFreelancers->fetch_assoc()) { ?>
                <tr>
                    <td><strong><?php echo esc($f['full_name']); ?></strong><br><span class="muted"><?php echo esc($f['title']); ?></span></td>
                    <td><?php echo $f['completed_projects']; ?></td>
                    <td><?php echo stars($f['avg_rating']); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <!-- Section 5: Popular AI Categories -->
    <div class="card">
        <h3>Most Popular AI Categories</h3>
        <table class="table">
            <tr><th>Category</th><th>Projects</th><th>Paid</th></tr>
            <?php while ($c = $topCategories->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo esc($c['category_name']); ?></td>
                    <td><?php echo $c['total_projects']; ?></td>
                    <td><?php echo money($c['total_paid']); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
