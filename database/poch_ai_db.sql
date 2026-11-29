-- =====================================================================
--  Poch AI - AI Projects and Services Freelancing Platform
--  PUSL2019 Information Management & Retrieval - Group Coursework
--
--  How to run: phpMyAdmin -> Import -> choose this file -> Go
--  This file deletes and rebuilds the whole database every time.
--
--  Every sample user has the password: password123
--  Staff accounts (admin and managers) use @poch.lk emails.
--  All money is in Sri Lankan Rupees (LKR).
-- =====================================================================

-- Section 1: Create The Database
DROP DATABASE IF EXISTS poch_ai_db;
CREATE DATABASE poch_ai_db;
USE poch_ai_db;


-- =====================================================================
-- Section 2: Create Tables
-- =====================================================================

-- 2.1 users: everyone who can log in (admin, manager, client, freelancer)
--     The password column keeps a hash made by PHP password_hash(), never plain text.
CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(15),
    role        ENUM('admin','manager','client','freelancer') NOT NULL,
    status      ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Sri Lankan phone number: 10 digits starting with 0 (e.g. 0771234567 or 0112345678)
    CONSTRAINT chk_phone CHECK (phone IS NULL OR phone REGEXP '^0[0-9]{9}$'),
    -- Staff accounts (admin and manager) must use a Poch AI email
    CONSTRAINT chk_staff_email CHECK (role IN ('client','freelancer') OR email LIKE '%@poch.lk')
);

-- 2.2 freelancers: extra profile details for users with the freelancer role (1:1 with users)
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

-- 2.3 clients: extra details for users with the client role (1:1 with users)
CREATE TABLE clients (
    client_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    client_type   ENUM('Individual','Organization') NOT NULL DEFAULT 'Individual',
    company_name  VARCHAR(100),
    industry      VARCHAR(50),
    country       VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 2.4 ai_categories: AI areas such as Machine Learning, NLP and Computer Vision
CREATE TABLE ai_categories (
    category_id    INT AUTO_INCREMENT PRIMARY KEY,
    category_name  VARCHAR(50) NOT NULL UNIQUE,
    description    VARCHAR(255)
);

-- 2.5 skills: each skill belongs to one AI category
CREATE TABLE skills (
    skill_id     INT AUTO_INCREMENT PRIMARY KEY,
    skill_name   VARCHAR(50) NOT NULL UNIQUE,
    category_id  INT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES ai_categories(category_id) ON DELETE RESTRICT
);

-- 2.6 services: AI services a freelancer can offer, grouped by category
CREATE TABLE services (
    service_id    INT AUTO_INCREMENT PRIMARY KEY,
    service_name  VARCHAR(100) NOT NULL UNIQUE,
    category_id   INT NOT NULL,
    description   VARCHAR(255),
    FOREIGN KEY (category_id) REFERENCES ai_categories(category_id) ON DELETE RESTRICT
);

-- 2.7 freelancer_skills: M:N link, one freelancer can have many skills
CREATE TABLE freelancer_skills (
    freelancer_id  INT NOT NULL,
    skill_id       INT NOT NULL,
    skill_level    ENUM('Beginner','Intermediate','Expert') NOT NULL DEFAULT 'Intermediate',
    PRIMARY KEY (freelancer_id, skill_id),
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE RESTRICT
);

-- 2.8 freelancer_services: M:N link, one freelancer can offer many services at their own price
CREATE TABLE freelancer_services (
    freelancer_id  INT NOT NULL,
    service_id     INT NOT NULL,
    price          DECIMAL(10,2) NOT NULL CHECK (price > 0),
    PRIMARY KEY (freelancer_id, service_id),
    FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE RESTRICT
);

-- 2.9 projects: AI projects posted by clients (one client can post many projects)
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

-- 2.10 project_skills: M:N link, the skills a project needs
CREATE TABLE project_skills (
    project_id  INT NOT NULL,
    skill_id    INT NOT NULL,
    PRIMARY KEY (project_id, skill_id),
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE RESTRICT
);

-- 2.11 project_requirements: the client's requirement list for a project
CREATE TABLE project_requirements (
    requirement_id    INT AUTO_INCREMENT PRIMARY KEY,
    project_id        INT NOT NULL,
    requirement_text  VARCHAR(255) NOT NULL,
    priority          ENUM('High','Medium','Low') NOT NULL DEFAULT 'Medium',
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- 2.12 proposals: a freelancer's bid for a project
--      UNIQUE(project_id, freelancer_id) means one proposal per freelancer per project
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

-- 2.13 assignments: the freelancer the client hired for a project
--      project_id is UNIQUE, so a project can only be assigned once
--      ON DELETE RESTRICT stops a client or freelancer being deleted while they share a project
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

-- 2.14 payments: money the client pays for an assignment (can be paid in parts)
CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id   INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL CHECK (amount > 0),
    payment_method  ENUM('Credit Card','Bank Transfer','PayPal') NOT NULL,
    payment_status  ENUM('Pending','Completed','Failed') NOT NULL DEFAULT 'Completed',
    payment_date    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id) ON DELETE RESTRICT
);

-- 2.15 reviews: client and freelancer rate each other after working together
--      UNIQUE(assignment_id, reviewer_id) means one review per person per assignment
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

-- 2.16 complaints: complaints and disputes that the admin handles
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


-- =====================================================================
-- Section 3: Triggers
-- =====================================================================

-- Trigger 1: when a freelancer is hired (a new assignment row),
--   * the project status changes to 'Assigned'
--   * the chosen proposal becomes 'Accepted'
--   * every other proposal for the same project becomes 'Rejected'
DELIMITER $$

