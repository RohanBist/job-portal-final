USE job_portal_final;

-- 1. Fix bad data
UPDATE users SET user_type = 'seeker' WHERE user_type = '';
-- (applications with empty status: fix after we check schedule-interview.php)

-- 2. Companies (for the company directory)
CREATE TABLE IF NOT EXISTS companies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  company_name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  industry VARCHAR(100) NULL,
  location VARCHAR(150) NULL,
  website VARCHAR(255) NULL,
  logo VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_companies_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create a company row for every existing employer
INSERT INTO companies (user_id, company_name)
SELECT id, username FROM users
WHERE user_type = 'employer'
  AND id NOT IN (SELECT user_id FROM companies);

-- 3. Jobs: deadline and vacancy limit (for auto-closing)
ALTER TABLE jobs
  ADD COLUMN IF NOT EXISTS deadline DATE NULL,
  ADD COLUMN IF NOT EXISTS vacancies INT NOT NULL DEFAULT 1,
  ADD INDEX IF NOT EXISTS idx_jobs_employer (employer_id),
  ADD INDEX IF NOT EXISTS idx_jobs_category (category_id),
  ADD INDEX IF NOT EXISTS idx_jobs_status (status);

-- 4. Applications: quick-access prediction fields
ALTER TABLE applications
  ADD COLUMN IF NOT EXISTS predicted_category VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS confidence_score DECIMAL(5,2) NULL,
  ADD COLUMN IF NOT EXISTS confirmed_category VARCHAR(100) NULL;

-- 5. Prediction log (full record of every prediction)
CREATE TABLE IF NOT EXISTS prediction_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NULL,
  user_id INT NOT NULL,
  cv_filename VARCHAR(255) NULL,
  predicted_category VARCHAR(100) NOT NULL,
  confidence_score DECIMAL(5,2) NOT NULL,
  model_name VARCHAR(100) NOT NULL,
  inference_ms INT NULL,
  confirmation_status ENUM('Pending','Confirmed','Overridden') NOT NULL DEFAULT 'Pending',
  confirmed_category VARCHAR(100) NULL,
  confirmed_by INT NULL,
  confirmed_at DATETIME NULL,
  predicted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pred_app (application_id),
  KEY idx_pred_user (user_id),
  CONSTRAINT fk_pred_app FOREIGN KEY (application_id)
    REFERENCES applications(id) ON DELETE SET NULL,
  CONSTRAINT fk_pred_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pred_by FOREIGN KEY (confirmed_by)
    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;