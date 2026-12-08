-- 005_companies.sql
-- Builds on the EXISTING companies table (id, user_id, company_name, description,
-- industry, location, website, logo, created_at). Nothing is dropped or recreated.
USE job_portal_final;

-- 1) Poster type: organisations appear in the company directory, individuals
--    (e.g. freelance posters) do not.
ALTER TABLE companies
  ADD COLUMN IF NOT EXISTS poster_type ENUM('company','individual') NOT NULL DEFAULT 'company' AFTER company_name;

-- 2) Starter profile for every employer that has none yet (name = username)
INSERT INTO companies (user_id, company_name)
SELECT u.id, u.username
FROM users u
LEFT JOIN companies c ON c.user_id = u.id
WHERE u.user_type = 'employer' AND c.id IS NULL;