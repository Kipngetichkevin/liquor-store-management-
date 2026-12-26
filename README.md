# 🍷 Liquor Store Management System

A **Laravel** web app for running a liquor store end to end – **POS checkout**, stock control, purchase orders, suppliers, customer loyalty, user roles and sales/profit reports.

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![M-Pesa](https://img.shields.io/badge/M--Pesa-STK%20Push-4CAF50)
![License](https://img.shields.io/badge/license-MIT-blue)

---

## ✨ Features

### 🛒 Point of sale
- Cart-based **POS checkout** with product search
- **Customer lookup, selection and quick-add** at the till
- Records **amount paid and change**, with **printable receipts**
- **M-Pesa STK Push** – the payment service is written but not yet connected to the checkout screen

### 📦 Inventory & purchasing
- **Products and categories** with SKU, status and stock fields
- **Stock movement history** for every product
- **Suppliers** (with supplier codes and types) and **purchase orders** with line items
- **Sales import** for bringing in historical sales

### 👥 Customers
- Customer records with **customer codes, last-visit tracking and loyalty fields**
- Customer history linked to sales

### 📊 Dashboard & reports
- Dashboard with **live stats, charts, recent activity and quick actions**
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
| Database | MySQL |
| Payments | Cash, card and mobile money records; Safaricom M-Pesa Daraja (STK Push) in progress |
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

---

## 📸 Screenshots

All data shown is made up.

| Dashboard | Point of sale |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Point of sale](docs/screenshots/pos.png) |
| **Stock levels** | **Weekly sales** |
| ![Stock levels](docs/screenshots/inventory.png) | ![Weekly sales](docs/screenshots/weekly.png) |
| **Profit and loss** | |
| ![Profit and loss](docs/screenshots/profit.png) | |

---

## 👤 Author

**Kevin Kipngetich** – ICT Officer & Laravel developer, Nairobi  
📧 kipngetichkevin97@gmail.com · 💼 [LinkedIn](https://www.linkedin.com/in/kipngetich-kevin-b22026172) · 🐙 [GitHub](https://github.com/Kipngetichkevin)
