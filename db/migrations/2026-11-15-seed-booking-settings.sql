-- Initial Google Calendar appointment schedule for the public booking page.
-- INSERT IGNORE keeps any value already saved from Admin > Website Settings.
INSERT IGNORE INTO settings (setting_key, setting_value, updated_by) VALUES
  ('booking_calendar_url', 'https://calendar.app.google/Mq8JYby2Ggjx9QKDA', NULL),
  ('booking_enabled', '1', NULL);
