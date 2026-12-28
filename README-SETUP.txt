THE CAT'S WHISKERS — RESTAURANT MANAGEMENT SYSTEM
=================================================

STACK
- PHP 8.1+ (PDO MySQL extension enabled)
- MySQL 5.7+ / MariaDB 10.4+
- Existing responsive HTML/CSS frontend retained
- PHP admin console and customer reservation API

FEATURES
1. Customer reservation requests stored in MySQL.
2. Automatic best-fit table assignment based on capacity and overlapping booking times.
3. Pending / confirmed / cancelled / completed / no-show statuses.
4. Admin dashboard with daily reservation counts and upcoming bookings.
5. Table CRUD (name, capacity, active state, notes).
6. Menu category and item CRUD (name, description, price, image URL, availability, featured).
7. Live public menu loaded from database.
8. Opening hours editor and booking-hours validation.
9. Restaurant contact, notification email, booking duration and booking lead-time settings.
10. Session-based admin login, password hashing, CSRF checks, prepared SQL statements.

INSTALL ON HOSTINGER / PHP SHARED HOSTING
1. Create a MySQL database and database user in hPanel.
2. Upload and extract the entire ZIP into public_html (or a subfolder).
3. Make sure PHP 8.1+ and PDO MySQL are enabled.
4. Visit https://your-domain.com/setup.php
5. Enter database host, database name, database username, database password.
6. Create the first admin name, email and strong password (12+ characters).
7. After successful installation, DELETE setup.php from hosting.
8. Visit /admin/login.php and sign in.
9. In Admin > Settings, set the real restaurant email address for booking notifications.
10. In Admin > Tables, verify the starter table list and capacities; edit it to match the actual dining room.
11. In Admin > Menu manager, replace the empty starter categories with the current menu, prices and images.
12. In Admin > Opening hours, verify the real hours and days closed.

IMPORTANT BUSINESS / PRODUCTION NOTES
- The installer creates nine sample tables and four empty starter menu categories. They are examples, not verified facts about the restaurant's actual floor plan.
- Reservations are created as PENDING. Staff must confirm them from the admin dashboard.
- The booking engine assigns one active table with enough capacity and checks overlapping reservations for that table. It does not yet support combining multiple tables for a large party.
- Reservation notifications use PHP mail(). Delivery depends on the hosting provider's mail configuration; configure SMTP for reliable delivery before production.
- Table assignment is an automatic initial allocation. Staff can reassign a table from the reservation edit screen.
- Timezone is set to America/Los_Angeles in config/app.php. Change it if the restaurant's operating timezone differs.
- The starter public website still uses stock Unsplash food/restaurant photos. Replace them with licensed, restaurant-owned images.
- Confirm all menu names, prices, business details, legal copy, restaurant email and actual seating plan with the owner before launch.
- The privacy policy is a starter template, not legal advice.
- Back up the MySQL database regularly and use HTTPS.
- Do not share the admin password. Delete setup.php after installation.
