-- Status "closed": termin zapisów minął, drabinka jeszcze nie powstała.
-- Dla istniejącej bazy (nowa baza ma ten status od razu z init.sql). Uruchomienie:
--   docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_11_27_add_closed_tournament_status.sql
ALTER TYPE tournament_status ADD VALUE IF NOT EXISTS 'closed' BEFORE 'ongoing';
