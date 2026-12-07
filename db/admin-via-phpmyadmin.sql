-- Administrator account (matches setup/create-admin.php --update semantics).
-- Safe to re-run: resets password and grants admin on the same email.

INSERT INTO users (company_id, full_name, email, password_hash, auth_provider, role, company_role, email_verified_at, status) VALUES (NULL, 'Nazmus Saliheen', 'admin@nsaliheen.local', '$2y$10$ZsEsv.U2bfIHARPeAZn3Ue8FEkdmEoynWVdPHLkeweZrguLLMxRwS', 'email', 'admin', 'admin', NOW(), 'active') ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash), role = 'admin', company_id = NULL, auth_provider = 'email', email_verified_at = NOW(), status = 'active';
