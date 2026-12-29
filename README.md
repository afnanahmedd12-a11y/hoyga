# Hoyga

## XAMPP setup

1. Copy this folder to `C:\xampp\htdocs\hoyga`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. In phpMyAdmin (http://localhost/phpmyadmin), create a database named `hoyga` if it doesn't exist.
4. Select `hoyga`, then use **Import** to load `hoyga.sql`, followed by `accounts.sql` (once each).
5. Set your database login in `config.php`.
6. Open http://localhost/hoyga

## Admin account

1. Register on the site.
2. In phpMyAdmin, run:

   ```sql
   UPDATE users SET role='admin' WHERE email='you@example.com';
   ```

3. Open http://localhost/hoyga/admin.php

## Notes

- Optional hero photo: `assets/hero.jpg`
- Replace the sample listings and phone numbers before going live.
