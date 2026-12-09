# Downstream relationship

SarafaERP is a standalone downstream project. This file records where the code came from and how that relationship works going forward.

## Origin

- **Upstream repository:** `webotapp-academy/jewellery-software`
- **Intermediate fork:** `Taha-Aalam/jewellery-software`
- **Baseline commit:** `92f2046acb046ba8e821daf636240fe084a80446` (`92f2046a`)
- **First SarafaERP commit:** a byte-identical copy of the baseline tree, with this file added. No upstream commit objects are part of this repository's history.

## Going forward

SarafaERP is maintained by hand-porting selected changes only. Never merge, rebase, or cherry-pick from the upstream repository into SarafaERP. Upstream history, remotes and branch names are not part of this project's workflow.

## Licence

The code originates from `webotapp-academy/jewellery-software` and is used under the MIT Licence. The original authors (webotapp-academy) and SarafaERP are credited in the root `LICENSE` file. This is a legal provenance note, not a branding pointer.

## Renamed files and surfaces

Applied in the branding commit (`Branding: JewelERP → SarafaERP`), on top of the retained unslop tree:

- **Application name** `JewelERP` → `SarafaERP` in `.env.example`, `config/app.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/SettingsController.php`, `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/inventory/labels.blade.php`, `resources/views/pos/invoice.blade.php`, `UNSLOP_BRIEF.md` (working doc, updated rather than left historical) and `README.md` (rewritten).
- **Demo email domain** `@jewelerp.in` → `@sarafaerp.in` in `database/seeders/DatabaseSeeder.php`, `app/Http/Controllers/SettingsController.php`, `resources/views/auth/login.blade.php`, `tests/Feature/SarafaErpTest.php` and the rewritten `README.md`. The demo password remains `password`.
- **Test identifier:** `tests/Feature/JewelleryErpTest.php` → `tests/Feature/SarafaErpTest.php`, class renamed to `SarafaErpTest`.
- **Package metadata:** `composer.json` name → `sarafaerp/sarafaerp`; `package.json` name added as `sarafaerp`; `package-lock.json` root name → `sarafaerp`.
- **In-app pointer:** the Laravel changelog link in `resources/views/welcome.blade.php` was removed; no upstream or old-fork link remains in any view or public asset.
- `LICENSE` added with MIT provenance text. `AGENTS.md` and `CLAUDE.md` required no change: they contain no upstream or old-fork references.
