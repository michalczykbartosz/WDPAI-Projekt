-- Zawodnicy-goście: organizator dopisuje do turnieju osobę bez konta (np. zapis na miejscu).
-- Gość ma wiersz w users bez e-maila i hasła, więc nie może się zalogować.
-- Dla istniejącej bazy (nowa baza ma te zmiany od razu z init.sql). Uruchomienie:
--   docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_12_06_add_guest_players.sql
BEGIN;

ALTER TABLE users ALTER COLUMN email DROP NOT NULL;
ALTER TABLE users ALTER COLUMN password_hash DROP NOT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_guest BOOLEAN NOT NULL DEFAULT false;
ALTER TABLE users ADD CONSTRAINT users_account_or_guest
    CHECK (is_guest OR (email IS NOT NULL AND password_hash IS NOT NULL));

COMMIT;
