# KhajaPOS - Restaurant Point of Sale Setup Guide

Complete step-by-step instructions to set up KhajaPOS on any laptop or PC.

---

## 1. System Requirements

| Requirement | Minimum Version | Download |
|-------------|-----------------|----------|
| PHP | 8.1+ | https://www.php.net/downloads |
| MySQL or MariaDB | 5.7+ / 10.2+ | https://dev.mysql.com/downloads/ |
| Composer | Latest | https://getcomposer.org/download/ |

---

## 2. Download the Project

### Option A: Download ZIP from GitHub

1. Go to: https://github.com/ankitkhatrik6/KhajaPOS
2. Click the **Code** button (green button)
3. Click **Download ZIP**
4. Extract the ZIP file to your desired folder

### Option B: Clone with Git (Recommended)

```bash
git clone https://github.com/ankitkhatrik6/KhajaPOS.git
cd KhajaPOS
```

---

## 3. Install Dependencies

Open your terminal/command prompt in the project folder and run:

```bash
composer install
```

> **Note:** If you don't have Composer installed, download it from https://getcomposer.org/download/ and follow the installation instructions for your OS.

---

## 4. Configure Environment

### Step 4.1: Copy Environment File

**Windows:**
```cmd
copy .env.example .env
```

**Mac/Linux:**
```bash
cp .env.example .env
```

### Step 4.2: Generate Application Key

```bash
php artisan key:generate
```

### Step 4.3: Configure Database

Open the `.env` file in a text editor and update the database settings:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=khajapos
DB_USERNAME=root
DB_PASSWORD=your_password_here
```

Replace `your_password_here` with your actual MySQL/MariaDB password. If you don't have a password, leave it empty:

```env
DB_PASSWORD=
```

---

## 5. Setup Database

### Option A: Create Database Manually

1. Start your MySQL/MariaDB server
2. Open MySQL command line or phpMyAdmin
3. Create a new database:

```sql
CREATE DATABASE khajapos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Option B: Let Laravel Create It

If your MySQL user has permission to create databases, Laravel will attempt to create it automatically during migration.

---

## 6. Run Migrations & Seeders

### Step 6.1: Run Migrations

This creates all database tables:

```bash
php artisan migrate --force
```

### Step 6.2: Run Seeders

This populates the database with default roles, users, menu items, and settings:

```bash
php artisan db:seed --force
```

Or run both in one command:

```bash
php artisan migrate:fresh --seed --force
```

> **Note:** `migrate:fresh` will drop all existing tables and recreate them. Use this only on a fresh installation.

---

## 7. Start the Server

### Option A: PHP Built-in Server (Easiest)

```bash
php artisan serve --host=0.0.0.0 --port=3000
```

You will see output like:

```
Server running on [http://0.0.0.0:3000]
```

### Option B: Using the Provided Script (Linux/Mac)

```bash
chmod +x run-web.sh
./run-web.sh
```

---

## 8. Access the Application

Open your web browser and go to:

```
http://localhost:3000
```

or

```
http://127.0.0.1:3000
```

---

## 9. Default Login Accounts

After seeding, the following accounts are created:

| Role | Email | Password |
|------|-------|----------|
| **Administrator** | admin@khajapos.com | KhajaPOS@123 |
| **Waiter** | waiter@khajapos.com | Waiter@123 |
| **Kitchen Staff** | kitchen@khajapos.com | Kitchen@123 |
| **Cashier** | cashier@khajapos.com | Cashier@123 |

### Role Access Summary

| Section | Admin | Cashier | Waiter | Kitchen Staff |
|---------|-------|---------|--------|---------------|
| Dashboard | ✅ | ❌ | ❌ | ❌ |
| POS Billing Terminal | ✅ | ✅ | ❌ | ❌ |
| Waiter Orders | ✅ | ✅ | ✅ | ❌ |
| Kitchen Display | ✅ | ✅ | ❌ | ✅ |
| Ready for Billing | ✅ | ✅ | ❌ | ❌ |
| Sales Orders | ✅ | ✅ | ❌ | ❌ |
| Invoices & Receipts | ✅ | ✅ | ❌ | ❌ |
| Stock Inventory | ✅ | ❌ | ❌ | ❌ |
| Menu Management | ✅ | ❌ | ❌ | ❌ |
| Restaurant Settings | ✅ | ❌ | ❌ | ❌ |
| Staff & Roles | ✅ | ❌ | ❌ | ❌ |

---

## 10. Troubleshooting

### Problem: "Class not found" or Autoload Errors

```bash
composer dump-autoload
```

### Problem: Database Connection Error

1. Verify MySQL/MariaDB is running
2. Check `.env` database credentials
3. Ensure the database `khajapos` exists
4. Check that your MySQL user has permission to access the database

### Problem: Permission Denied (Linux/Mac)

```bash
chmod -R 777 storage bootstrap/cache
```

### Problem: CSRF Token Mismatch

Clear the session cache:

```bash
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

### Problem: Port 3000 Already in Use

Use a different port:

```bash
php artisan serve --port=8000
```

Then access: `http://localhost:8000`

### Problem: Notifications Not Showing

1. Make sure you're logged in as the correct role
2. Check that you have an active internet connection (Laravel uses CDN for Tailwind and Lucide icons)
3. Check browser console for JavaScript errors (F12 → Console tab)

### Problem: Images/Logo Not Loading

Ensure the `public/logo.png` file exists, or the app will still work without it.

---

## 11. Uninstall / Clean Start

To completely reset the database:

```bash
php artisan migrate:fresh --seed --force
```

To remove all Composer dependencies:

```bash
rm -rf vendor
composer install
```

---

## Support

If you encounter any issues not covered here, please open an issue on GitHub:

https://github.com/ankitkhatrik6/KhajaPOS/issues

---

**KhajaPOS** - Restaurant Point of Sale, Inventory and Billing System  
Built with Laravel 12 + PHP 8+
