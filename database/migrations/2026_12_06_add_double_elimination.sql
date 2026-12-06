-- System rozgrywek do dwóch porażek (double elimination): drabinka przegranych i wielki finał.
-- Dla istniejącej bazy (nowa baza ma te zmiany od razu z init.sql). Uruchomienie:
--   docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_12_06_add_double_elimination.sql
BEGIN;

CREATE TYPE bracket_format AS ENUM ('single_elimination', 'double_elimination');
CREATE TYPE match_bracket AS ENUM ('winners', 'losers', 'grand_final');

ALTER TABLE tournaments ADD COLUMN bracket_format bracket_format NOT NULL DEFAULT 'single_elimination';

ALTER TABLE matches ADD COLUMN bracket match_bracket NOT NULL DEFAULT 'winners';
ALTER TABLE matches ADD COLUMN bye_slot SMALLINT;
ALTER TABLE matches ADD CONSTRAINT matches_bye_slot_valid CHECK (bye_slot IS NULL OR bye_slot IN (1, 2));

-- Ta sama runda i pozycja może teraz wystąpić w drabince wygranych i przegranych
ALTER TABLE matches DROP CONSTRAINT matches_slot_unique;
ALTER TABLE matches ADD CONSTRAINT matches_slot_unique UNIQUE (tournament_id, bracket, round, position);

CREATE OR REPLACE VIEW v_leaderboard AS
WITH player_matches AS (
    SELECT m.tournament_id, p.user_id, m.winner_id = p.user_id AS won
    FROM matches m
    CROSS JOIN LATERAL (VALUES (m.player1_id), (m.player2_id)) AS p (user_id)
    WHERE m.status = 'finished'
      AND NOT m.walkover
      AND m.player1_id IS NOT NULL
      AND m.player2_id IS NOT NULL
),
match_totals AS (
    SELECT user_id,
           count(*) AS matches_played,
           count(*) FILTER (WHERE won) AS wins,
           count(DISTINCT tournament_id) AS tournaments_played
    FROM player_matches
    GROUP BY user_id
),
stat_totals AS (
    SELECT user_id,
           round(avg(three_dart_average), 2) AS three_dart_average,
           sum(count_180s) AS total_180s,
           max(highest_checkout) AS best_checkout
    FROM match_statistics
    GROUP BY user_id
),
finals AS (
    SELECT DISTINCT ON (m.tournament_id) m.tournament_id, m.winner_id
    FROM matches m
    JOIN tournaments t ON t.id = m.tournament_id
    WHERE t.status = 'finished' AND m.status = 'finished'
    -- Ostatni mecz turnieju: wielki finał (do dwóch porażek) albo ostatnia runda drabinki
    ORDER BY m.tournament_id, m.bracket = 'grand_final' DESC, m.round DESC
),
titles AS (
    SELECT winner_id AS user_id, count(*) AS tournaments_won
    FROM finals
    GROUP BY winner_id
),
totals AS (
    SELECT pp.user_id,
           pp.display_name,
           pp.avatar_path,
           coalesce(mt.tournaments_played, 0) AS tournaments_played,
           coalesce(mt.matches_played, 0) AS matches_played,
           coalesce(mt.wins, 0) AS wins,
           coalesce(mt.matches_played, 0) - coalesce(mt.wins, 0) AS losses,
           coalesce(round(100.0 * mt.wins / nullif(mt.matches_played, 0), 1), 0) AS win_rate,
           st.three_dart_average,
           coalesce(st.total_180s, 0) AS total_180s,
           st.best_checkout,
           coalesce(ti.tournaments_won, 0) AS tournaments_won,
           coalesce(mt.wins, 0) * 10 + coalesce(ti.tournaments_won, 0) * 25 AS points
    FROM player_profiles pp
    JOIN users u ON u.id = pp.user_id AND u.role = 'PLAYER'
    LEFT JOIN match_totals mt ON mt.user_id = pp.user_id
    LEFT JOIN stat_totals st ON st.user_id = pp.user_id
    LEFT JOIN titles ti ON ti.user_id = pp.user_id
)
SELECT rank() OVER (ORDER BY points DESC, wins DESC, three_dart_average DESC NULLS LAST) AS rank,
       totals.*
FROM totals;

COMMIT;
