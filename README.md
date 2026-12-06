# PaddlePlay - Web-Based Pickleball Reservation System

PHP + MySQL (PDO) pickleball court reservations for XAMPP.

## Install in XAMPP
1. Place this project folder inside `C:\xampp\htdocs\`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Import `database.sql` from this project folder. It creates the five courts and sample events, migrates legacy reservations and payment methods, and is safe to re-import.
5. If your MySQL root account has a password, update `config/database.php`.
6. Visit `http://localhost/Ws_final-project/`. Apache serves the landing page first; direct `index.php` is the user dashboard.

## Create an administrator
1. Register an account using an `@admin.com` email address.
2. In phpMyAdmin, select the `paddleplay` database and explicitly authorize that account:
   `UPDATE users SET role='admin' WHERE email='name@admin.com';`
3. Use the Staff login link in the landing-page footer, then sign in at `admin_login.php`. Email domain alone never grants admin access; the database role is required.

## Included
- Responsive home page with on-demand booking access, plus public Programs, Events, and About pages
- Shared navigation across the home, booking, programs, events, and about pages
- Sign in, account creation, and guest booking
- Five separately selectable courts, any future booking date, consecutive hourly bookings from 8:00 AM–midnight, and peak/off-peak pricing
- Database-backed dashboard, booking history, rescheduling, cancellation, and guest ownership
- Pay-at-venue selection with online payment disabled until launch; bookings remain pending until an administrator verifies payment
- Open Play sessions and tournament registration
- Player profile and booking statistics
- Admin court and reservation management
- PDO prepared statements, password hashing, PHP sessions, CSRF checks, and role checks

## Notes
Bookings are protected against overlapping requests by serializing booking attempts on the selected court. Guest bookings are associated with the guest email supplied at booking time. This class project does not connect to a real payment gateway: choosing a method creates a pending payment, and an authorized administrator must verify settlement before a booking is marked paid and confirmed. The sample Open Play and tournament records are generated for future dates when the database script is first imported.
The app uses the PaddlePlay venue timezone (`Asia/Manila`); change it in `includes/bootstrap.php` if the venue is elsewhere.

This is a class-project starter. For deployment, add rate limiting, email verification, audit logging, payment handling, and operational management for event schedules.
