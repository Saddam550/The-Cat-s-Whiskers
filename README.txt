THE CAT'S WHISKERS — RESTAURANT WEBSITE & MANAGEMENT SYSTEM

Requirements: PHP 8.1+, MySQL 8/MariaDB, Apache with PDO MySQL enabled.

INSTALL
1. Copy this folder to C:\xampp\htdocs\the-cats-whiskers-restaurant-system
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/the-cats-whiskers-restaurant-system/setup.php
4. Enter MySQL details and create an administrator account (12+ character password).
5. Delete setup.php after successful installation.
6. Admin: http://localhost/the-cats-whiskers-restaurant-system/admin/login.php
7. Public website: http://localhost/the-cats-whiskers-restaurant-system/

ONLINE ORDERING
Open /order.php. Supports Delivery, Pickup and Dine-in. Admin order management is at /admin/orders.php. Kitchen queue: /admin/kitchen.php. POS order entry: /admin/pos.php.

DEVELOPER DOCUMENTATION
See docs/PROJECT-GUIDE.md for folder structure, database details, setup, payment notes and production checklist.

IMPORTANT
Card payments are disabled until valid merchant credentials and secure server-side webhook verification are configured. SMTP, local tax settings, backups, staff permission enforcement and restaurant-specific inventory recipes must be configured/tested before production use. This is a development build and requires acceptance testing before being offered as a completed commercial POS/management system.
