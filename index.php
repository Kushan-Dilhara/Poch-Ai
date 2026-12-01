<?php
// ---------------------------------------------------------------
// Home page (index)
// Public landing page. Every number, freelancer, project and
// review on this page comes from the database.
// ---------------------------------------------------------------
include "config/db.php";
include "includes/functions.php";

$pageTitle = "Home";
$root = "";

// Live totals for the statistics section
$totalFreelancers = $conn->query("SELECT COUNT(*) FROM freelancers")->fetch_row()[0];
$totalClients     = $conn->query("SELECT COUNT(*) FROM clients")->fetch_row()[0];
$totalProjects    = $conn->query("SELECT COUNT(*) FROM projects")->fetch_row()[0];
$completed        = $conn->query("SELECT COUNT(*) FROM projects WHERE status = 'Completed'")->fetch_row()[0];
$totalPaid        = $conn->query("SELECT IFNULL(SUM(amount), 0) FROM payments WHERE payment_status = 'Completed'")->fetch_row()[0];

// Featured AI experts: the 3 best rated freelancers (vw_freelancer_summary view), with their two main skills.
// busy = 1 when they are working on an active project right now
$topFreelancers = $conn->query("SELECT v.freelancer_id, v.full_name, v.title, v.avg_rating, v.completed_projects,
                                       f.hourly_rate, f.experience_years,
                                       (SELECT COUNT(*) FROM assignments a
                                        WHERE a.freelancer_id = v.freelancer_id AND a.status = 'Active') AS busy,
                                       (SELECT GROUP_CONCAT(s.skill_name ORDER BY fs.skill_level = 'Expert' DESC, s.skill_name SEPARATOR ',')
                                        FROM freelancer_skills fs JOIN skills s ON fs.skill_id = s.skill_id
                                        WHERE fs.freelancer_id = v.freelancer_id) AS skills
                                FROM vw_freelancer_summary v
                                JOIN freelancers f ON v.freelancer_id = f.freelancer_id
                                JOIN users u ON v.user_id = u.user_id
                                WHERE u.status = 'Active'
                                ORDER BY v.avg_rating DESC, v.completed_projects DESC
                                LIMIT 3");

// The 3 newest open projects
$openProjects = $conn->query("SELECT p.project_id, p.title, p.budget, p.deadline, c.category_name,
                                     IFNULL(cl.company_name, u.full_name) AS client_name,
                                     (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count
                              FROM projects p
                              JOIN ai_categories c ON p.category_id = c.category_id
                              JOIN clients cl ON p.client_id = cl.client_id
                              JOIN users u ON cl.user_id = u.user_id
                              WHERE p.status = 'Open'
                              ORDER BY p.posted_date DESC
                              LIMIT 3");

// Top 6 AI categories from the vw_category_report view
$categories = $conn->query("SELECT c.category_name, c.description, v.total_projects
                            FROM ai_categories c
                            JOIN vw_category_report v ON c.category_id = v.category_id
                            ORDER BY v.total_projects DESC, c.category_name
                            LIMIT 6");

// The 3 newest reviews that clients wrote about freelancers
$reviews = $conn->query("SELECT r.rating, r.comment, r.review_date, p.title,
                                IFNULL(cl.company_name, cu.full_name) AS client_name,
                                fu.full_name AS freelancer_name
                         FROM reviews r
                         JOIN assignments a ON r.assignment_id = a.assignment_id
                         JOIN projects p    ON a.project_id = p.project_id
                         JOIN clients cl    ON cl.user_id = r.reviewer_id
                         JOIN users cu      ON cu.user_id = r.reviewer_id
                         JOIN users fu      ON fu.user_id = r.reviewee_id
                         WHERE r.comment IS NOT NULL
                         ORDER BY r.rating DESC, r.review_date DESC
                         LIMIT 3");

$loggedIn = isset($_SESSION['user_id']);

include "includes/header.php";
?>

<!-- Section 1: Hero Banner -->
<section class="hero">
    <span class="eyebrow">AI Projects &amp; Services Platform</span>
    <h1>Hire Sri Lanka's Best AI Freelancers</h1>
    <p>Poch AI connects local companies with freelancers in Machine Learning, NLP,
       Computer Vision and Generative AI. Post a project, compare proposals and pay in parts, all in one place.</p>

    <?php if (!$loggedIn) { ?>
        <a href="register.php?role=client" class="btn btn-white btn-arrow">Hire AI Talent</a>
        <a href="register.php?role=freelancer" class="btn btn-outline">Find AI Work</a>
    <?php } else { ?>
        <a href="<?php echo $_SESSION['role']; ?>/dashboard.php" class="btn btn-white btn-arrow">Go To My Dashboard</a>
    <?php } ?>

    <div class="hero-bottom">
        <div class="hero-card">
            <strong><?php echo $completed; ?> projects</strong>
            completed by our AI freelancers
        </div>
        <div class="hero-card">
            <strong><?php echo money($totalPaid); ?></strong>
            paid to freelancers through Poch AI
        </div>
    </div>
</section>

<!-- Section 2: Platform Statistics -->
<section class="panel">
    <div class="stats-row">
        <div><strong><?php echo $totalFreelancers; ?></strong><span>AI freelancers</span></div>
        <div><strong><?php echo $totalClients; ?></strong><span>Clients and organizations</span></div>
        <div><strong><?php echo $totalProjects; ?></strong><span>Projects posted</span></div>
        <div><strong class="money"><?php echo money($totalPaid); ?></strong><span>Paid to freelancers</span></div>
    </div>
</section>

<!-- Section 3: Featured AI Experts -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Featured AI Experts</h2>
            <p>Highly rated freelancers ready to join your next project</p>
        </div>
    </div>
    <div class="grid-3">
        <?php while ($f = $topFreelancers->fetch_assoc()) {
            // show only the first two skills on the card
            $skillList = $f['skills'] ? array_slice(explode(",", $f['skills']), 0, 2) : [];
        ?>
            <div class="fl-card">
                <div class="fl-top">
                    <div class="avatar"><?php echo strtoupper(substr($f['full_name'], 0, 1)); ?></div>
                    <div>
                        <h3><?php echo esc($f['full_name']); ?><span class="verified" title="Verified skills">&#10004;</span></h3>
                        <span class="muted"><?php echo esc($f['title']); ?></span>
                    </div>
                </div>
                <div class="fl-row">
                    <span><?php echo stars($f['avg_rating']); ?></span>
                    <span class="rate"><?php echo money($f['hourly_rate']); ?><small>/hr</small></span>
                </div>
                <div class="fl-row">
                    <span class="muted"><?php echo $f['experience_years']; ?> yrs experience &middot; <?php echo $f['completed_projects']; ?> done</span>
                </div>
                <div class="fl-row">
                    <span>
                        <?php foreach ($skillList as $skill) { echo '<span class="tag">' . esc($skill) . '</span>'; } ?>
                    </span>
                </div>
                <div class="fl-row">
                    <?php if ($f['busy'] > 0) { ?>
                        <span class="badge badge-in-progress">On a project</span>
                    <?php } else { ?>
                        <span class="badge badge-available">Available</span>
                    <?php } ?>
                    <a href="freelancer_profile.php?id=<?php echo $f['freelancer_id']; ?>" class="btn btn-small btn-outline">View Profile</a>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<!-- Section 4: Current Open Projects -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Current Open Projects</h2>
            <p>New client projects that are waiting for proposals</p>
        </div>
        <a href="projects.php" class="btn btn-small btn-outline">View All Projects</a>
    </div>

    <?php if ($openProjects->num_rows == 0) { ?>
        <p class="muted">No open projects right now.</p>
    <?php } ?>

    <div class="grid-3">
        <?php while ($p = $openProjects->fetch_assoc()) { ?>
            <div class="open-card">
                <div class="top">
                    <span class="badge badge-open">Open</span>
                    <strong><?php echo money($p['budget']); ?></strong>
                </div>
                <h3><?php echo esc($p['title']); ?></h3>
                <p class="muted">by <?php echo esc($p['client_name']); ?></p>
                <p><span class="tag"><?php echo esc($p['category_name']); ?></span>
                   <span class="muted"><?php echo $p['proposal_count']; ?> proposal(s)</span></p>
                <div class="bottom">
                    <span class="muted">Deadline: <?php echo date("d M Y", strtotime($p['deadline'])); ?></span>
                    <a href="projects.php?id=<?php echo $p['project_id']; ?>">Details &rarr;</a>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<!-- Section 5: AI Categories -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Explore AI Categories</h2>
            <p>Freelancers for every area of Artificial Intelligence</p>
        </div>
    </div>
    <div class="grid-3">
        <?php while ($cat = $categories->fetch_assoc()) { ?>
            <div class="category-card">
                <h3><?php echo esc($cat['category_name']); ?></h3>
                <p class="muted"><?php echo esc($cat['description']); ?></p>
                <span class="count"><?php echo $cat['total_projects']; ?> projects</span>
            </div>
        <?php } ?>
    </div>
</section>

<!-- Section 6: How It Works -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>How Poch AI Works</h2>
            <p>Four steps from an idea to a finished, paid and reviewed project</p>
        </div>
    </div>
    <ul class="approach-list">
        <li><span class="num">1</span> Post A Project <span class="muted">Describe the AI work, the skills you need and your budget.</span></li>
        <li><span class="num">2</span> Get Proposals <span class="muted">Freelancers send their price and delivery time.</span></li>
        <li><span class="num">3</span> Hire And Track <span class="muted">Pick the best freelancer and follow the project status.</span></li>
        <li><span class="num">4</span> Pay And Review <span class="muted">Pay in parts or in full, then rate each other.</span></li>
    </ul>
</section>

<!-- Section 7: Client Reviews -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>What Clients Say</h2>
            <p>Reviews written by clients after their projects were completed</p>
        </div>
    </div>
    <div class="grid-3">
        <?php while ($r = $reviews->fetch_assoc()) { ?>
            <div class="review-card">
                <div class="top">
                    <span class="stars"><?php echo str_repeat("&#9733;", $r['rating']) . str_repeat("&#9734;", 5 - $r['rating']); ?></span>
                    <span class="score"><?php echo $r['rating']; ?> / 5</span>
                </div>
                <blockquote>"<?php echo esc($r['comment']); ?>"</blockquote>
                <strong><?php echo esc($r['client_name']); ?></strong><br>
                <span class="muted">about <?php echo esc($r['freelancer_name']); ?> &middot; <?php echo esc($r['title']); ?></span>
            </div>
        <?php } ?>
    </div>
</section>

<!-- Section 8: Why Choose Poch AI -->
<section class="dark-panel">
    <div>
        <span class="eyebrow">Why Choose Poch AI</span>
        <h2>Safe For Clients, Fair For Freelancers</h2>
        <p>Every project, proposal, payment and review is saved, so both sides always know where they stand.</p>
        <a href="<?php echo $loggedIn ? $_SESSION['role'] . "/dashboard.php" : "register.php"; ?>" class="btn btn-outline btn-small btn-arrow">Get Started</a>
    </div>
    <div>
        <div class="feature-card">
            <div class="icon">&#10003;</div>
            <h3>Skill Search</h3>
            <p>Freelancers list their skills and levels, so clients can search by skill.</p>
        </div>
        <div class="feature-card">
            <div class="icon">Rs</div>
            <h3>Part Payments</h3>
            <p>Pay in parts and always see what is paid and what is still due.</p>
        </div>
        <div class="feature-card">
            <div class="icon">&#9733;</div>
            <h3>Two-Way Ratings</h3>
            <p>Clients and freelancers review each other after every completed project.</p>
        </div>
    </div>
</section>

<!-- Section 9: Frequently Asked Questions -->
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Frequently Asked Questions</h2>
            <p>Quick answers about how Poch AI works</p>
        </div>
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
            <p>Your average rating is shown on your profile, on your proposals and in freelancer searches.</p>
        </details>
    </div>
</section>

<!-- Section 10: Call To Action -->
<?php if (!$loggedIn) { ?>
<section class="cta">
    <span class="eyebrow">Join Today</span>
    <h2>Start Your AI Project With Poch AI</h2>
    <p>Create a free account as a client or a freelancer in one minute.</p>
    <a href="register.php" class="btn btn-white btn-arrow">Create Free Account</a>
</section>
<?php } ?>

<?php include "includes/footer.php"; ?>
