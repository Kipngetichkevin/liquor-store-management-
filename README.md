# 🍷 Liquor Store Management System

A **Laravel** web app for running a liquor store end to end – **POS checkout**, stock control, purchase orders, suppliers, customer loyalty, user roles and sales/profit reports.

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![M-Pesa](https://img.shields.io/badge/M--Pesa-Buy%20Goods%20till-4CAF50)
![License](https://img.shields.io/badge/license-MIT-blue)

---

## ✨ Features

### 🛒 Point of sale
- Cart-based **POS checkout** with product search
- **Customer lookup, selection and quick-add** at the till
- Records **amount paid and change**, with **printable receipts**
- **M-Pesa till payments** – the till number and amount are shown at checkout, the cashier types the M-Pesa code, and each code can be used for one sale only
- **M-Pesa payment requests (STK Push)** – built for Buy Goods tills and switched on by adding your own Daraja keys under *Settings*. Tested with simulated Safaricom replies, not yet with a live till

### 📋 Daily stock sheet & cash-up
- One sheet per trading day: **opening, added, sold, closing** for every product
- **Till sales fill in by themselves**, and staff type only what was sold without the till
- **Cash-up** compares M-Pesa and cash with the expected money and asks for a reason when they differ
- **Expenses, customer debts and delivery receipt photos**, and a **weekly shelf count** that shows missing bottles
- Completing a day locks it and opens the next one with the closing stock

### 📦 Inventory & purchasing
- **Products and categories** with SKU, status and stock fields
- **Stock movement history** for every product
- **Suppliers** (with supplier codes and types) and **purchase orders** with line items
- **Sales import** for bringing in historical sales

### 👥 Customers
- Customer records with **customer codes, last-visit tracking and loyalty fields**
- Customer history linked to sales

### 📊 Dashboard & reports
- **Owner dashboard** from the completed days: sales, profit, shortages, debts, top sellers and low stock
- **Daily, weekly and monthly sales reports**, **profit report** (after tax and stock cost) and **export**

### 🔐 Users & security
- **Role and permission management** (permission tables)
- User management with **soft deletes** and created-by / updated-by tracking
- **Activity log** of user actions
- Profile management

---

## 🛠️ Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel (PHP) |
| Views | Blade |
| Database | MySQL, or SQLite in the Windows app |
| Payments | Cash, card, credit and M-Pesa Buy Goods; Safaricom Daraja STK Push |
| Windows app | Small C launcher with PHP inside, NSIS installer |
| Access control | Roles & permissions |

---

## 🚀 Getting started

```bash
git clone https://github.com/Kipngetichkevin/liquor-store-management-.git
cd liquor-store-management-
composer install
cp .env.example .env
php artisan key:generate
# create an empty MySQL database and set the DB_* values in .env, then:
php artisan migrate
php artisan db:seed      # example products, and an admin login whose password is shown once
php artisan serve
```

Needs PHP 8.2 to 8.4 and MySQL or MariaDB.

Open `http://localhost:8000` and sign in with the email and password that `db:seed` printed. Change the password under **My Profile**.

### M-Pesa

Sign in as an admin, open **Settings** and enter the till number. That is enough for typed M-Pesa codes. Payment requests also need the store number, consumer key, consumer secret and passkey that Safaricom gives the till's owner on [Daraja](https://developer.safaricom.co.ke). They are stored encrypted in the database. Never put them in the code.

### Google Sheet backup

Off until an admin connects it under **Settings → Google Sheet backup**. Daily sheets, till sales, stock and stock changes are then copied to the owner's own sheet about once a minute, one way only. With no internet, changes wait and are sent later. On a website, run Laravel's scheduler from cron. Tested against a simulated Google Sheet.

### Windows installer

The whole system also installs on one Windows 10 or 11 PC, with no PHP, MySQL or internet needed. The installer asks for the shop name, till number and the owner's sign-in, or brings in the data of an older copy, and sets everything up. `desktop/build.sh` builds the installer on Linux or WSL. The shop's data is kept in `%LOCALAPPDATA%\LiquorStore`, with a backup each day the app is opened.

### Changing the design

The styles are prebuilt so the system works offline. After changing Tailwind classes in a page, run `npm run css`.

---

## 📸 Screenshots

All data shown is made up.

| Owner dashboard | Till |
|---|---|
| ![Owner dashboard](docs/screenshots/dashboard.png) | ![Till](docs/screenshots/pos.png) |
| **Daily stock sheet** | **Stock levels** |
| ![Daily stock sheet](docs/screenshots/daily-sheet.png) | ![Stock levels](docs/screenshots/inventory.png) |

---

## 👤 Author

**Kevin Kipngetich** – ICT Officer & Laravel developer, Nairobi  
📧 kipngetichkevin97@gmail.com · 💼 [LinkedIn](https://www.linkedin.com/in/kipngetich-kevin-b22026172) · 🐙 [GitHub](https://github.com/Kipngetichkevin)
