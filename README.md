# Job Portal

A full-stack job portal for job seekers, employers, and administrators. It supports job posting and applications, employer approval, interviews and notifications, company profiles, resume classification, email verification, password resets, and an AI-powered chatbot.

## Features

### Job seekers
- Register, verify email, and log in
- Complete a profile and skills/career information
- Search and view jobs
- Apply for jobs and upload a CV
- Track applications and receive notifications
- Upload a resume for ML-based category classification

### Employers
- Register and wait for administrator approval
- Create and manage company profiles
- Post, edit, and close jobs
- Review applicants and download CVs
- Approve or decline applications
- Schedule interviews

### Administrators
- Review and manage users, employers, and applications
- Approve or reject employers
- Manage jobs and interviews
- View notification activity
- Monitor resume prediction logs and ML statistics

### Integrations
- Flask API for resume classification
- Random Forest resume category model
- PHPMailer SMTP email support
- Database-backed chatbot knowledge and history

## Screenshots

Add project screenshots to `screenshots/` using the filenames below. GitHub will display them automatically in this README.

### Home page

![Job Portal Home Page](screenshots/home-page.png)

### Job listings

![Job Listings](screenshots/job-listings.png)

### Job details

![Job Details](screenshots/job-details.png)

### Seeker dashboard

![Seeker Dashboard](screenshots/seeker-dashboard.png)

### Employer dashboard

![Employer Dashboard](screenshots/employer-dashboard.png)

### Admin dashboard

![Admin Dashboard](screenshots/admin-dashboard.png)

### Resume classification

![Resume Classification](screenshots/resume-classification.png)

## Technology stack

| Area | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript, Bootstrap/AdminLTE |
| Backend | PHP |
| Database | MySQL / MariaDB |
| ML API | Python, Flask |
| ML | scikit-learn, NLTK, joblib |
| Resume parsing | PDF and DOCX extraction |
| Email | PHPMailer with SMTP |

## Project structure

```text
admin/                  Administrator pages and layouts
assets/                 Shared CSS, JavaScript, and images
chatbot/                Chatbot API, widget, and knowledge base
configs/                Application and private local configuration
frontend/               Public and role-specific user pages
helpers/                Email, matching, notification, and profile helpers
library/                PHP framework and database helper classes
ml_service/             Flask resume classification service
screenshots/            README screenshots
sql/migrations/         Database migrations and schema updates
uploads/cvs/            Uploaded CV storage
```

## Requirements

- PHP 8.0 or newer
- PHP PDO MySQL extension
- MySQL or MariaDB
- Apache or another PHP-capable web server
- Python 3.10 or newer
- Windows, Linux, or macOS

For the ML service, install the dependencies listed in `ml_service/requirements.txt` where possible, plus:

```bash
pip install pdfplumber python-docx
```

The repository does not include the generated `.joblib` model files or uploaded CV data. Obtain the trained model artifacts and place them in `ml_service/models/` before starting the classifier.

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/RohanBist/job-portal-final.git
cd job-portal-final
```

### 2. Configure PHP

Create `configs/config.local.php` from `configs/config.local.example.php`:

```bash
cp configs/config.local.example.php configs/config.local.php
```

Update the database and mail settings:

```php
<?php

return [
    'database' => [
        'host' => 'localhost',
        'name' => 'job_portal_final',
        'username' => 'root',
        'password' => '',
    ],
    'mail' => [
        'host' => 'smtp.gmail.com',
        'port'  => 587,
        'username' => 'your-email@example.com',
        'password' => 'your-app-password',
        'from_email' => 'your-email@example.com',
        'from_name' => 'Job Portal',
    ],
];
```

Never commit `configs/config.local.php` or real email credentials.

### 3. Create the database

Create a MySQL database named `job_portal_final`. Import the project's base database dump if you have one, or create/import the base tables (`users`, `jobs`, `applications`, and related tables) first.

Then run the migrations in numeric order:

```bash
mysql -u root -p job_portal_final < sql/migrations/001_final_sem.sql
mysql -u root -p job_portal_final < sql/migrations/002_fix_status.sql
# Continue through the remaining migrations in numeric order.
```

The migration files are written for the `job_portal_final` database and may assume that the core tables already exist.

### 4. Start the web application

For XAMPP or WAMP:

1. Place the project in the web server document root.
2. XAMPP example: `C:\xampp\htdocs\job-portal-final`
3. Start Apache and MySQL.
4. Open `http://localhost/job-portal-final/main.php`.

For PHP's built-in server:

```bash
php -S localhost:8000
```

Open `http://localhost:8000/main.php`.

The application also assumes a `/job_portal_final/` base path on local hosts. Adjust `configs/configs.php` if the folder name or deployment path is different.

### 5. Start the ML service

```bash
cd ml_service
python -m venv venv

# Windows
venv\Scripts\activate

# Linux/macOS
source venv/bin/activate

pip install -r requirements.txt
pip install pdfplumber python-docx
python app.py
```

The service runs at `http://127.0.0.1:5000`. Verify it with:

```bash
curl http://127.0.0.1:5000/health
```

On Windows, `ml_service/start_ml.bat` can start the service after `ml_service/venv` exists.

## Main routes

| Page | Route |
|---|---|
| Home | `main.php?page=home` |
| Login | `main.php?page=login` |
| Registration | `main.php?page=register` |
| Job listings | `main.php?page=jobs` |
| Job details | `main.php?page=job_details&id=JOB_ID` |
| Seeker dashboard | `main.php?page=dashboard` |
| Resume classification | `main.php?page=resume_classification` |
| Employer dashboard | `main.php?page=employer-dashboard` |
| Admin area | `admin/index.php` |

## Configuration notes

- CV uploads are stored in `uploads/cvs/`.
- The ML endpoint is configured as `http://127.0.0.1:5000` in `configs/configs.php`.
- SMTP settings are loaded from `configs/config.local.php`.
- Uploaded and private files should not be committed.
- Keep PHP's upload and `post_max_size` settings large enough for CV uploads.

## Adding screenshots

1. Create PNG or JPG screenshots of the project.
2. Save them in `screenshots/` using the filenames already listed above.
3. Commit and push the images.

Example:

```text
screenshots/
├── home-page.png
├── job-listings.png
├── employer-dashboard.png
└── admin-dashboard.png
```

The existing image links in the Screenshots section will render once the corresponding files are added.
