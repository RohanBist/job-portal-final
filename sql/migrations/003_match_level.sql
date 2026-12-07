USE job_portal_final;

ALTER TABLE prediction_log
  ADD COLUMN IF NOT EXISTS match_level ENUM('High','Medium','Low') NULL,
  ADD COLUMN IF NOT EXISTS top_predictions TEXT NULL;

ALTER TABLE applications
  ADD COLUMN IF NOT EXISTS match_level ENUM('High','Medium','Low') NULL,
  ADD COLUMN IF NOT EXISTS top_predictions TEXT NULL;