CREATE TRIGGER trg_after_assignment_insert
AFTER INSERT ON assignments
FOR EACH ROW
BEGIN
    UPDATE projects
    SET status = 'Assigned'
    WHERE project_id = NEW.project_id;

    UPDATE proposals
    SET status = 'Accepted'
    WHERE proposal_id = NEW.proposal_id;

    UPDATE proposals
    SET status = 'Rejected'
    WHERE project_id = NEW.project_id
      AND proposal_id <> NEW.proposal_id;
END$$

-- Trigger 2: when a payment is recorded,
--   * amount_paid in the assignment goes up by the payment amount
--   * payment_status changes to 'Partially Paid' or 'Fully Paid'
--   Failed or pending payments do not change anything.
CREATE TRIGGER trg_after_payment_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    IF NEW.payment_status = 'Completed' THEN
        UPDATE assignments
        SET payment_status = CASE
                                 WHEN amount_paid + NEW.amount >= agreed_amount THEN 'Fully Paid'
                                 ELSE 'Partially Paid'
                             END,
            amount_paid = amount_paid + NEW.amount
        WHERE assignment_id = NEW.assignment_id;
    END IF;
END$$

DELIMITER ;


-- =====================================================================
-- Section 4: Sample Data (at least 10 rows per table)
-- =====================================================================

-- @pw is the bcrypt hash of 'password123', shared by every sample user
SET @pw = '$2y$10$UiomPIgcExMKST7RiUoP9uo9MS/MOqlbyJAzHE.0GZXaKk6m07MDa';

-- 4.1 users: 1 admin, 2 managers, 12 freelancers, 12 clients
INSERT INTO users (user_id, full_name, email, password, phone, role, created_at) VALUES
(1,  'Poch Admin',            'admin@poch.lk',            @pw, '0112589634', 'admin',      '2026-01-05 09:00:00'),
(2,  'Nimal Perera',          'nimal@poch.lk',            @pw, '0773458921', 'manager',    '2026-01-10 09:00:00'),
(3,  'Shalini Fernando',      'shalini@poch.lk',          @pw, '0714526387', 'manager',    '2026-01-12 09:00:00'),
(4,  'Kasun Jayasinghe',      'kasunj@sltnet.lk',         @pw, '0771452368', 'freelancer', '2026-02-01 10:00:00'),
(5,  'Tharushi Silva',        'tharushis@sltnet.lk',      @pw, '0712589634', 'freelancer', '2026-02-03 10:00:00'),
(6,  'Ravindu Bandara',       'ravindub@sltnet.lk',       @pw, '0756321478', 'freelancer', '2026-02-05 10:00:00'),
(7,  'Dilini Wickramasinghe', 'diliniw@sltnet.lk',        @pw, '0768954123', 'freelancer', '2026-02-08 10:00:00'),
(8,  'Ahamed Rizvi',          'ahamedr@sltnet.lk',        @pw, '0778523691', 'freelancer', '2026-02-10 10:00:00'),
(9,  'Sanduni Herath',        'sandunih@sltnet.lk',       @pw, '0702365478', 'freelancer', '2026-02-14 10:00:00'),
(10, 'Chamod Rathnayake',     'chamodr@sltnet.lk',        @pw, '0723698521', 'freelancer', '2026-02-18 10:00:00'),
(11, 'Tharshika Rajendran',   'tharshikar@sltnet.lk',     @pw, '0745896321', 'freelancer', '2026-02-20 10:00:00'),
(12, 'Lahiru Gunawardena',    'lahirug@sltnet.lk',        @pw, '0789632145', 'freelancer', '2026-02-25 10:00:00'),
(13, 'Ishara Fonseka',        'isharaf@sltnet.lk',        @pw, '0714785236', 'freelancer', '2026-03-01 10:00:00'),
(14, 'Isuru Madushanka',      'isurum@sltnet.lk',         @pw, '0763214598', 'freelancer', '2026-03-04 10:00:00'),
(15, 'Nethmi Abeysekara',     'nethmia@sltnet.lk',        @pw, '0751478523', 'freelancer', '2026-03-08 10:00:00'),
(16, 'Ruwan Senanayake',      'ruwan@lankamart.lk',       @pw, '0772589631', 'client',     '2026-03-10 11:00:00'),
(17, 'Malith Karunaratne',    'malith@blueocean.lk',      @pw, '0718523697', 'client',     '2026-03-12 11:00:00'),
(18, 'Dr. Anjali Mendis',     'anjali@healthplus.lk',     @pw, '0764123589', 'client',     '2026-03-15 11:00:00'),
(19, 'Suresh Wijesinghe',     'suresh@ceylontea.lk',      @pw, '0779874563', 'client',     '2026-03-18 11:00:00'),
(20, 'Hiruni Dissanayake',    'hiruni@smartbank.lk',      @pw, '0713698524', 'client',     '2026-03-20 11:00:00'),
(21, 'Kavinda Peris',         'kavinda@edunext.lk',       @pw, '0752147896', 'client',     '2026-03-24 11:00:00'),
(22, 'Asela Rajapaksha',      'asela@greenagri.lk',       @pw, '0786541239', 'client',     '2026-03-28 11:00:00'),
(23, 'Nadeesha Gamage',       'nadeesha@travelease.lk',   @pw, '0703258741', 'client',     '2026-04-01 11:00:00'),
(24, 'Thilina Ekanayake',     'thilina@finedge.lk',       @pw, '0724569871', 'client',     '2026-04-05 11:00:00'),
(25, 'Dr. Roshan Alwis',      'roshan@mediscan.lk',       @pw, '0742587413', 'client',     '2026-04-08 11:00:00'),
(26, 'Sahan Kumara',          'sahank@sltnet.lk',         @pw, '0769632587', 'client',     '2026-04-12 11:00:00'),
(27, 'Oshadi Ranasinghe',     'oshadir@sltnet.lk',        @pw, '0774125896', 'client',     '2026-04-15 11:00:00');


