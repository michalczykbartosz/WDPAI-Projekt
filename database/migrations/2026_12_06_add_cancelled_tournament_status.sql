-- Odwołanie turnieju przez organizatora: nowy status i opcjonalny powód widoczny na stronie turnieju.
-- Dla istniejącej bazy (nowa baza ma te zmiany od razu z init.sql). Uruchomienie:
--   docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_12_06_add_cancelled_tournament_status.sql
ALTER TYPE tournament_status ADD VALUE IF NOT EXISTS 'cancelled';
ALTER TABLE tournaments ADD COLUMN IF NOT EXISTS cancellation_reason VARCHAR(300);
