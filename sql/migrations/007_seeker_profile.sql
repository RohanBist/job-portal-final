-- 007_seeker_profile.sql
-- Seeker profile (phone, location, headline, portfolio), skills, experience/education,
-- and a 'Withdrawn' application status.
USE job_portal_final;

CREATE TABLE IF NOT EXISTS seeker_profiles (
  user_id       INT(11)      NOT NULL PRIMARY KEY,
  full_name     VARCHAR(100) NULL,
  phone         VARCHAR(30)  NULL,
  location      VARCHAR(100) NULL,
  headline      VARCHAR(150) NULL,
  portfolio_url VARCHAR(255) NULL,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_sp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS seeker_skills (
  id       INT(11)     NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id  INT(11)     NOT NULL,
  skill    VARCHAR(50) NOT NULL,
  UNIQUE KEY uq_user_skill (user_id, skill),
  CONSTRAINT fk_ss_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS seeker_experience (
  id           INT(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id      INT(11)      NOT NULL,
  entry_type   ENUM('experience','education') NOT NULL,
  title        VARCHAR(150) NOT NULL,
  organization VARCHAR(150) NULL,
  start_date   DATE         NOT NULL,
  end_date     DATE         NULL,
  is_current   TINYINT(1)   NOT NULL DEFAULT 0,
  description  TEXT         NULL,
  KEY idx_user (user_id),
  CONSTRAINT fk_se_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Allow the 'Withdrawn' status (works whether status is currently an ENUM or a VARCHAR)
ALTER TABLE applications MODIFY status VARCHAR(30) NULL DEFAULT 'Pending';