-- 4.2 freelancers (hourly rate in LKR)
INSERT INTO freelancers (freelancer_id, user_id, title, bio, hourly_rate, experience_years, country) VALUES
(1,  4,  'Machine Learning Engineer',     'Builds predictive models for business problems using Python and scikit-learn.', 7500.00, 4, 'Sri Lanka'),
(2,  5,  'NLP Specialist',                'Text classification, sentiment analysis and transformer models.',             9000.00, 5, 'Sri Lanka'),
(3,  6,  'Computer Vision Engineer',      'Object detection and image classification with OpenCV and YOLO.',            8400.00, 4, 'Sri Lanka'),
(4,  7,  'Data Analyst',                  'Turns raw data into clear Power BI dashboards and insights.',                 5400.00, 3, 'Sri Lanka'),
(5,  8,  'Deep Learning Researcher',      'Designs CNN and RNN models for medical and industrial images.',               10500.00, 6, 'Sri Lanka'),
(6,  9,  'Generative AI Developer',       'Builds LLM apps, chat assistants and AI image tools with LangChain.',         9600.00, 3, 'Sri Lanka'),
(7,  10, 'MLOps Engineer',                'Deploys and monitors ML models with Docker, Kubernetes and CI/CD.',           9000.00, 4, 'Sri Lanka'),
(8,  11, 'Chatbot Developer',             'Customer service chatbots using Rasa and Dialogflow.',                       6600.00, 3, 'Sri Lanka'),
(9,  12, 'Data Scientist',                'Statistical modelling, forecasting and risk scoring.',                        8100.00, 5, 'Sri Lanka'),
(10, 13, 'AI Consultant',                 'Helps companies plan and adopt AI solutions.',                                12000.00, 8, 'Sri Lanka'),
(11, 14, 'Speech Recognition Engineer',   'Speech-to-text and voice command systems, including Sinhala.',               7800.00, 3, 'Sri Lanka'),
(12, 15, 'Recommender Systems Engineer',  'Personalised recommendation engines for e-commerce and travel.',              8700.00, 4, 'Sri Lanka');


-- 4.3 clients
INSERT INTO clients (client_id, user_id, client_type, company_name, industry, country) VALUES
(1,  16, 'Organization', 'LankaMart Retail',      'Retail',       'Sri Lanka'),
(2,  17, 'Organization', 'BlueOcean Logistics',   'Logistics',    'Sri Lanka'),
(3,  18, 'Organization', 'HealthPlus Hospitals',  'Healthcare',   'Sri Lanka'),
(4,  19, 'Organization', 'Ceylon Tea Exports',    'Agriculture',  'Sri Lanka'),
(5,  20, 'Organization', 'SmartBank PLC',         'Banking',      'Sri Lanka'),
(6,  21, 'Organization', 'EduNext Academy',       'Education',    'Sri Lanka'),
(7,  22, 'Organization', 'GreenAgri Lanka',       'Agriculture',  'Sri Lanka'),
(8,  23, 'Organization', 'TravelEase Tours',      'Tourism',      'Sri Lanka'),
(9,  24, 'Organization', 'FinEdge Capital',       'Finance',      'Sri Lanka'),
(10, 25, 'Organization', 'MediScan Labs',         'Healthcare',   'Sri Lanka'),
(11, 26, 'Individual',   NULL,                    'Technology',   'Sri Lanka'),
(12, 27, 'Individual',   NULL,                    'E-commerce',   'Sri Lanka');


-- 4.4 AI categories
INSERT INTO ai_categories (category_id, category_name, description) VALUES
(1,  'Machine Learning',            'Predictive models, classification and regression'),
(2,  'Deep Learning',               'Neural networks such as CNNs, RNNs and transformers'),
(3,  'Natural Language Processing', 'Understanding and generating human language'),
(4,  'Computer Vision',             'Image and video analysis'),
(5,  'Generative AI',               'LLM applications and AI content generation'),
(6,  'Data Analytics',              'Dashboards, reports and data insights'),
(7,  'Speech Recognition',          'Speech-to-text and voice assistants'),
(8,  'Recommender Systems',         'Personalised product and content recommendations'),
(9,  'MLOps',                       'Deploying and maintaining ML models in production'),
(10, 'Conversational AI',           'Chatbots and virtual assistants');


-- 4.5 skills
INSERT INTO skills (skill_id, skill_name, category_id) VALUES
(1,  'Python',                    1),
(2,  'Scikit-learn',              1),
(3,  'TensorFlow',                2),
(4,  'PyTorch',                   2),
(5,  'NLTK',                      3),
(6,  'Hugging Face Transformers', 3),
(7,  'OpenCV',                    4),
(8,  'YOLO Object Detection',     4),
(9,  'Prompt Engineering',        5),
(10, 'LangChain',                 5),
(11, 'Power BI',                  6),
(12, 'SQL',                       6),
(13, 'Speech-to-Text',            7),
(14, 'Docker & Kubernetes',       9),
(15, 'Rasa',                      10);


