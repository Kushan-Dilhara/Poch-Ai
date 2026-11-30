# Poch AI – AI Projects and Services Freelancing Platform

PUSL2019 Information Management & Retrieval – Group Coursework

A PHP + MySQL web application that connects clients with freelancers for AI projects
(Machine Learning, NLP, Computer Vision, Generative AI, Data Analytics ...).

## How to run (XAMPP)

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy the `poch-ai` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/poch_ai_db.sql` → **Go**.
   (This creates the database `poch_ai_db` with all tables, sample data, triggers, functions, views and procedures.)
4. Open http://localhost/poch-ai/

If your MySQL has a password, change it in `config/db.php`.

## Demo logins (password for all: `password123`)

| Role       | Email                  |
|------------|------------------------|
| Admin      | admin@poch.lk   |
| Manager    | nimal@poch.lk   |
| Client     | ruwan@lankamart.lk     |
| Freelancer | kasunj@sltnet.lk        |

Other freelancers: tharushis@sltnet.lk, ravindub@sltnet.lk, chamodr@sltnet.lk, isharaf@sltnet.lk ...
Other clients: malith@blueocean.lk, anjali@healthplus.lk ...

## Folder structure

```
poch-ai/
├── database/poch_ai_db.sql   all SQL (DDL + DML + triggers + UDFs + views + procedures)
├── config/db.php                  database connection
├── includes/                      header, footer, common functions, shared reports
├── css/style.css
├── index.php  login.php  register.php  logout.php  complaints.php
├── admin/       dashboard, users, managers, categories, projects, payments, complaints, reports
├── manager/     dashboard, reports
├── client/      dashboard, post_project, my_projects, proposals, find_freelancers, payments, reviews, profile
└── freelancer/  dashboard, browse_projects, submit_proposal, my_proposals, my_projects, payments, reviews, profile
```

## Database objects and where they are used

| Object | What it does | Used in |
|---|---|---|
| **Trigger** `trg_after_assignment_insert` | When a freelancer is hired: project → *Assigned*, chosen proposal → *Accepted*, other proposals → *Rejected* | `client/proposals.php` (Hire button) |
| **Trigger** `trg_after_payment_insert` | When a payment is recorded: adds to `amount_paid`, sets *Partially Paid* / *Fully Paid* | `client/payments.php` (Pay button) |
| UDF `fn_platform_fee(amount)` | 10% platform fee | payments pages, reports |
| UDF `fn_user_rating(user_id)` | average rating of a user | proposals, reviews, find freelancers |
| UDF `fn_shared_project_count(user_id)` | how many projects a user shares with another user | `admin/users.php` (blocks Remove) |
| View `vw_freelancer_summary` | projects, completed, money received, rating per freelancer | freelancer dashboard, reports |
| View `vw_client_summary` | projects and spending per client | client dashboard, reports |
| View `vw_project_payment_summary` | agreed / paid / outstanding per project | payments pages |
| View `vw_category_report` | projects and money per AI category | home page, reports |
| Procedure `sp_create_project` | validates budget + deadline and inserts a project | `client/post_project.php` |
| Procedure `sp_revenue_report(start, end)` | monthly revenue | manager dashboard + reports |
| Procedure `sp_find_freelancers_by_skill(skill)` | freelancers with a skill, best rated first | `client/find_freelancers.php` |

## Business rules

- Only clients and freelancers can register. The admin is created in the SQL file and **only the admin can add managers**.
- The admin can **view** the manager reports (read only) – `admin/reports.php` shows the same reports as `manager/reports.php`.
- **A client and a freelancer who share a project cannot be removed.** This is checked in `admin/users.php`
  with `fn_shared_project_count()` and also enforced by the database (`ON DELETE RESTRICT` on `assignments`).
  Such users can be suspended instead.
- A freelancer can send only one proposal per project (`UNIQUE (project_id, freelancer_id)`).
- One review per person per project, rating 1–5, cannot review yourself (`CHECK` constraints).
- A client cannot pay more than the outstanding amount.

## Project workflow (good for the presentation demo)

1. Client posts a project (stored procedure).
2. Freelancer browses projects and sends a proposal.
3. Client clicks **Hire** → trigger 1 updates project and proposals.
4. Freelancer clicks **Start Work** → project *In Progress*.
5. Client pays part of the amount, then the rest → trigger 2 updates payment status.
6. Client clicks **Mark Completed**, then both leave reviews.
7. Manager / admin see the new numbers in the reports.

## Security

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- All queries with user input use prepared statements (no SQL injection).
- All output is escaped with `htmlspecialchars()` (no XSS).
- Every page checks the user's role before showing anything.

## Test queries (for report screenshots)

```sql
SELECT * FROM vw_freelancer_summary;
SELECT * FROM vw_client_summary;
SELECT * FROM vw_project_payment_summary;
SELECT * FROM vw_category_report;
SELECT fn_platform_fee(1500);
SELECT full_name, fn_user_rating(user_id) FROM users WHERE role = 'freelancer';
SELECT full_name, fn_shared_project_count(user_id) FROM users;
CALL sp_revenue_report('2026-01-01', '2026-12-31');
CALL sp_find_freelancers_by_skill(1);
CALL sp_create_project(1, 1, 'Test Project', 'Testing the procedure', 500, '2027-03-01');
-- Trigger 2 test: pay the remaining 875 for assignment 7, then it becomes 'Fully Paid'
INSERT INTO payments (assignment_id, amount, payment_method) VALUES (7, 875, 'PayPal');
SELECT * FROM assignments WHERE assignment_id = 7;
```
