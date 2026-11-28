# 🍷 Liquor Store Management System

A **Laravel** web app for running a liquor store end to end – **POS checkout with M-Pesa STK Push**, stock control, purchase orders, suppliers, customer loyalty, user roles and sales/profit reports.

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
- **M-Pesa STK Push** payments – M-Pesa receipt number stored against each sale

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
- **Daily, weekly and monthly sales reports**, **profit report** and **export**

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
| Payments | Safaricom M-Pesa Daraja (STK Push) |
| Access control | Roles & permissions |

---

## 🚀 Getting started

```bash
git clone https://github.com/Kipngetichkevin/liquor-store-management-.git
cd liquor-store-management-
composer install
cp .env.example .env
php artisan key:generate
# set DB_* and M-Pesa (Daraja sandbox) values in .env, then:
php artisan migrate
php artisan serve
```

Open `http://localhost:8000` and log in.

---

## 📸 Screenshots

_Coming soon – POS checkout, dashboard, stock and reports._

---

## 👤 Author

**Kevin Kipngetich** – ICT Officer & Laravel developer, Nairobi  
📧 kipngetichkevin97@gmail.com · 💼 [LinkedIn](https://www.linkedin.com/in/kipngetich-kevin-b22026172) · 🐙 [GitHub](https://github.com/Kipngetichkevin)