-- 4.6 services
INSERT INTO services (service_id, service_name, category_id, description) VALUES
(1,  'Predictive Model Development',   1,  'Build a model that predicts future outcomes'),
(2,  'Neural Network Design',          2,  'Design and train a custom deep learning model'),
(3,  'Sentiment Analysis',             3,  'Find positive / negative opinions in text'),
(4,  'Text Summarization',             3,  'Automatically summarise long documents'),
(5,  'Image Classification',           4,  'Classify images into categories'),
(6,  'Object Detection System',        4,  'Detect and count objects in images or video'),
(7,  'Custom LLM Application',         5,  'Build an app powered by a large language model'),
(8,  'AI Image Generation',            5,  'Generate product or marketing images with AI'),
(9,  'Business Dashboard',             6,  'Interactive dashboard for business data'),
(10, 'Data Cleaning & EDA',            6,  'Clean data and explore it with charts'),
(11, 'Voice Assistant',                7,  'Voice controlled assistant or commands'),
(12, 'Product Recommendation Engine',  8,  'Recommend products to customers'),
(13, 'Model Deployment',               9,  'Put a trained model into production'),
(14, 'Customer Support Chatbot',       10, 'Chatbot that answers customer questions');


-- 4.7 freelancer skills
INSERT INTO freelancer_skills (freelancer_id, skill_id, skill_level) VALUES
(1, 1, 'Expert'), (1, 2, 'Expert'), (1, 12, 'Intermediate'),
(2, 1, 'Expert'), (2, 5, 'Expert'), (2, 6, 'Expert'),
(3, 1, 'Intermediate'), (3, 7, 'Expert'), (3, 8, 'Expert'),
(4, 11, 'Expert'), (4, 12, 'Expert'),
(5, 3, 'Expert'), (5, 4, 'Expert'), (5, 7, 'Intermediate'),
(6, 9, 'Expert'), (6, 10, 'Expert'), (6, 1, 'Intermediate'),
(7, 14, 'Expert'), (7, 1, 'Intermediate'),
(8, 15, 'Expert'), (8, 5, 'Intermediate'),
(9, 1, 'Expert'), (9, 2, 'Expert'), (9, 12, 'Expert'),
(10, 9, 'Intermediate'), (10, 11, 'Beginner'),
(11, 13, 'Expert'), (11, 1, 'Intermediate'),
(12, 1, 'Expert'), (12, 2, 'Intermediate');


-- 4.8 freelancer services (price in LKR)
INSERT INTO freelancer_services (freelancer_id, service_id, price) VALUES
(1, 1, 360000.00),
(2, 3, 270000.00),  (2, 4, 300000.00),
(3, 5, 330000.00), (3, 6, 540000.00),
(4, 9, 180000.00),  (4, 10, 120000.00),
(5, 2, 750000.00), (5, 5, 450000.00),
(6, 7, 480000.00), (6, 8, 150000.00),
(7, 13, 270000.00),
(8, 14, 240000.00),
(9, 1, 450000.00), (9, 10, 150000.00),
(11, 11, 255000.00),
(12, 12, 390000.00);


-- 4.9 projects (budget in LKR)
INSERT INTO projects (project_id, client_id, category_id, title, description, budget, deadline, posted_date) VALUES
(1,  1,  1, 'Customer Churn Prediction Model',          'Predict which loyalty card customers are likely to stop shopping with us.',            450000.00, '2026-06-30', '2026-05-20 09:00:00'),
(2,  2,  4, 'Warehouse Package Detection',               'Detect and count packages on conveyor belts using CCTV video.',                        660000.00, '2026-07-25', '2026-06-01 09:00:00'),
(3,  3,  3, 'Patient Feedback Sentiment Analysis',       'Analyse patient feedback forms and group them as positive, neutral or negative.',      360000.00, '2026-07-20', '2026-06-18 09:00:00'),
(4,  4,  6, 'Tea Export Sales Dashboard',                'Power BI dashboard showing monthly tea export sales by country.',                      240000.00,  '2026-07-25', '2026-06-28 09:00:00'),
(5,  5,  1, 'Loan Default Risk Scoring',                 'Score loan applicants by their risk of default using past loan data.',                 750000.00, '2026-09-10', '2026-07-15 09:00:00'),
(6,  6,  10, 'Student Support Chatbot',                  'Chatbot that answers student questions about courses and fees.',                       300000.00, '2026-08-30', '2026-08-01 09:00:00'),
(7,  7,  4, 'Crop Disease Detection from Leaf Images',   'Mobile-friendly model that detects paddy leaf diseases from photos.',                  540000.00, '2026-12-15', '2026-09-01 09:00:00'),
(8,  8,  8, 'Tour Package Recommendation Engine',        'Recommend tour packages to website visitors based on their interests.',                420000.00, '2026-12-01', '2026-09-20 09:00:00'),
(9,  9,  5, 'Financial Report Summarizer with LLM',      'Summarise quarterly financial reports into one page using an LLM.',                    600000.00, '2026-12-20', '2026-09-28 09:00:00'),
(10, 10, 2, 'X-Ray Image Classification',                'Deep learning model to flag chest X-rays that need urgent review.',                    900000.00, '2027-01-31', '2026-10-25 09:00:00'),
(11, 11, 7, 'Sinhala Voice Command Recognition',         'Recognise 20 simple Sinhala voice commands for a smart home app.',                     270000.00,  '2027-01-15', '2026-11-01 09:00:00'),
(12, 12, 5, 'AI Product Image Generator for Online Store','Generate clean product photos with AI for an online clothing store.',                  210000.00,  '2026-09-10', '2026-08-20 09:00:00'),
(13, 1,  9, 'Deploy ML Models with Docker on AWS',       'Containerise our churn model and deploy it with monitoring.',                          330000.00, '2027-01-20', '2026-11-10 09:00:00'),
(14, 3,  6, 'Hospital Bed Occupancy Forecast',           'Forecast daily bed occupancy for the next 30 days.',                                   390000.00, '2027-02-10', '2026-11-14 09:00:00'),
(15, 5,  3, 'Fraud Alert Email Classifier',              'Classify incoming customer emails that report possible fraud.',                        480000.00, '2027-02-15', '2026-11-18 09:00:00'),
(16, 2,  10, 'WhatsApp Delivery Tracking Bot',           'Chatbot that tells customers where their delivery is.',                                285000.00,  '2027-01-31', '2026-11-20 09:00:00');


