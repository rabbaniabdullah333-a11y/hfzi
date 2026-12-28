# Installation & Setup Guide: AURA Luxury eCommerce System

Welcome to the AURA Luxury eCommerce project. Follow these setup steps to run the frontend and secure backend admin systems locally on your web server.

---

## 1. Local Server Environment Setup
Ensure you have a local server stack installed (such as **XAMPP**, **WampServer**, or **MAMP**) which includes **PHP 8.0+** and **MySQL**.

1. Copy the entire `website` directory folder.
2. Paste it inside your local server's web root:
   - **XAMPP**: `C:\xampp\htdocs\website`
   - **WampServer**: `C:\wamp64\www\website`
   - **MAMP**: `/Applications/MAMP/htdocs/website`

---

## 2. Import Database Schema
1. Start your local Apache and MySQL services (e.g. from the XAMPP Control Panel).
2. Open your web browser and navigate to **phpMyAdmin** (typically [http://localhost/phpmyadmin](http://localhost/phpmyadmin)).
3. Click on the **SQL** tab at the top navigation bar.
4. Open the SQL file located at `[website-folder]/database/schema.sql` in any text editor, copy its entire contents, paste it into the SQL input box in phpMyAdmin, and click **Go**.
   - *Alternatively: Create a new database named `luxury_db`, click on it, select the **Import** tab, browse to locate `schema.sql` inside the `database` folder, and click **Import**.*

---

## 3. Configure Connection Parameters
If your local MySQL installation uses credentials other than the default (host: `localhost`, username: `root`, blank password, database: `luxury_db`), open [config/db.php](file:///c:/Users/ARFA TECH/Desktop/website/config/db.php) and update the credentials:

```php
$host = 'localhost';
$db   = 'luxury_db';
$user = 'root'; // Update if needed
$pass = '';     // Update if your root user has a password
```

---

## 4. Default Access Credentials

### Client Store Portal
- **Login Address**: [http://localhost/website/login.php](http://localhost/website/login.php)
- **Email**: `customer@luxury.com`
- **Password**: `customer123`

### Administrator Control Deck
- **Login Address**: [http://localhost/website/admin/login.php](http://localhost/website/admin/login.php)
- **Email**: `admin@luxury.com`
- **Password**: `admin123`

---

## 5. Directory Operations Security
The system features an automated file uploader for products, categories, slider banners, and promotional videos. Make sure the `uploads/` directory exists and has active write permissions on your system.

If the folder was copied cleanly, the following paths will handle files:
- `uploads/products/`
- `uploads/categories/`
- `uploads/banners/`
- `uploads/videos/`

*Security Check: Uploaded files undergo MIME content verification, size limitations, and are dynamically renamed with cryptographic tokens to prevent direct execution exploits.*
