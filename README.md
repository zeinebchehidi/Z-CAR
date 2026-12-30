# Z-Car — Car Rental Website

A car rental website built with **Symfony 7.4** for a school group project.
Clients browse the catalogue and book cars; an admin manages cars, reservations, payments and reviews.

Stack: Symfony 7.4, Doctrine ORM, Twig, Symfony Forms, Bootstrap 5 (CDN). No EasyAdmin, no JS framework, no API.

## Features

**Client side**

- Registration, login and logout
- Car catalogue with filters, car details page, featured cars
- Booking: the total is the number of days times the daily price, and a car cannot be booked twice for the same dates
- Payment by card (simulated) or cash
- "My reservations" and "My payments"; cancelling a paid reservation refunds the payment
- Reviews: one per client and car, within 48 hours after a completed rental ends, and shown on the site only after an admin approves them
- Profile page (phone and driver licence; the email and password cannot be changed there)


**Admin area** (`/admin`, `ROLE_ADMIN` only)

- **Dashboard**: number of cars, active reservations, revenue, most rented cars, latest reservations
- **Cars**: create, edit, delete, with photo upload
- **Categories** and **Users**: management pages (no password editing)
- **Reservations**: list with filters (status, dates), confirm / cancel / mark as completed
- **Payments**: list with status filter, validate a cash payment, refund a paid payment
- **Reviews**: list with filter (waiting / approved), approve, delete

See `TEAM.md` for who does what and what is finished.

## Requirements