-- 4.10 skills needed by each project
INSERT INTO project_skills (project_id, skill_id) VALUES
(1, 1), (1, 2),
(2, 7), (2, 8),
(3, 5), (3, 6),
(4, 11), (4, 12),
(5, 1), (5, 2),
(6, 15),
(7, 3), (7, 7),
(8, 1), (8, 2),
(9, 9), (9, 10),
(10, 3), (10, 4),
(11, 13),
(12, 9),
(13, 14),
(14, 1), (14, 12),
(15, 5), (15, 6),
(16, 15);


-- 4.11 project requirements
INSERT INTO project_requirements (project_id, requirement_text, priority) VALUES
(1,  'Model accuracy must be at least 85%',                  'High'),
(1,  'Provide a short report explaining the main factors',   'Medium'),
(2,  'Must work on 1080p CCTV footage',                      'High'),
(2,  'Count accuracy above 95%',                             'High'),
(3,  'Support English and Sinhala feedback',                 'High'),
(4,  'Dashboard must refresh from Excel files',              'Medium'),
(5,  'Model must be explainable to bank auditors',           'High'),
(6,  'Bot must hand over to a human when it cannot answer',  'Medium'),
(7,  'Model size under 50 MB to run on phones',              'High'),
(8,  'Recommendations must update every night',              'Low'),
(9,  'Summary must not exceed one A4 page',                  'Medium'),
(10, 'Sensitivity must be above 90%',                        'High'),
(10, 'Patient data must stay on hospital servers',           'High'),
(11, 'Works offline on Android',                             'Medium'),
(12, 'White background, 1080x1080 images',                   'Low'),
(13, 'Use Docker and AWS free tier where possible',          'Medium'),
(14, 'Daily forecast with weekly summary',                   'Medium'),
(15, 'False positive rate below 5%',                         'High'),
(16, 'Integrate with WhatsApp Business API',                 'High');


-- 4.12 proposals
INSERT INTO proposals (proposal_id, project_id, freelancer_id, bid_amount, delivery_days, cover_letter, submitted_at) VALUES
(1,  1,  1,  435000.00, 14, 'I have built churn models for two retail companies.',               '2026-05-22 10:00:00'),
(2,  1,  9,  450000.00, 20, 'Experienced in customer analytics and forecasting.',                '2026-05-23 10:00:00'),
(3,  2,  3,  630000.00, 25, 'I can train a YOLO model on your CCTV footage.',                    '2026-06-04 10:00:00'),
(4,  2,  5,  660000.00, 30, 'Deep learning expert with industrial vision projects.',             '2026-06-05 10:00:00'),
(5,  3,  2,  345000.00, 15, 'NLP specialist, I have worked with Sinhala text before.',           '2026-06-20 10:00:00'),
(6,  3,  8,  360000.00, 18, 'I can build a sentiment model and a small dashboard.',              '2026-06-21 10:00:00'),
(7,  4,  4,  234000.00,  10, 'Power BI expert, sample dashboards available.',                     '2026-06-30 10:00:00'),
(8,  4,  9,  240000.00,  12, 'I can build the dashboard and add forecasting.',                    '2026-07-01 10:00:00'),
(9,  5,  9,  720000.00, 30, 'Built credit risk models for a finance company.',                   '2026-07-18 10:00:00'),
(10, 5,  1,  735000.00, 28, 'I can build an explainable model using SHAP values.',               '2026-07-19 10:00:00'),
(11, 6,  8,  285000.00,  14, 'Rasa chatbot developer with education sector experience.',          '2026-08-03 10:00:00'),
(12, 7,  5,  525000.00, 30, 'I will use a lightweight CNN that runs on phones.',                 '2026-09-05 10:00:00'),
(13, 7,  3,  540000.00, 35, 'Computer vision engineer, I can collect extra leaf images.',        '2026-09-06 10:00:00'),
(14, 8,  12, 405000.00, 21, 'Recommender systems are my main area.',                             '2026-09-24 10:00:00'),
(15, 9,  6,  570000.00, 25, 'I build LLM apps with LangChain every week.',                       '2026-10-02 10:00:00'),
(16, 9,  2,  585000.00, 20, 'NLP specialist, summarisation is one of my services.',              '2026-10-03 10:00:00'),
(17, 10, 3,  855000.00, 40, 'I have worked on medical image classification.',                    '2026-10-28 10:00:00'),
(18, 10, 5,  885000.00, 45, 'Deep learning researcher, published work on X-ray models.',         '2026-10-29 10:00:00'),
(19, 11, 11, 264000.00,  20, 'I built a Sinhala speech model for my final year project.',         '2026-11-05 10:00:00'),
(20, 12, 6,  204000.00,  7,  'I can generate 100 product images in a week.',                      '2026-08-22 10:00:00'),
(21, 13, 7,  315000.00, 10, 'MLOps engineer, Docker and AWS certified.',                         '2026-11-12 10:00:00'),
(22, 13, 10, 330000.00, 14, 'I can plan and set up the full deployment.',                        '2026-11-13 10:00:00'),
(23, 14, 4,  375000.00, 18, 'I can build the forecast and a dashboard to show it.',              '2026-11-16 10:00:00'),
(24, 14, 9,  390000.00, 15, 'Time-series forecasting is one of my strengths.',                   '2026-11-17 10:00:00'),
(25, 15, 2,  465000.00, 20, 'I will fine-tune a transformer model for your emails.',             '2026-11-20 10:00:00'),
(26, 15, 1,  480000.00, 22, 'Experienced with text classification using scikit-learn.',          '2026-11-21 10:00:00'),
(27, 16, 8,  270000.00,  12, 'I have built WhatsApp bots for two delivery companies.',            '2026-11-22 10:00:00'),
(28, 16, 10, 285000.00,  10, 'I can design the bot flow and integration plan.',                   '2026-11-23 10:00:00');


