-- Reset hasła: jednorazowe tokeny wysyłane e-mailem. W bazie trzymamy tylko skrót SHA-256
-- tokenu, więc wyciek tabeli nie pozwala przejąć konta.
-- Dla istniejącej bazy (nowa baza ma tę tabelę od razu z init.sql). Uruchomienie:
--   docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_12_06_add_password_reset_tokens.sql
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id    BIGINT      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash CHAR(64)    NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    used_at    TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT password_reset_tokens_hash_unique UNIQUE (token_hash),
    CONSTRAINT password_reset_tokens_hash_format CHECK (token_hash ~ '^[0-9a-f]{64}$')
);

CREATE INDEX IF NOT EXISTS password_reset_tokens_user_idx ON password_reset_tokens (user_id, created_at);
