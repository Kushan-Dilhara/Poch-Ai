<?php
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Home";
$root = "";

$totalFreelancers = $conn->query("SELECT COUNT(*) AS c FROM freelancers")->fetch_assoc()['c'];
$totalClients     = $conn->query("SELECT COUNT(*) AS c FROM clients")->fetch_assoc()['c'];
$totalProjects    = $conn->query("SELECT COUNT(*) AS c FROM projects")->fetch_assoc()['c'];
$completed        = $conn->query("SELECT COUNT(*) AS c FROM projects WHERE status = 'Completed'")->fetch_assoc()['c'];
$totalPaid        = $conn->query("SELECT IFNULL(SUM(amount), 0) AS t FROM payments WHERE payment_status = 'Completed'")->fetch_assoc()['t'];

$categories = $conn->query("SELECT c.category_name, c.description, v.total_projects
                            FROM ai_categories c
                            JOIN vw_category_report v ON c.category_id = v.category_id
                            ORDER BY v.total_projects DESC, c.category_name
                            LIMIT 6");

$latest = $conn->query("SELECT p.project_id, p.title, p.description, p.budget, p.deadline,
                               c.category_name, IFNULL(cl.company_name, u.full_name) AS client_name
                        FROM projects p
                        JOIN ai_categories c ON p.category_id = c.category_id
                        JOIN clients cl ON p.client_id = cl.client_id
                        JOIN users u ON cl.user_id = u.user_id
                        WHERE p.status = 'Open'
                        ORDER BY p.posted_date DESC
                        LIMIT 4");

$loggedIn = isset($_SESSION['user_id']);

include "includes/header.php";
?>

<section class="hero">
    <span class="eyebrow">AI Projects &amp; Services Platform</span>
    <h1>Building Smarter Businesses With AI Talent</h1>
    <p>Poch AI connects Sri Lankan companies with freelancers in Machine Learning, NLP,
       Computer Vision and Generative AI. Post a project, compare proposals and pay safely in one place.</p>

    <?php if (!$loggedIn) { ?>
        <a href="register.php?role=client" class="btn btn-white btn-arrow">Hire AI Talent</a>
        <a href="register.php?role=freelancer" class="btn btn-outline">Find AI Work</a>
    <?php } else { ?>
        <a href="<?php echo $_SESSION['role']; ?>/dashboard.php" class="btn btn-white btn-arrow">Go To My Dashboard</a>
    <?php } ?>

    <div class="hero-bottom">
        <div class="hero-card">
            <strong><?php echo $completed; ?> Projects</strong>
            completed successfully by our AI freelancers
        </div>
        <div class="hero-card">
            <strong><?php echo money($totalPaid); ?></strong>
            paid safely to freelancers through the platform
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Every AI Project Begins With The Right Expert</h2>
        <p>From a simple dashboard to a deep learning model, clients find skilled freelancers
           and freelancers find meaningful AI work.</p>
    </div>
    <div class="stats-row">
        <div><strong><?php echo $totalFreelancers; ?>+</strong><span>AI freelancers with verified skills</span></div>
        <div><strong><?php echo $totalClients; ?>+</strong><span>Clients and organizations</span></div>
        <div><strong><?php echo $totalProjects; ?>+</strong><span>AI projects posted</span></div>
        <div><strong><?php echo money($totalPaid); ?></strong><span>Total paid to freelancers</span></div>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Our Approach To Better AI Projects</h2>
        <p>Four simple steps take a project from an idea to a finished, paid and reviewed piece of work.</p>
    </div>
    <ul class="approach-list">
        <li><span class="num">01</span> Post A Project <span class="muted">Describe the AI work, the skills you need and your budget.</span></li>
        <li><span class="num">02</span> Receive Proposals <span class="muted">Freelancers send their price and delivery time.</span></li>
        <li><span class="num">03</span> Hire And Track <span class="muted">Choose the best freelancer and follow the project status.</span></li>
        <li><span class="num">04</span> Pay And Review <span class="muted">Pay in parts or in full, then rate each other.</span></li>
    </ul>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Explore AI Categories</h2>
        <p>Experts in every area of Artificial Intelligence, from data analytics to generative AI.</p>
    </div>
    <div class="grid-3">
        <?php while ($cat = $categories->fetch_assoc()) { ?>
            <div class="category-card">
                <h3><?php echo esc($cat['category_name']); ?></h3>
                <p class="muted"><?php echo esc($cat['description']); ?></p>
                <span class="count"><?php echo $cat['total_projects']; ?> projects &rarr;</span>
            </div>
        <?php } ?>
    </div>
</section>

<section class="dark-panel">
    <div>
        <span class="eyebrow">Why Choose Poch AI</span>
        <h2>Trusted By Clients And Freelancers Alike</h2>
        <p>Every project, proposal, payment and review is recorded safely, so both sides always know where they stand.</p>
        <a href="<?php echo $loggedIn ? $_SESSION['role'] . "/dashboard.php" : "register.php"; ?>" class="btn btn-outline btn-small btn-arrow">Get Started</a>
    </div>
    <div>
        <div class="feature-card">
            <div class="icon">&#10003;</div>
            <h3>Verified AI Skills</h3>
            <p>Freelancers list their skills and levels so clients can search by skill.</p>
        </div>
        <div class="feature-card">
            <div class="icon">$</div>
            <h3>Safe Part Payments</h3>
            <p>Pay in parts and always see what has been paid and what is still due.</p>
        </div>
        <div class="feature-card">
            <div class="icon">&#9733;</div>
            <h3>Honest Ratings</h3>
            <p>Clients and freelancers review each other after every completed project.</p>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Latest Open Projects</h2>
        <p>Log in as a freelancer to send a proposal for any of these projects.</p>
    </div>

    <?php if ($latest->num_rows == 0) { ?>
        <p class="muted">No open projects right now.</p>
    <?php } ?>

    <?php while ($p = $latest->fetch_assoc()) { ?>
        <div class="project-card">
            <div class="top">
                <div>
                    <h3><?php echo esc($p['title']); ?></h3>
                    <span class="tag"><?php echo esc($p['category_name']); ?></span>
                    <span class="muted">by <?php echo esc($p['client_name']); ?> &middot; deadline <?php echo $p['deadline']; ?></span>
                </div>
                <div class="budget"><?php echo money($p['budget']); ?></div>
            </div>
            <p><?php echo esc($p['description']); ?></p>
        </div>
    <?php } ?>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Frequently Asked Questions</h2>
        <p>Quick answers about how Poch AI works.</p>
    </div>
    <div class="faq">
        <details>
            <summary>How do I hire a freelancer?</summary>
            <p>Register as a client, post your project with the skills you need, then choose the best proposal and click Hire.</p>
        </details>
        <details>
            <summary>Can I pay in parts?</summary>
            <p>Yes. You can pay any amount up to the agreed price, and the platform shows what is paid and what is still due.</p>
        </details>
        <details>
            <summary>How much does Poch AI charge?</summary>
            <p>The platform keeps a 10% service fee from each payment made to a freelancer.</p>
        </details>
        <details>
            <summary>Who can see my reviews?</summary>
            <p>Your average rating is shown to other users when you send proposals or appear in freelancer searches.</p>
        </details>
    </div>
</section>

<?php if (!$loggedIn) { ?>
<section class="cta">
    <span class="eyebrow">Let's Get Started</span>
    <h2>Start Your AI Project Today</h2>
    <p>Your next AI solution starts here. Join Poch AI and connect with the right people.</p>
    <a href="register.php" class="btn btn-white btn-arrow">Create Free Account</a>
</section>
<?php } ?>

<?php include "includes/footer.php"; ?>
