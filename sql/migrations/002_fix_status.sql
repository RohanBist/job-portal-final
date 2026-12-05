USE job_portal_final;

-- Allow the status the code already uses
ALTER TABLE applications
  MODIFY status ENUM('Pending','Approved','Declined','Interview Scheduled')
  NOT NULL DEFAULT 'Pending';

-- Repair rows that were saved as '' (they have interviews)
UPDATE applications
SET status = 'Interview Scheduled'
WHERE status = '' AND id IN (SELECT application_id FROM interviews);