- **PHP 8.4** with these extensions: `curl`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `zip`
- [Composer](https://getcomposer.org/)
- **MySQL 8** or **MariaDB 10.4+**
- Optional: the [Symfony CLI](https://symfony.com/download) (`symfony serve`)

> The locked dependencies require PHP 8.4. With an older PHP, `composer install` fails with
> "your php version (8.2.x) does not satisfy that requirement".

## Installation

### 1. Clone and install the dependencies

```bash
git clone https://github.com/zeinebchehidi/Z-CAR.git
cd Z-CAR
composer install
```

Use `composer install`, **never `composer update`** (it rewrites `composer.lock` for everyone).

### 2. Configure the database

Create a file named `.env.local` at the root of the project. It is never committed, so every team member creates their own.

MariaDB (XAMPP, user `root` without password):

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/z_car?serverVersion=mariadb-10.4.32&charset=utf8mb4"
```

MySQL 8:

```dotenv
DATABASE_URL="mysql://user:password@127.0.0.1:3306/z_car?serverVersion=8.0&charset=utf8mb4"
```

Adjust the user, the password and `serverVersion` to your own server. Special characters in the password
(`@`, `/`, `:`, `#`) must be URL-encoded (for example `@` becomes `%40`).
On Linux the database name is case-sensitive: use `z_car` in lower case.

Make sure the database server is running (in XAMPP, start **MySQL**).

### 3. Create the database and the tables

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate
```

Always run `doctrine:migrations:status` first, and do not replay migrations that are already applied.

### 4. Load the sample data

```bash
php bin/console doctrine:fixtures:load
```

This **empties the database** and then creates: 1 admin, 3 clients, 4 categories, 12 cars,
10 reservations in every status (each with its payment) and 4 reviews (approved and waiting).
Reservation dates are relative to today, so the data stays valid whenever you load it.

The sample car photos are in `fixtures/images/` (`car-01.jpg` to `car-12.jpg`). The fixtures copy them to
`public/uploads/cars/`, which is not in git. A car without a matching photo is created without an image.
Photo sources and licenses are listed in `fixtures/images/CREDITS.md`.

### 5. Start the server

```bash
symfony serve
```

or, with the PHP built-in server:

```bash
php -S 127.0.0.1:8000 -t public
```

Open <http://127.0.0.1:8000>.

## Test accounts

| Role   | Email                    | Password    | Notes                                   |
|--------|--------------------------|-------------|-----------------------------------------|
| Admin  | `admin@carrental.test`   | `admin123`  | Goes to the admin area after login      |
| Client | `sara@carrental.test`    | `client123` | Has phone and driver licence            |
| Client | `youssef@carrental.test` | `client123` | Has phone and driver licence            |
| Client | `lina@carrental.test`    | `client123` | No phone / licence yet (profile page)   |

## Admin pages

| Page         | URL                  |
|--------------|----------------------|
| Dashboard    | `/admin`             |
| Cars         | `/admin/cars`        |
| Categories   | `/admin/categories`  |
| Users        | `/admin/users`       |
| Reservations | `/admin/reservations`|
| Payments     | `/admin/payments`    |
| Reviews      | `/admin/reviews`     |

All action buttons (confirm, cancel, refund, approve, delete...) are POST forms protected by a CSRF token.

### Status rules

- **Reservation**: `Pending` → `Confirmed` or `Cancelled`; `Confirmed` → `Completed` or `Cancelled`.
  Only a paid reservation that has started can be completed.
  `Cancelled` and `Completed` are final.
  Cancelling a reservation whose payment is `Paid` (by the client or by an admin) refunds the payment.
- **Payment**:
  - *Validate cash*: a pending **cash** payment becomes `Paid`, and its reservation becomes `Confirmed`.
  - *Refund*: a `Paid` payment becomes `Refunded`, and its reservation becomes `Cancelled`.
    A payment of a completed reservation cannot be refunded.
- **Review**: a client can review a car only after a `Completed` rental of it, and only once per car.
  A review is hidden on the site until an admin approves it. Only approved reviews count in a car's average rating.
  The review must be written within 48 hours after the rental ends (counted from midnight after the end date).
- **Revenue** (dashboard): sum of the `Paid` payments only. Pending and refunded payments are not counted.

## Project structure

```
src/
  Controller/        Public controllers (catalogue, security...)
  Controller/Admin/  One controller per admin page
  Entity/            User, Category, Car, Reservation, Payment, Review
  Enum/              FuelType, Transmission, ReservationStatus, PaymentStatus, PaymentMethod
  Form/              Form types
  Repository/        Doctrine queries (filters, dashboard figures)
  Security/          Login redirect (admin → admin area, client → home)
  Service/           Business rules (status changes, payments, review moderation, dashboard figures)
  DataFixtures/      Sample data
templates/
  admin/             Admin layout with sidebar, and one folder per admin page
fixtures/images/     Sample car photos (copied to public/uploads/cars/ by the fixtures)
migrations/          Database migrations
```

Business rules live in `src/Service/`, not in the controllers.

## Troubleshooting

**`Your Composer dependencies require a PHP version ">= 8.4.0". You are running 8.2.x`**
The web server or the command line uses an old PHP. Run `php -v`. On Windows with XAMPP, Apache uses XAMPP's PHP:
do not open the site through Apache (`http://localhost/...`). Start the PHP 8.4 built-in server instead
(`php -S 127.0.0.1:8000 -t public`, or `C:\php84\php.exe -S 127.0.0.1:8000 -t public` if `php` is not 8.4).
XAMPP is then only needed for the database.

**`Dependencies are missing. Try running "composer install"`**
The `vendor/` folder is not in git. Run `composer install`.

**`The version "latest" couldn't be reached, there are no registered migrations`**
The `migrations/` folder is empty. Run `git pull` to get the migration files.

**`No route found for "GET /admin"` or a missing page**
Pull the latest `main`, then run `php bin/console cache:clear`.

**Access denied or "Could not create database"**
Check that the database server is running and that `.env.local` has the right user, password, port and `serverVersion`.

## Team rules

- Before changing an entity, tell the other team member. Only one person creates a migration at a time:
  pull, run `make:migration`, push right away.
- Work on feature branches (`feature/...`) and merge into `main` often. Run `git pull` before merging.
- Do not commit `.env.local`, `vendor/` or `public/uploads/`.
