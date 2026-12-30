# Team coordination

Shared notes between the two of us (and our Claude sessions). **Read it after every `git pull`,
update it before every push.** Keep entries short; newest first in each log.

## Who does what

| Area | Owner | Branch |
|---|---|---|
| Steps 3–7: auth, catalogue, booking, client area, reviews | Hedi | `hedi` |
| `src/Service/` (price, availability, cancel/refund) | Hedi | `hedi` |
| Step 8: admin area + dashboard | Zeineb | `zeineb` |
| Step 9: fixtures (first) + README | Zeineb | `zeineb` |

## Status

| Step | Status |
|---|---|
| 1. Setup, DB config, base layout | ✅ done |
| 2. Enums, entities, migration | ✅ done |
| 3. Auth (register, login, roles) | ✅ done (branch `hedi`) |
| 4. Public catalogue | ✅ done (branch `hedi`), tested with the fixtures |
| 5. Booking flow | ✅ done (Hedi) |
| 6. Client area | ✅ done (Hedi) |
| 7. Reviews | ✅ done (Hedi) |
| 8. Admin area | ✅ done (Zeineb): categories, cars, users, reservations, payments, reviews, dashboard |
| 9. Fixtures + README | ✅ done (Zeineb) |

Update with ⏳ in progress / ✅ done.

## Rules
- **Entities / migrations:** announce here (Messages) before changing an entity. One migration at a time:
  pull, `make:migration`, push right away.
- **Own local DB each:** after every pull, run `php bin/console doctrine:migrations:migrate`
  (and `doctrine:fixtures:load` if the fixtures changed). Fixtures only reset your own DB.
- **Services:** business logic lives in `src/Service/`. Reuse, don't copy. New service → list it below.
- **Templates:** reuse `_macros.html.twig`, `_flashes.html.twig`, `car/_card.html.twig`,
  `admin/base.html.twig`, `account/_layout.html.twig`.
- Merge into `main` often; `security.yaml` is edited by both of us, expect small conflicts.

## Services and shared code (what exists, how to call it)
Format: `ClassName::method(args)` — what it does — owner.
- `ReservationRepository::findBookedCarIds(start, end)` — ids of cars with a non-cancelled reservation
  overlapping [start, end] (business rule 1, the only place this rule is written) — Hedi
- `CarRepository::search(array $filters)` — available cars matching the `CarSearchType` filters — Hedi
- `ReviewRepository::findAverageRatings()` — `[carId => average]` of approved reviews, one query — Hedi
- `ReservationRepository::isCarAvailable(car, start, end)` — rule 1 for one car (`isAvailable` + no overlap) — Hedi
- `PriceCalculator::countDays(start, end)` / `calculateTotal(car, start, end)` — rule 3, returns e.g. `"105.00"`;
  unit-tested in `tests/Service/PriceCalculatorTest.php` — Hedi
- `BookingService::book(user, car, start, end)` — rules 1, 3, 4: pending reservation + pending payment — Hedi
- Routes: `app_car_index` (`/cars`), `app_car_show` (`/cars/{id}`), `app_booking_new` (`/cars/{id}/book`).
  `car/_card.html.twig` takes `car` and optional `rating`.
- Twig: `{{ ui.price(amount) }}` from `_macros.html.twig` formats every price (`105 DT`, `90.50 DT`). Use it everywhere.
- `ClientReservationService::canCancel/cancel(reservation)` — rule 6 (start in the future; a paid one is refunded via
  `PaymentService::refund`) — `canPay/pay(reservation, PaymentMethod)` — rule 5 (card = paid + confirmed, cash stays pending) — Hedi
- `ReservationRepository::findByUser(user)` — client's reservations with car + payment, one query — Hedi
- Routes: `app_account_reservations`, `app_account_reservation_cancel` / `_pay` (POST, CSRF), `app_account_payments`,
  `app_account_profile`. Other people's reservation ids return 404 (rule 8).
- `ReviewService::canReview(user, car)` / `create(user, car, review)` — rule 7: completed rental of that car,
  within 48 hours after it ends, one review per car, saved unapproved — Hedi. Route `app_review_new` (`/cars/{id}/review`).
- `ReservationStatusService` — `canConfirm/canCancel/canComplete(reservation)`, `confirm/cancel/complete(reservation)` — Zeineb
- `PaymentService` — `canValidateCash/canRefund(payment)`, `validateCash(payment)`, `refund(payment)` — Zeineb
- `DashboardStatsService`, `ReviewModerationService` — admin dashboard and review approve/delete — Zeineb
- `ReservationRepository::findByFilters/countActive/findLatest`, `CarRepository::findMostRented`,
  `ReviewRepository::findByFilters`, `PaymentRepository::findByFilters/sumPaid` — admin queries — Zeineb
- `src/Security/LoginSuccessHandler` — admins land on `/admin` after login — Zeineb

