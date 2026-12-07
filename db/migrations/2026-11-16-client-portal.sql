ALTER TABLE users
  ADD COLUMN notifications_seen_at DATETIME DEFAULT NULL AFTER email_verified_at;