-- 4.13 assignments (Trigger 1 runs here and sets project and proposal statuses)
INSERT INTO assignments (assignment_id, project_id, freelancer_id, proposal_id, agreed_amount, start_date, end_date, status) VALUES
(1,  1,  1,  1,  435000.00, '2026-06-05', '2026-06-25', 'Completed'),
(2,  2,  3,  3,  630000.00, '2026-06-15', '2026-07-20', 'Completed'),
(3,  3,  2,  5,  345000.00, '2026-07-01', '2026-07-18', 'Completed'),
(4,  4,  4,  7,  234000.00,  '2026-07-10', '2026-07-22', 'Completed'),
(5,  5,  9,  9,  720000.00, '2026-08-01', '2026-09-05', 'Completed'),
(6,  6,  8,  11, 285000.00,  '2026-08-12', '2026-08-28', 'Completed'),
(7,  7,  5,  12, 525000.00, '2026-09-15', NULL,         'Active'),
(8,  8,  12, 14, 405000.00, '2026-10-01', NULL,         'Active'),
(9,  9,  6,  15, 570000.00, '2026-10-10', NULL,         'Active'),
(10, 10, 3,  17, 855000.00, '2026-11-10', NULL,         'Active'),
(11, 11, 11, 19, 264000.00,  '2026-11-15', NULL,         'Active'),
(12, 12, 6,  20, 204000.00,  '2026-09-01', '2026-09-09', 'Completed');


-- Move older projects on from 'Assigned' to their real status
UPDATE projects SET status = 'Completed'   WHERE project_id IN (1, 2, 3, 4, 5, 6, 12);
UPDATE projects SET status = 'In Progress' WHERE project_id IN (7, 8, 9);


-- 4.14 payments (Trigger 2 runs here and updates amount_paid and payment_status)
INSERT INTO payments (payment_id, assignment_id, amount, payment_method, payment_status, payment_date) VALUES
(1,  1,  217500.00,  'Bank Transfer', 'Completed', '2026-06-12 14:00:00'),
(2,  1,  217500.00,  'Bank Transfer', 'Completed', '2026-06-26 14:00:00'),
(3,  2,  315000.00, 'Credit Card',   'Completed', '2026-06-20 14:00:00'),
(4,  2,  315000.00, 'Credit Card',   'Completed', '2026-07-21 14:00:00'),
(5,  3,  345000.00, 'PayPal',        'Completed', '2026-07-19 14:00:00'),
(6,  4,  234000.00,  'Bank Transfer', 'Completed', '2026-07-23 14:00:00'),
(7,  5,  360000.00, 'Bank Transfer', 'Completed', '2026-08-05 14:00:00'),
(8,  5,  360000.00, 'Bank Transfer', 'Completed', '2026-09-06 14:00:00'),
(9,  6,  285000.00,  'Credit Card',   'Completed', '2026-08-29 14:00:00'),
(10, 12, 204000.00,  'PayPal',        'Completed', '2026-09-10 14:00:00'),
(11, 7,  262500.00,  'Credit Card',   'Completed', '2026-09-20 14:00:00'),
(12, 8,  150000.00,  'PayPal',        'Completed', '2026-10-05 14:00:00'),
(13, 9,  285000.00,  'Bank Transfer', 'Completed', '2026-10-15 14:00:00'),
(14, 9,  90000.00,  'Credit Card',   'Failed',    '2026-11-12 14:00:00'),
(15, 10, 300000.00, 'Credit Card',   'Completed', '2026-11-18 14:00:00');


-- 4.15 reviews
INSERT INTO reviews (assignment_id, reviewer_id, reviewee_id, rating, comment, review_date) VALUES
(1,  16, 4,  5, 'Excellent model and clear explanation of results.',   '2026-06-27 10:00:00'),
(1,  4,  16, 5, 'Very clear requirements and quick payments.',         '2026-06-27 12:00:00'),
(2,  17, 6,  4, 'Good work, delivered a few days late.',               '2026-07-22 10:00:00'),
(2,  6,  17, 5, 'Great client, provided good sample videos.',          '2026-07-22 12:00:00'),
(3,  18, 5,  5, 'Handled Sinhala text very well.',                     '2026-07-20 10:00:00'),
(3,  5,  18, 4, 'Helpful team, some delays in sharing data.',          '2026-07-20 12:00:00'),
(4,  19, 7,  4, 'Nice dashboard, easy to use.',                        '2026-07-24 10:00:00'),
(4,  7,  19, 4, 'Good communication.',                                 '2026-07-24 12:00:00'),
(5,  20, 12, 5, 'Very professional and the model is explainable.',     '2026-09-07 10:00:00'),
(5,  12, 20, 5, 'Excellent client to work with.',                      '2026-09-07 12:00:00'),
(6,  21, 11, 3, 'Chatbot works but needed several fixes.',             '2026-08-30 10:00:00'),
(6,  11, 21, 4, 'Requirements changed a few times but fair client.',   '2026-08-30 12:00:00'),
(12, 27, 9,  5, 'Amazing product images, very fast.',                  '2026-09-11 10:00:00');