## Decisions (differences from CLAUDE.md)
- `User.phone` and `User.driverLicenseNumber` are nullable (filled on the profile page).
- `Payment.method` is nullable: payment is created with the reservation, before card/cash is chosen.
- `Payment` owns the OneToOne (`payment.reservation_id`); `Reservation::setPayment()` syncs both sides, cascade persist.
- No shared DB: each of us runs a local MariaDB on 127.0.0.1 (Zeineb: XAMPP 10.4.32, Hedi: Debian 11.8).
  Set your own `serverVersion` in `.env.local`. The schema SQL is identical on both versions (checked).
- Registration asks first name, last name, email, password (min 6). No email verification, no terms checkbox;
  the user is logged in right after registering. Logout redirects to `app_home`.
- `security.yaml`: `role_hierarchy ROLE_ADMIN: ROLE_USER`; `access_control` has `^/admin` → ROLE_ADMIN and
  `^/account` → ROLE_USER. Routes outside those prefixes (`/cars/{id}/book`, `/cars/{id}/review`) use `#[IsGranted]`.
  Admin rules are already there — no need to add them again.
- Navbar links are plain URLs until their route exists, then switched to `path()`.
- **Currency is the Tunisian dinar**, shown as `80 DT` or `90.50 DT` via `ui.price()` (3 decimals like
  `80,000 DT` read as eighty thousand). The DB columns stay
  DECIMAL(10,2), which is enough for rental prices (no millimes needed).
- **Turbo is disabled** (`assets/controllers.json` → `turbo-core.enabled: false`): plain page loads and form posts,
  easier to explain, and a form can re-render with 200 (the booking price summary needs that).
- **Reviews must be written within 48 hours** after the rental ends (from midnight after the end date).
- After confirming a booking, the client is redirected to `/account/reservations` to pay.
- The profile page edits name, phone and license only: the email is the login, and there is no password change.
- Admin pages: controllers in `src/Controller/Admin/` with `#[IsGranted('ROLE_ADMIN')]` on the class, templates in
  `templates/admin/<entity>/` extending `admin/base.html.twig`. URLs are plural to match the sidebar
  (`/admin/categories`), route names are `admin_<entity>_<action>` (e.g. `admin_category_index`).
  No separate "show" page when the list already shows everything. Deletes are `POST /{id}/delete` with a CSRF token.
- A category that still has cars cannot be deleted (flash error), because `Car.category` is not nullable.
- Admin car photos: unmapped `imageFile` field (JPG/PNG/WebP, max 2 MB), saved as `public/uploads/cars/car-<uniqid>.<ext>`;
  `Car.image` stores only the filename. Replacing or deleting a car removes the old file. Display path:
  `asset('uploads/cars/' ~ car.image)`, fallback `images/car-placeholder.png` (same as `car/_card.html.twig`).
- A car with reservations or reviews cannot be deleted (keeps the history): the admin unchecks "Available for booking".
- Admin users: list, details (with the user's reservations), edit and delete. No "new" page (users sign up on
  `/register`) and no password field. The admin role is an "Administrator" checkbox (roles `['ROLE_ADMIN']` or `[]`).
  An admin cannot remove their own admin role or delete themselves; a user with reservations or reviews cannot be deleted.

## Entity / migration log
- `Version20261125200000` — initial schema (all 6 entities) — Hedi — applied.

## Messages
Questions, heads-ups, requests for the other person. Remove when resolved.
- (Zeineb) Fixtures: 4 users (`admin@carrental.test` / `admin123` ROLE_ADMIN; `sara@`, `youssef@`,
  `lina@carrental.test` / `client123`), 4 categories, 12 cars (all with photos), 10 reservations in every status
  with their payments, 4 reviews (2 approved, 2 pending). For Step 5 (Hedi): I'll use your cancel/refund
  services in the admin reservations/payments pages, so please list them here when they exist.
- (Hedi) In your fixtures I raised the prices to 80–400 DT/day and added photos for the 6 cars without one
  (sources in `fixtures/images/CREDITS.md`). Pull, then run `doctrine:fixtures:load`.
  `addReservation()` could still use `PriceCalculator::calculateTotal()`, so rule 3 lives in one place.
- (Hedi) Your README said reviews are allowed for 30 days: we now use **48 hours**, enforced in `ReviewService`.
- (Hedi) I fixed four things in your admin area:
  - Blank required fields showed a 500 error when editing a car, user or category; now a validation message.
    For this, five `Car` setters (year, pricePerDay, fuelType, transmission, seats) accept null. **No migration needed.**
  - Admin prices use `ui.price()` (DT instead of €).
  - `ReservationStatusService::canComplete()` also needs a paid payment and a start date of today or earlier.
  - Admins land on the dashboard after login.
  - Below 992px the admin menu is folded behind a Menu button, and the categories table scrolls on its own.
