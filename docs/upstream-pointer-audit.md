# Upstream pointer audit

Inventory of every remaining pointer to the upstream project, the old fork and third-party authorship found by grep in the SarafaERP tree. Method: case-insensitive grep for `JewelERP`, `jewelerp`, `webotapp`, `Swarna`, `github.com`, plus author names and email addresses, across all tracked files, excluding `.git/`, `vendor/` and `node_modules/`. Git history is out of scope for the "live reference" target; provenance kept deliberately in `DOWNSTREAM.md`, this document, `LICENSE` and commit messages is listed below as KEEP.

## Summary

| Term | Matches on retained tree | Live matches now | Disposition |
| :--- | ---: | ---: | :--- |
| `JewelERP` / `jewelerp` | 43 in 11 files | 0 outside allowed docs | All live occurrences REMOVED in `0f9bde6`; 5 historical mentions in `DOWNSTREAM.md` and 1 provenance line in `LICENSE` KEEP |
| `webotapp` | 3 in 2 files | 0 outside allowed docs | README link/badges REMOVED in `0f9bde6`; `DOWNSTREAM.md` and `LICENSE` KEEP (legal provenance) |
| `Swarna` | 0 | 0 | No live pointer. The word appears only in an upstream commit message in git history, which is retained as history (KEEP) |
| `github.com` | 667 in 4 files | 667 in 3 files | One in-app link REMOVED in `0f9bde6`; 666 KEEP as functional metadata (own clone URL and dependency lockfiles) |
| Upstream author names / emails | 0 | 0 | None found. Only third-party dependency author metadata and the fork owner's name in provenance docs — see below |

## Removed pointers

All of these were removed in commit `0f9bde6` (`Branding: JewelERP → SarafaERP (display names, docs, seeded data)`):

- **Application name** `JewelERP` → `SarafaERP` in 10 files: `.env.example`, `app/Http/Controllers/SettingsController.php`, `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`, `resources/views/auth/login.blade.php`, `resources/views/inventory/labels.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/pos/invoice.blade.php`, `tests/Feature/JewelleryErpTest.php`, `UNSLOP_BRIEF.md`.
- **README** rewritten: title, description, upstream clone URL (`github.com/webotapp-academy/jewellery-software`), badges and demo credentials replaced with SarafaERP text, `https://github.com/Taha-Aalam/SarafaERP.git` and `@sarafaerp.in` accounts.
- **Demo domain** `@jewelerp.in` → `@sarafaerp.in` in the seeder, `SettingsController`, the login placeholder, the feature test and README. Password `password` unchanged.
- **Test identifier** `tests/Feature/JewelleryErpTest.php` → `tests/Feature/SarafaErpTest.php`, class `SarafaErpTest`.
- **Package metadata** names changed to `sarafaerp/sarafaerp` (`composer.json`), `sarafaerp` (`package.json`, `package-lock.json`).
- **In-app GitHub pointer** in `resources/views/welcome.blade.php`: the Laravel framework changelog link (`github.com/laravel/framework/blob/13.x/CHANGELOG.md`, "View changelog") was removed. Verified: zero `github.com` matches in `resources/views/` and `public/`.
- **Display defaults** in `config/app.php` (`env('APP_NAME', 'Laravel')` → `SarafaERP`) and the settings/seed business defaults.

## Kept pointers

- `DOWNSTREAM.md` — 5 mentions of `jewelerp`/`webotapp` plus the fork owner `Taha-Aalam`. KEEP: required provenance and relationship record (upstream repository, baseline commit `92f2046a`, hand-port-only rule). It is not a live branding pointer.
- `LICENSE` — 1 `webotapp` mention in the copyright line. KEEP: legal credit to the original authors, required by the MIT licence and the brief.
- `README.md` — 1 `github.com` occurrence, the clone URL for **this** repository (`Taha-Aalam/SarafaERP`). KEEP: functional, points to SarafaERP, not upstream.
- `composer.lock` — 619 `github.com` occurrences (507 distinct URL strings across 256 `github.com/owner/repo` prefixes) and 51 unique third-party author email addresses. KEEP: generated dependency metadata required by `composer install`; removing it would break reproducible installs. These authors are package maintainers, not upstream project authors.
- `package-lock.json` — 46 `github.com` occurrences in resolved dependency URLs. KEEP: generated dependency metadata required by `npm install`.
- Git history — commit `f978f41` records the upstream name in its message, and commit `92f2046` upstream objects are deliberately absent from this repository. KEEP: historical record, excluded from the live-reference target.
- Demo user names in `database/seeders/DatabaseSeeder.php` (for example `Rajesh Zaveri`, `Meera Deshmukh`) are product demo data, not upstream author identities. KEEP.

### Third-party author emails in `composer.lock`

All 51 are dependency author metadata, retained for functional reasons:

`BackEndTea@gmail.com`, `aharvey@php.net`, `arne@blankerts.de`, `barryvdh@gmail.com`, `beau@dflydev.com`, `ben@benramsey.com`, `brian@nesbot.com`, `bschussek@2bepublished.at`, `bschussek@gmail.com`, `carlos@kiwing.it`, `chris@ctankersley.com`, `colinodell@gmail.com`, `css_to_inline_styles@verkoyen.eu`, `dave.marshall@atstsolutions.co.uk`, `enunomaduro@gmail.com`, `fabien@symfony.com`, `github@wallbash.com`, `gmponos@gmail.com`, `guilhermeblanco@gmail.com`, `hello@gjcampbell.co.uk`, `info@dflydev.com`, `info@frankdejonge.nl`, `ion.bazan@gmail.com`, `j.boggiano@seld.be`, `jeanfrancois.simon@sensiolabs.com`, `jeremeamia@gmail.com`, `jonwage@gmail.com`, `justin@justinhileman.info`, `kontakt@beberlei.de`, `kylekatarnls@gmail.com`, `laurent@bassin.info`, `lyrixx@lyrixx.info`, `mail@kore-nordmann.de`, `mark.sagikazar@gmail.com`, `mtdowling@gmail.com`, `nathanael.esayeas@protonmail.com`, `nuno@laravel.com`, `nyamsprod@gmail.com`, `p@tchwork.com`, `padraic.brady@gmail.com`, `roman@code-factory.org`, `schmittjoh@gmail.com`, `sebastian@phpeople.de`, `sebastian@phpunit.de`, `taylor@laravel.com`, `tim@tideways-gmbh.com`, `tobias.nyholm@gmail.com`, `trevor.rowbotham@pm.me`, `vance@vancelucas.com`, `webmaster@tubo-world.de`, `whatthejeff@gmail.com`.

## Target end state and verification

Zero live references to `JewelERP`, `jewelerp`, `webotapp` or `Swarna` outside `DOWNSTREAM.md`, this document, the `LICENSE` provenance line and git history. Verified by:

```sh
grep -rniI 'jewelerp\|webotapp\|Swarna' . \
  --exclude-dir=.git --exclude-dir=vendor --exclude-dir=node_modules \
  --exclude=DOWNSTREAM.md --exclude=LICENSE --exclude-dir=docs
```

Result: no matches. `github.com` remains only in `README.md` (own clone URL), `composer.lock` and `package-lock.json` (dependency metadata); zero matches in `resources/views/` and `public/`.
