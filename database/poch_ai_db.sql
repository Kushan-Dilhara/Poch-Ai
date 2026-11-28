DROP DATABASE IF EXISTS poch_ai_db;
CREATE DATABASE poch_ai_db;
USE poch_ai_db;

CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(15),
    role        ENUM('admin','manager','client','freelancer') NOT NULL,
    status      ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE freelancers (
    freelancer_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL UNIQUE,
    title            VARCHAR(100),
    bio              TEXT,
    hourly_rate      DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (hourly_rate >= 0),
    experience_years INT NOT NULL DEFAULT 0 CHECK (experience_years >= 0),
    country          VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE clients (
    client_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    client_type   ENUM('Individual','Organization') NOT NULL DEFAULT 'Individual',
    company_name  VARCHAR(100),
    industry      VARCHAR(50),
    country       VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE ai_categories (
    category_id    INT AUTO_INCREMENT PRIMARY KEY,
    category_name  VARCHAR(50) NOT NULL UNIQUE,
    description    VARCHAR(255)
);

CREATE TABLE skills (
    skill_id     INT AUTO_INCREMENT PRIMARY KEY,
    skill_name   VARCHAR(50) NOT NULL UNIQUE,
    category_id  INT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES ai_categories(category_id) ON DELETE RESTRICT
);

CREATE TABLE services (
    service_id    INT AUTO_INCREMENT PRIMARY KEY,
    service_name  VARCHAR(100) NOT NULL UNIQUE,
    category_id   INT NOT NULL,
    description   VARCHAR(255),
    FOREIGN KEY (category_id) REFERENCES ai_categories(category_id) ON DELETE RESTRICT
);

CREATE TABLE freelancer_skills (
    freelancer_id  INT NOT NULL,
    skill_id       INT NOT NULL,
    skill_level    ENUM('Beginner','Intermediate','Expert') NOT NULL DEFAULT 'Intermediate',
    PRIMARY KEY (freelancer_id, skill_id),
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE RESTRICT
);

CREATE TABLE freelancer_services (
    freelancer_id  INT NOT NULL,
    service_id     INT NOT NULL,
    price          DECIMAL(10,2) NOT NULL CHECK (price > 0),
    PRIMARY KEY (freelancer_id, service_id),
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE RESTRICT
);

CREATE TABLE projects (
    project_id   INT AUTO_INCREMENT PRIMARY KEY,
    client_id    INT NOT NULL,
    category_id  INT NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT NOT NULL,
    budget       DECIMAL(10,2) NOT NULL CHECK (budget > 0),
    deadline     DATE NOT NULL,
    status       ENUM('Open','Assigned','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Open',
    posted_date  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(client_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES ai_categories(category_id) ON DELETE RESTRICT
);

CREATE TABLE project_skills (
    project_id  INT NOT NULL,
    skill_id    INT NOT NULL,
    PRIMARY KEY (project_id, skill_id),
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE RESTRICT
);

CREATE TABLE project_requirements (
    requirement_id    INT AUTO_INCREMENT PRIMARY KEY,
    project_id        INT NOT NULL,
    requirement_text  VARCHAR(255) NOT NULL,
    priority          ENUM('High','Medium','Low') NOT NULL DEFAULT 'Medium',
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

CREATE TABLE proposals (
    proposal_id    INT AUTO_INCREMENT PRIMARY KEY,
    project_id     INT NOT NULL,
    freelancer_id  INT NOT NULL,
    bid_amount     DECIMAL(10,2) NOT NULL CHECK (bid_amount > 0),
    delivery_days  INT NOT NULL CHECK (delivery_days > 0),
    cover_letter   TEXT,
    status         ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
    submitted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (project_id, freelancer_id),
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE CASCADE
);

CREATE TABLE assignments (
    assignment_id   INT AUTO_INCREMENT PRIMARY KEY,
    project_id      INT NOT NULL UNIQUE,
    freelancer_id   INT NOT NULL,
    proposal_id     INT NOT NULL UNIQUE,
    agreed_amount   DECIMAL(10,2) NOT NULL CHECK (agreed_amount > 0),
    amount_paid     DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (amount_paid >= 0),
    payment_status  ENUM('Unpaid','Partially Paid','Fully Paid') NOT NULL DEFAULT 'Unpaid',
    start_date      DATE NOT NULL,
    end_date        DATE NULL,
    status          ENUM('Active','Completed','Cancelled') NOT NULL DEFAULT 'Active',
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE RESTRICT,
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE RESTRICT,
    FOREIGN KEY (proposal_id) REFERENCES proposals(proposal_id) ON DELETE RESTRICT
);

CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL CHECK (amount > 0),
    payment_method  ENUM('Credit Card','Bank Transfer','PayPal') NOT NULL,
    payment_status  ENUM('Pending','Completed','Failed') NOT NULL DEFAULT 'Completed',
    payment_date    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id) ON DELETE RESTRICT
);

CREATE TABLE reviews (
    review_id      INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id  INT NOT NULL,
    reviewer_id    INT NOT NULL,
    reviewee_id    INT NOT NULL,
    rating         TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment        VARCHAR(500),
    review_date    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (assignment_id, reviewer_id),
    CHECK (reviewer_id <> reviewee_id),
    FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewer_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewee_id) REFERENCES users(user_id) ON DELETE RESTRICT
);

CREATE TABLE complaints (
    complaint_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    project_id      INT NULL,
    subject         VARCHAR(150) NOT NULL,
    description     TEXT NOT NULL,
    status          ENUM('Open','Resolved') NOT NULL DEFAULT 'Open',
    admin_response  VARCHAR(500),
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE SET NULL
);
