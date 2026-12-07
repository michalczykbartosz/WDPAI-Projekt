# 🎯 DartArena

Platforma do organizacji lokalnych turniejów darta – od zapisów, przez losowanie drabinki i wpisywanie wyników, po ranking i statystyki zawodników. Projekt zaliczeniowy z przedmiotu **WDPAI**.

Aplikacja jest pomyślana dla małych, lokalnych rozgrywek (kluby, puby, remizy): organizator zakłada turniej w kilka minut, gracze zapisują się online, a osoby bez konta można dopisać na miejscu.

## Spis treści

- [Funkcje](#funkcje)
- [Technologie](#technologie)
- [Uruchomienie lokalne](#uruchomienie-lokalne)
- [Konta demo](#konta-demo)
- [Architektura](#architektura)
- [Baza danych](#baza-danych)
- [Testy](#testy)
- [Dostępność (WCAG)](#dostępność-wcag)
- [Wdrożenie](#wdrożenie)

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

## Technologie

| Warstwa | Technologia |
|---|---|
| Backend | PHP 8.3 (bez frameworka, własny MVC), PDO |
| Baza danych | PostgreSQL 17 |
| Frontend | HTML, CSS (zmienne CSS, bez frameworka), JavaScript (ES modules, Fetch API) |
| Poczta | PHPMailer + Mailpit (lokalnie) |
| Testy | PHPUnit 11 |
| Środowisko | Docker Compose: nginx, php-fpm, PostgreSQL, cron, Mailpit, pgAdmin |

## Uruchomienie lokalne

Wymagany jest Docker z Docker Compose.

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

<!-- TODO: diagram ERD -->

## Testy

```bash
docker compose exec php composer test
```

Testy jednostkowe obejmują m.in. walidację wyników meczów i formularza turnieju, generowanie drabinki (także z wolnymi losami i drabinką przegranych), przejścia między meczami w systemie do dwóch porażek, walidację zdjęć profilowych, reset hasła i powiadomienia o odwołaniu turnieju.

## Dostępność (WCAG)

<!-- TODO: wyniki audytu Lighthouse / WAVE i testu klawiaturą, link do docs/wcag-audit.md -->

## Wdrożenie

<!-- TODO: opis wdrożenia -->