-- 4.16 complaints and disputes
INSERT INTO complaints (user_id, project_id, subject, description, status, admin_response, created_at) VALUES
(17, 2,    'Late delivery',               'The final model was delivered 5 days after the agreed date.',     'Resolved', 'Freelancer warned. Client offered a discount on next project.', '2026-07-21 09:00:00'),
(11, 6,    'Requirement changes',         'Client changed the requirements three times without extra pay.',  'Resolved', 'Discussed with both parties, extra work was paid.',              '2026-08-25 09:00:00'),
(21, 6,    'Chatbot bugs',                'Chatbot gave wrong fee information to students.',                 'Resolved', 'Freelancer fixed the issues within 3 days.',                     '2026-08-29 09:00:00'),
(9,  9,    'Payment failed',              'My second payment failed and I have not been paid yet.',          'Open',     NULL,                                                            '2026-11-13 09:00:00'),
(22, 7,    'Progress update needed',      'No progress update has been shared for two weeks.',               'Open',     NULL,                                                            '2026-11-05 09:00:00'),
(23, 8,    'Data privacy question',       'Need confirmation that customer data will not be shared.',        'Resolved', 'Freelancer signed an NDA through the platform.',                 '2026-10-08 09:00:00'),
(8,  NULL, 'Profile not visible',         'My profile does not appear in skill search results.',             'Resolved', 'Skills were missing on the profile. Fixed.',                     '2026-09-02 09:00:00'),
(26, 11,   'Unable to upload audio files','Audio files larger than 10MB cannot be shared.',                  'Open',     NULL,                                                            '2026-11-18 09:00:00'),
(13, NULL, 'Spam proposals',              'Another user is copying my proposal text.',                       'Open',     NULL,                                                            '2026-11-21 09:00:00'),
(25, 10,   'Contract terms',              'Need to add a confidentiality clause to the assignment.',         'Open',     NULL,                                                            '2026-11-12 09:00:00');


-- =====================================================================
-- Section 5: User Defined Functions
-- =====================================================================

-- Function 1: the 10% service fee Poch AI keeps from a payment
DELIMITER $$

CREATE FUNCTION fn_platform_fee(p_amount DECIMAL(10,2))
RETURNS DECIMAL(10,2)
DETERMINISTIC
BEGIN
    RETURN ROUND(p_amount * 0.10, 2);
END$$

-- Function 2: average star rating a user has received (0 if no reviews yet)
CREATE FUNCTION fn_user_rating(p_user_id INT)
RETURNS DECIMAL(3,2)
READS SQL DATA
BEGIN
    DECLARE v_rating DECIMAL(3,2);

    SELECT IFNULL(AVG(rating), 0) INTO v_rating
    FROM reviews
    WHERE reviewee_id = p_user_id;

    RETURN v_rating;
END$$

-- Function 3: how many assigned projects a user shares with another user.
--   The admin page uses this: a client or freelancer with a shared project cannot be removed.
CREATE FUNCTION fn_shared_project_count(p_user_id INT)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_count INT;

    SELECT COUNT(*) INTO v_count
    FROM assignments a
    JOIN projects p    ON a.project_id = p.project_id
    JOIN clients c     ON p.client_id = c.client_id
    JOIN freelancers f ON a.freelancer_id = f.freelancer_id
    WHERE c.user_id = p_user_id
       OR f.user_id = p_user_id;

    RETURN v_count;
END$$

DELIMITER ;


-- =====================================================================
-- Section 6: Views
-- =====================================================================

