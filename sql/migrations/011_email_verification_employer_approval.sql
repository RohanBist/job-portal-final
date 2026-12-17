ALTER TABLE users
  ADD COLUMN email_verified_at DATETIME NULL,
  ADD COLUMN verification_token_hash CHAR(64) NULL,
  ADD COLUMN verification_expires_at DATETIME NULL,
  ADD COLUMN verification_sent_at DATETIME NULL,
  ADD COLUMN employer_status ENUM('Pending','Approved','Rejected') NULL,
  ADD COLUMN rejection_reason VARCHAR(255) NULL,
  ADD UNIQUE KEY uq_verification_token (verification_token_hash);

-- Existing accounts keep working: treat them as verified, and existing employers as approved
UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL;
UPDATE users SET employer_status = 'Approved' WHERE user_type = 'employer';