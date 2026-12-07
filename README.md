# 🎯 DartArena

Platforma do organizacji lokalnych turniejów darta – od zapisów, przez losowanie drabinki i wpisywanie wyników, po ranking i statystyki zawodników. Projekt zaliczeniowy z przedmiotu **WDPAI**.

**Wersja online:** <!-- TODO: link do wdrożonej aplikacji -->

![Strona główna](docs/screenshots/01-strona-glowna.png)

## Spis treści

- [Problem](#problem)
- [Funkcje](#funkcje)
- [Przepływ aplikacji](#przepływ-aplikacji)
- [Zrzuty ekranu](#zrzuty-ekranu)
- [Technologie](#technologie)
- [Wymagania](#wymagania)
- [Uruchomienie lokalne](#uruchomienie-lokalne)
- [Konta demo](#konta-demo)
- [Architektura](#architektura)
- [Baza danych](#baza-danych)
- [Testy](#testy)
- [Dostępność (WCAG)](#dostępność-wcag)
- [Wdrożenie](#wdrożenie)

## Problem

Lokalne turnieje darta – w klubach, pubach czy remizach – najczęściej organizuje się „na kartce”: zapisy przez telefon albo komunikator, drabinka rozrysowana ręcznie, wyniki zapisywane w zeszycie. Gracze nie wiedzą, gdzie i kiedy odbywa się najbliższy turniej ani czy są jeszcze wolne miejsca, a organizator traci czas na liczenie zapisów, losowanie par i przepisywanie wyników. Statystyki zawodników (średnie, 180-tki, checkouty) w ogóle nie są zbierane.

DartArena zbiera to w jednym miejscu: organizator zakłada turniej w kilka minut, gracze widzą listę turniejów w okolicy i zapisują się online, osoby bez konta można dopisać na miejscu, drabinka losuje się jednym kliknięciem, a każdy wpisany wynik od razu aktualizuje drabinkę, ranking i profile zawodników.

## Funkcje

### Gracz
- rejestracja i logowanie, reset zapomnianego hasła przez link w e-mailu (jednorazowy, ważny godzinę),
- przeglądanie turniejów z filtrowaniem na żywo (status, format, wyszukiwanie po nazwie i miejscu),
- zapis na turniej bez przeładowania strony (Fetch API) i wypisanie się przed losowaniem drabinki,
- e-mail powitalny po rejestracji i powiadomienie o odwołaniu turnieju,
- wpisywanie wyników własnych meczów (legi, średnia z 3 lotek, 180-tki, najwyższy checkout),
- strona „Moje turnieje”, profil ze statystykami kariery, formą i historią meczów, własne zdjęcie profilowe,
- globalny ranking z podium.

### Organizator
- tworzenie turnieju: format (301/501, double/single out), limit miejsc, legi osobno dla wczesnych rund, półfinałów i finału,
- system rozgrywek **pucharowy** albo **do dwóch porażek** (double elimination z drabinką przegranych i wielkim finałem),
- edycja ustawień i dopisywanie / wypisywanie zawodników do czasu losowania drabinki,
- **zawodnicy-goście** – osoby bez konta dopisywane po nazwie (np. zapisy na miejscu),
- losowanie drabinki z wolnymi losami, wpisywanie wyników i **walkowery** za nieobecnych,
- odwołanie turnieju z podaniem powodu – zapisani gracze dostają e-mail.

### Pozostałe
- automatyczne zamykanie zapisów po terminie (zadanie cron),
- link do Map Google przy miejscu turnieju,
- dwa języki (PL / EN) i dwa motywy (ciemny / jasny), układ responsywny (RWD),
- walidacja formularzy po stronie przeglądarki i serwera, ochrona CSRF, role i uprawnienia.

## Przepływ aplikacji

1. **Organizator tworzy turniej** – nazwa, opis, miejsce, termin zapisów, limit miejsc, format (301/501), system rozgrywek i liczba legów na etap. Turniej od razu pojawia się na liście z otwartymi zapisami.
2. **Gracze się zapisują** – po zalogowaniu jednym kliknięciem na stronie turnieju. Organizator może dopisać zawodnika po nazwie, także gościa bez konta, a gracz może się wypisać.
3. **Zapisy się zamykają** – automatycznie po terminie (zadanie cron) albo w chwili losowania drabinki.
4. **Organizator losuje drabinkę** – pary są losowane, brakujące miejsca do potęgi dwójki to wolne losy. Turniej przechodzi w stan „W trakcie”.
5. **Wyniki meczów** – wpisuje je organizator albo gracz biorący udział w meczu (legi, średnia, 180-tki, checkout). Zwycięzca przechodzi dalej, a w systemie do dwóch porażek przegrany trafia do drabinki przegranych. Za nieobecnego organizator przyznaje walkower.
6. **Koniec turnieju** – po finale (albo wielkim finale) turniej jest zakończony, a ranking i profile zawodników uwzględniają nowe wyniki.

Na każdym etapie przed losowaniem organizator może edytować ustawienia albo odwołać turniej – zapisani gracze dostają wtedy e-mail.

```mermaid
stateDiagram-v2
    [*] --> open: organizator tworzy turniej
    open --> closed: termin zapisów minął (cron)
    open --> ongoing: losowanie drabinki
    closed --> ongoing: losowanie drabinki
    closed --> open: przesunięcie terminu zapisów
    ongoing --> finished: wynik finału
    open --> cancelled: odwołanie
    closed --> cancelled: odwołanie
    ongoing --> cancelled: odwołanie
    finished --> [*]
    cancelled --> [*]
```

## Zrzuty ekranu

Zrzuty z działającej aplikacji na danych demo.

| Lista turniejów z filtrami | Ranking z podium |
|---|---|
| ![Lista turniejów](docs/screenshots/02-lista-turniejow.png) | ![Ranking](docs/screenshots/05-ranking.png) |

| Wpisywanie wyniku meczu | Profil zawodnika |
|---|---|
| ![Wpisywanie wyniku](docs/screenshots/04-wpisywanie-wyniku.png) | ![Profil zawodnika](docs/screenshots/06-profil-zawodnika.png) |

| Moje turnieje | Tworzenie turnieju |
|---|---|
| ![Moje turnieje](docs/screenshots/07-moje-turnieje.png) | ![Tworzenie turnieju](docs/screenshots/08-tworzenie-turnieju.png) |

**Drabinka w systemie do dwóch porażek** (drabinka wygranych, przegranych i wielki finał):

![Drabinka double elimination](docs/screenshots/03-drabinka-double-elimination.png)

| Strona turnieju – widok organizatora | Widok na telefonie (motyw jasny) |
|---|---|
| ![Panel organizatora](docs/screenshots/09-panel-organizatora.png) | ![Telefon](docs/screenshots/10-mobile-lista-turniejow.png) |

## Technologie

| Warstwa | Technologia |
|---|---|
| Backend | PHP 8.3 (bez frameworka, własny MVC), PDO |
| Baza danych | PostgreSQL 17 |
| Frontend | HTML, CSS (zmienne CSS, bez frameworka), JavaScript (ES modules, Fetch API) |
| Poczta | PHPMailer + Mailpit (lokalnie) |
| Testy | PHPUnit 11 |
| Środowisko | Docker Compose: nginx, php-fpm, PostgreSQL, cron, Mailpit, pgAdmin |

## Wymagania

- Docker z Docker Compose v2 (np. Docker Desktop na Windows / macOS),
- wolne porty: `8080` (aplikacja), `5433` (PostgreSQL), `8025` (Mailpit), `5050` (pgAdmin) – można je zmienić w `.env`,
- dostęp do internetu przy pierwszym uruchomieniu (pobranie obrazów Dockera i zależności Composera),
- aktualna przeglądarka (Chrome, Firefox, Edge, Safari).

PHP, Composer i PostgreSQL nie muszą być zainstalowane na komputerze – wszystko działa w kontenerach.

## Uruchomienie lokalne

```bash
git clone <adres-repozytorium> dartarena
cd dartarena
cp .env.example .env          # w razie potrzeby zmień porty i hasła
docker compose up -d --build
```

Przy pierwszym starcie baza tworzy się z `database/init.sql` i wypełnia danymi demo z `database/seed.sql`. Kontener PHP sam instaluje zależności Composera.

| Usługa | Adres |
|---|---|
| Aplikacja | http://localhost:8080 |
| Mailpit (podgląd wysłanych e-maili) | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL | `localhost:5433` |

### Migracje istniejącej bazy

Nowa baza ma od razu aktualny schemat. Bazę utworzoną wcześniej aktualizują skrypty z `database/migrations/` uruchamiane w kolejności nazw, np.:

```bash
docker compose exec -T db psql -U dartarena -d dartarena < database/migrations/2026_12_06_add_double_elimination.sql
```

Żeby postawić bazę od zera (usuwa wszystkie dane): `docker compose down -v && docker compose up -d`.

## Konta demo

| Rola | E-mail | Hasło |
|---|---|---|
| Organizator | `organizer@dartarena.local` | `Organizer123!` |
| Gracz (Jan Kowalski) | `player@dartarena.local` | `Player123!` |

Pozostali gracze z danych demo (np. `adam.nowak@dartarena.local`) mają hasło `Player123!`. Turniej „Otwarty Turniej w Wieliczce” ma zawsze otwarte zapisy (daty liczone od dnia utworzenia bazy) – można na nim pokazać zapis jako gracz.

## Architektura

Aplikacja ma warstwową architekturę MVC: **kontroler** obsługuje żądanie HTTP, **serwis** zawiera logikę biznesową, a **repozytorium** odpowiada za zapytania SQL (PDO, zapytania przygotowane). Zależności składa ręcznie `src/Container.php`.

```
public/              punkt wejścia (index.php), widoki, CSS, JS
  views/             szablony PHP + partials (nagłówek, karta turnieju, karta meczu…)
  css/               style.css (wspólne) + pages/*.css (style poszczególnych stron)
  js/                moduły: walidacja formularzy, filtrowanie, zapisy, wyniki meczów
src/
  controllers/       kontrolery (AppController – wspólna baza)
  Service/           logika: walidatory, drabinka, wyniki, zapisy, e-maile, reset hasła
  Repository/        dostęp do bazy (interfejsy + implementacje PDO)
  Model/             obiekty domenowe i enumy (Tournament, GameMatch, BracketRouter…)
  Security/          sesja, logowanie, CSRF, sprawdzanie ról
  Routing.php        routing GET/POST z parametrami w ścieżce
database/            init.sql (schemat), seed.sql (dane demo), migrations/
lang/                tłumaczenia pl.php i en.php
scripts/cron.php     zadanie cron: zamykanie zapisów po terminie
tests/               testy jednostkowe PHPUnit
docker/              obrazy nginx, php-fpm i cron
```

Każde żądanie POST jest chronione tokenem CSRF, a dostęp do akcji sprawdza `RoleGuard` (gość / gracz / organizator). Żądania Fetch dostają odpowiedzi i błędy w formacie JSON.

## Baza danych

Najważniejsze tabele: `users`, `player_profiles`, `tournaments`, `tournament_participants`, `matches`, `match_statistics`, `password_reset_tokens`. Ranking liczy widok `v_leaderboard`. Spójność danych pilnują ograniczenia `CHECK`, klucze obce i unikalne indeksy, a zapisy wymagające kilku zapytań (zapis na turniej, losowanie drabinki, wynik meczu) działają w transakcjach z blokadą wiersza turnieju lub meczu.

```mermaid
erDiagram
    users ||--o| player_profiles : "ma profil"
    users ||--o{ password_reset_tokens : "resetuje hasło"
    users ||--o{ tournaments : "organizuje"
    users ||--o{ tournament_participants : "zapisuje się"
    tournaments ||--o{ tournament_participants : "ma zawodników"
    tournaments ||--o{ matches : "ma mecze"
    users |o--o{ matches : "gra (player1 / player2 / winner)"
    matches ||--o{ match_statistics : "ma statystyki"
    users ||--o{ match_statistics : "ma statystyki"

    users {
        bigint id PK
        varchar email "NULL dla gościa"
        varchar password_hash "NULL dla gościa"
        user_role role "PLAYER | ORGANIZER"
        boolean is_guest
        timestamptz created_at
    }
    player_profiles {
        bigint user_id PK, FK
        varchar display_name UK
        varchar club
        varchar avatar_path
    }
    password_reset_tokens {
        bigint id PK
        bigint user_id FK
        char token_hash UK "SHA-256 tokenu"
        timestamptz expires_at
        timestamptz used_at
    }
    tournaments {
        bigint id PK
        bigint organizer_id FK
        varchar name
        text description
        varchar location
        timestamptz starts_at
        timestamptz registration_deadline
        smallint max_players
        smallint starting_score "301 | 501"
        finish_rule finish_rule
        smallint legs_to_win
        smallint semifinal_legs_to_win
        smallint final_legs_to_win
        bracket_format bracket_format
        char invite_code UK
        tournament_status status
        varchar cancellation_reason
    }
    tournament_participants {
        bigint tournament_id PK, FK
        bigint user_id PK, FK
        smallint seed
        timestamptz registered_at
    }
    matches {
        bigint id PK
        bigint tournament_id FK
        match_bracket bracket "winners | losers | grand_final"
        smallint round
        smallint position
        bigint player1_id FK
        bigint player2_id FK
        smallint player1_legs
        smallint player2_legs
        bigint winner_id FK
        match_status status
        smallint legs_to_win
        boolean walkover
        smallint bye_slot
        timestamptz played_at
    }
    match_statistics {
        bigint match_id PK, FK
        bigint user_id PK, FK
        numeric three_dart_average
        smallint count_180s
        smallint highest_checkout
    }
```

## Testy

```bash
docker compose exec php composer test
```

Testy jednostkowe obejmują m.in. walidację wyników meczów i formularza turnieju, generowanie drabinki (także z wolnymi losami i drabinką przegranych), przejścia między meczami w systemie do dwóch porażek, walidację zdjęć profilowych, reset hasła i powiadomienia o odwołaniu turnieju.

## Dostępność (WCAG)

<!-- TODO: wyniki audytu Lighthouse / WAVE i testu klawiaturą, link do docs/wcag-audit.md -->

## Wdrożenie

**Adres:** <!-- TODO: link do wdrożonej aplikacji -->

<!-- TODO: opis wdrożenia (serwer, Docker Compose, HTTPS, SMTP) -->
