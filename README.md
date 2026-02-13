# Booking System Trial Task

## Setup Instructions

1.  **Install Dependencies:**
    ```bash
    composer install
    ```
2.  **Environment Setup:**
    ```bash
    cp .env.example .env
    php artisan key:generate
    ```
3.  **Database Configuration:**
    The project is pre-configured to use SQLite. Ensure `database/database.sqlite` exists.
4.  **Run Migrations and Seeders:**
    ```bash
    php artisan migrate:fresh --seed
    ```
5.  **Run Tests:**
    ```bash
    php artisan test
    ```

## Example API Requests

### 1. Get Quote

**GET** `/api/quote?listing_id=1&start_date=2026-03-01&end_date=2026-03-03&guest_count=2`

### 2. Create Hold

**POST** `/api/hold`

```json
{
    "listing_id": 1,
    "start_date": "2026-03-01",
    "end_date": "2026-03-03",
    "guest_count": 2
}
```

### 3. Confirm Hold

**POST** `/api/confirm`

```json
{
    "hold_id": 1
}
```

## Concurrency Protection Explanation

For this implementation, I chose **Database Transactions with Locking (`lockForUpdate`)**.

### Why?

1.  **Data Integrity:** By using `lockForUpdate` within a database transaction, we prevent two concurrent requests from "seeing" the same availability status at the same time. If Request A starts a transaction and locks the rows (or the parent Listing), Request B must wait until Request A commits or rolls back.
2.  **Atomicity:** The entire process of checking overlap, validating dates, and creating the hold is atomic.
3.  **Simplicity & Reliability:** For a booking system where the primary source of truth is the database, database-level locking is often more robust than application-level cache locks, especially when dealing with row-level constraints.

### Implementation Details:

- In `BookingService::hold`, I lock the `Listing` record first to serialize booking attempts for that specific listing.
- I then perform the overlap check with `lockForUpdate` on the `BookingHold` table to ensure no other holds are being confirmed or created for those dates simultaneously.
- The `confirm` method also uses `lockForUpdate` to ensure a hold isn't confirmed multiple times or confirmed while it's being updated/expired by another process.
- **Improved Lifecycle Logic:** The system distinguishes between "held" and "confirmed" states. Confirmed bookings block dates indefinitely, while expired holds are automatically ignored by availability checks.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
