-- 004_job_match.sql
-- Category match flag: compares the model's predicted resume category
-- with the category of the job being applied to.
-- Run in phpMyAdmin on database job_portal_final.

-- 1) Mapping: model category -> portal category (name must equal job_categories.name)
CREATE TABLE IF NOT EXISTS category_map (
  model_category  VARCHAR(50) NOT NULL PRIMARY KEY,
  portal_category VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO category_map (model_category, portal_category) VALUES
  ('INFORMATION-TECHNOLOGY', 'IT & Software'),
  ('ACCOUNTANT',             'Accounting & Finance'),
  ('BANKING',                'Accounting & Finance'),
  ('FINANCE',                'Accounting & Finance'),
  ('DIGITAL-MEDIA',          'Marketing'),
  ('PUBLIC-RELATIONS',       'Marketing'),
  ('SALES',                  'Marketing'),
  ('BUSINESS-DEVELOPMENT',   'Marketing'),
  ('DESIGNER',               'Design'),
  ('ARTS',                   'Design'),
  ('APPAREL',                'Design'),
  ('ENGINEERING',            'Engineering'),
  ('AUTOMOBILE',             'Engineering'),
  ('CONSTRUCTION',           'Engineering'),
  ('AVIATION',               'Engineering'),
  ('HEALTHCARE',             'Healthcare'),
  ('FITNESS',                'Healthcare'),
  ('TEACHER',                'Education'),
  ('BPO',                    'Customer Service')
ON DUPLICATE KEY UPDATE portal_category = VALUES(portal_category);
-- Intentionally unmapped (shown as "Not comparable"):
-- ADVOCATE, CHEF, CONSULTANT, HR, AGRICULTURE

-- 2) Store the flag (quick copy on applications, audit copy on prediction_log)
ALTER TABLE applications
  ADD COLUMN job_match ENUM('Match','Different','Not comparable') NULL AFTER match_level;

ALTER TABLE prediction_log
  ADD COLUMN job_match ENUM('Match','Different','Not comparable') NULL AFTER match_level;

-- 3) Backfill existing rows
UPDATE applications a
JOIN jobs j            ON j.id = a.job_id
JOIN job_categories jc ON jc.id = j.category_id
LEFT JOIN category_map m ON m.model_category = a.predicted_category
SET a.job_match = CASE
    WHEN a.match_level = 'Low' OR m.portal_category IS NULL THEN 'Not comparable'
    WHEN m.portal_category = jc.name THEN 'Match'
    ELSE 'Different'
  END
WHERE a.predicted_category IS NOT NULL;

UPDATE prediction_log p
JOIN applications a ON a.id = p.application_id
SET p.job_match = a.job_match
WHERE a.job_match IS NOT NULL;