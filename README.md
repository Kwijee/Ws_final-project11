# PaddlePlay – refreshed UI
PHP + MySQL (PDO) pickleball court reservation project for XAMPP.

## Install in XAMPP
1. Extract the `PaddlePlay_Updated` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Import `database.sql` from this project folder.
5. If your MySQL root account has a password, update `config/database.php`.
6. Visit `http://localhost/PaddlePlay_Updated/`.

## Create an administrator
1. Register a normal account in the website.
2. In phpMyAdmin, open the `paddleplay` database and run:
   `UPDATE users SET role='admin' WHERE email='your-email@example.com';`
3. Log out and log in again.

## Included
- Landing page with local hero artwork and clear booking CTA
- Login and registration
- Player dashboard and available courts
- Court reservation with basic overlap validation
- Reservation history, edit/reschedule, cancellation, and deletion of cancelled records
- Admin overview with court create/read/update/delete and reservation status management
- PDO prepared statements, password hashing, sessions, CSRF checks, and role checks

## Court photo sources
- Shared dashboard court image: [Franki Frank on Pexels](https://www.pexels.com/photo/empty-pickleball-court-with-net-in-summer-sun-29820786/)

## Notes
This is a class-project starter. For deployment, add stronger rate limiting, email verification,
audit logging, transactional/locking protection against simultaneous overlapping bookings,
and full court edit/delete workflows. Use a local copy of the project folder name in the URL.

## CRUD demonstration for your defense
- **Reservations:** Create in `book.php`; Read in `reservations.php`; Update/reschedule in `edit_reservation.php`; Delete cancelled records in `reservations.php`.
- **Courts:** Create, Read, Update, and Delete in `admin.php`. A court with linked reservation history cannot be deleted because of the foreign-key rule; mark it as maintenance instead.
- **Users:** Create through `register.php`; Read via the admin user count and reservation joins. Authentication reads account records using PDO.
