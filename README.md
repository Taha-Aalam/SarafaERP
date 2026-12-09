# Sarafa ERP

Sarafa ERP is a jewellery showroom and chain management system for Indian retail jewellers. It covers live bullion rates, item-level vault tracking and BIS HUID, a jewellery POS with making-charge and wastage pricing, old gold exchange, karigar job work, gold savings schemes, multi-branch operations and GST accounting.

## Modules

- Executive dashboard and business analytics
- Product master and item-level vault inventory with barcodes and tags
- Gold, silver and platinum rate management with derived purities
- Jewellery POS, price calculation, invoicing and returns
- Old gold exchange and refinery transfers
- Customer CRM, loyalty and festival campaigns
- Supplier purchases and payments
- Manufacturing, custom orders and repairs
- Gold savings schemes
- Accounts, vouchers and GST reports
- Staff, branches, approvals and audit logs

## Stack

Laravel 13, PHP 8.4, MySQL 8, Blade, Tailwind CSS v4, Alpine.js, Chart.js and Vite 8.

## Setup

```sh
git clone https://github.com/Taha-Aalam/SarafaERP.git
cd SarafaERP
composer install
npm install
cp .env.example .env
php8.4 artisan key:generate
```

Configure your database in `.env`, then:

```sh
php8.4 artisan migrate --seed
npm run build
php8.4 artisan serve
```

Open the URL printed by the server (normally `http://localhost:8000`).

## Demo accounts

All demo accounts use the password `password`.

| Role | Email | Access |
| :--- | :--- | :--- |
| Admin / owner | `admin@sarafaerp.in` | All modules, audit logs and settings |
| Branch manager | `manager@sarafaerp.in` | POS, inventory, rates, approvals, staff and reports |
| Cashier | `cashier@sarafaerp.in` | POS, checkout, scheme instalments and repair receipts |
| Salesperson | `ananya@sarafaerp.in` | POS, CRM and custom orders |
| Artisan (karigar) | `rahim@sarafaerp.in` | Workshop jobs, manufacturing stages and repairs |

## Tests

```sh
php8.4 artisan test
```

## Licence

MIT. See `LICENSE`.