-- View 1: freelancer project summary (projects, completed, money received, rating)
CREATE VIEW vw_freelancer_summary AS
SELECT f.freelancer_id,
       u.user_id,
       u.full_name,
       f.title,
       COUNT(a.assignment_id) AS total_projects,
       IFNULL(SUM(CASE WHEN a.status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed_projects,
       IFNULL(SUM(a.amount_paid), 0) AS total_received,
       fn_user_rating(u.user_id) AS avg_rating
FROM freelancers f
JOIN users u ON f.user_id = u.user_id
LEFT JOIN assignments a ON a.freelancer_id = f.freelancer_id
GROUP BY f.freelancer_id, u.user_id, u.full_name, f.title;

-- View 2: client project summary (open, active and completed projects, total spent)
CREATE VIEW vw_client_summary AS
SELECT c.client_id,
       u.user_id,
       u.full_name,
       IFNULL(c.company_name, 'Individual') AS company_name,
       COUNT(p.project_id) AS total_projects,
       IFNULL(SUM(CASE WHEN p.status = 'Open' THEN 1 ELSE 0 END), 0) AS open_projects,
       IFNULL(SUM(CASE WHEN p.status IN ('Assigned','In Progress') THEN 1 ELSE 0 END), 0) AS active_projects,
       IFNULL(SUM(CASE WHEN p.status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed_projects,
       IFNULL(SUM(a.amount_paid), 0) AS total_spent
FROM clients c
JOIN users u ON c.user_id = u.user_id
LEFT JOIN projects p ON p.client_id = c.client_id
LEFT JOIN assignments a ON a.project_id = p.project_id
GROUP BY c.client_id, u.user_id, u.full_name, c.company_name;

-- View 3: project payment summary (agreed, paid, outstanding and platform fee)
CREATE VIEW vw_project_payment_summary AS
SELECT a.assignment_id,
       p.project_id,
       p.title,
       p.client_id,
       a.freelancer_id,
       cu.full_name AS client_name,
       fu.full_name AS freelancer_name,
       a.agreed_amount,
       a.amount_paid,
       (a.agreed_amount - a.amount_paid) AS outstanding,
       a.payment_status,
       fn_platform_fee(a.amount_paid) AS platform_fee,
       p.status AS project_status
FROM assignments a
JOIN projects p    ON a.project_id = p.project_id
JOIN clients c     ON p.client_id = c.client_id
JOIN users cu      ON c.user_id = cu.user_id
JOIN freelancers f ON a.freelancer_id = f.freelancer_id
JOIN users fu      ON f.user_id = fu.user_id;

-- View 4: AI category report (projects, budget and money paid per category)
CREATE VIEW vw_category_report AS
SELECT cat.category_id,
       cat.category_name,
       COUNT(p.project_id) AS total_projects,
       IFNULL(SUM(CASE WHEN p.status = 'Open' THEN 1 ELSE 0 END), 0) AS open_projects,
       IFNULL(SUM(CASE WHEN p.status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed_projects,
       IFNULL(SUM(p.budget), 0) AS total_budget,
       IFNULL(SUM(a.amount_paid), 0) AS total_paid
FROM ai_categories cat
LEFT JOIN projects p    ON p.category_id = cat.category_id
LEFT JOIN assignments a ON a.project_id = p.project_id
GROUP BY cat.category_id, cat.category_name;


-- =====================================================================
-- Section 7: Stored Procedures
-- =====================================================================

-- Procedure 1: register a new project after checking the budget and deadline
DELIMITER $$

CREATE PROCEDURE sp_create_project(
    IN p_client_id   INT,
    IN p_category_id INT,
    IN p_title       VARCHAR(150),
    IN p_description TEXT,
    IN p_budget      DECIMAL(10,2),
    IN p_deadline    DATE
)
BEGIN
    IF p_budget <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Budget must be greater than zero';
    END IF;

    IF p_deadline <= CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Deadline must be a future date';
    END IF;

    INSERT INTO projects (client_id, category_id, title, description, budget, deadline)
    VALUES (p_client_id, p_category_id, p_title, p_description, p_budget, p_deadline);

    SELECT LAST_INSERT_ID() AS new_project_id;
END$$

-- Procedure 2: monthly payment and revenue report between two dates
CREATE PROCEDURE sp_revenue_report(
    IN p_start_date DATE,
    IN p_end_date   DATE
)
BEGIN
    SELECT DATE_FORMAT(payment_date, '%Y-%m') AS pay_month,
           COUNT(*) AS number_of_payments,
           SUM(amount) AS total_paid,
           fn_platform_fee(SUM(amount)) AS platform_revenue
    FROM payments
    WHERE payment_status = 'Completed'
      AND DATE(payment_date) BETWEEN p_start_date AND p_end_date
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY pay_month;
END$$

-- Procedure 3: find active freelancers who have a given skill, best rated first
CREATE PROCEDURE sp_find_freelancers_by_skill(
    IN p_skill_id INT
)
BEGIN
    SELECT f.freelancer_id,
           u.full_name,
           f.title,
           f.hourly_rate,
           f.experience_years,
           fs.skill_level,
           fn_user_rating(u.user_id) AS rating
    FROM freelancer_skills fs
    JOIN freelancers f ON fs.freelancer_id = f.freelancer_id
    JOIN users u       ON f.user_id = u.user_id
    WHERE fs.skill_id = p_skill_id
      AND u.status = 'Active'
    ORDER BY rating DESC, f.experience_years DESC;
END$$

DELIMITER ;


-- =====================================================================
-- Section 8: Login History (security log the admin can view)
-- =====================================================================

-- Every login attempt is saved by login.php, both successful and failed.
-- user_id is NULL when someone types an email that does not exist.
CREATE TABLE login_history (
    log_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NULL,
    email_entered  VARCHAR(100) NOT NULL,
    status         ENUM('Success','Failed') NOT NULL,
    ip_address     VARCHAR(45),
    login_time     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);


-- Sample login attempts
INSERT INTO login_history (user_id, email_entered, status, ip_address, login_time) VALUES
(1,    'admin@poch.lk',        'Success', '192.168.1.10', '2026-11-20 08:45:12'),
(2,    'nimal@poch.lk',        'Success', '192.168.1.22', '2026-11-20 09:02:40'),
(16,   'ruwan@lankamart.lk',   'Success', '112.134.45.18', '2026-11-20 10:15:03'),
(4,    'kasunj@sltnet.lk',     'Failed',  '175.157.32.9',  '2026-11-21 11:20:55'),
(4,    'kasunj@sltnet.lk',     'Success', '175.157.32.9',  '2026-11-21 11:21:30'),
(NULL, 'hacker@test.com',      'Failed',  '45.83.64.120',  '2026-11-21 23:48:02'),
(18,   'anjali@healthplus.lk', 'Success', '112.135.10.77', '2026-11-22 14:05:19'),
(9,    'sandunih@sltnet.lk',   'Success', '175.157.88.41', '2026-11-23 16:40:08'),
(3,    'shalini@poch.lk',      'Success', '192.168.1.23', '2026-11-24 09:10:44'),
(26,   'sahank@sltnet.lk',     'Failed',  '112.134.99.5',  '2026-11-24 19:30:27'),
(26,   'sahank@sltnet.lk',     'Success', '112.134.99.5',  '2026-11-24 19:31:02'),
(1,    'admin@poch.lk',        'Success', '192.168.1.10', '2026-11-25 08:30:15');
