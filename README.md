# 🚆 Railway Reservation System

A complete train reservation and booking management system built with **PHP, MySQL, HTML, CSS, and JavaScript**. Features separate admin and user dashboards with full CRUD operations.

🔗 **Live Demo:** [https://railway-reservation-system-rho7.onrender.com/index.php](https://railway-reservation-system-rho7.onrender.com/index.php)
---

## 🛠️ Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 8.2                           |
| Database   | MySQL-compatible (**TiDB Cloud Starter** — free tier) |
| Frontend   | HTML, CSS, JavaScript                     |

---

## 📁 Project Structure

```
Railway_Reservation_System/
├── index.php               # Login page (entry point)
├── signup.php              # User registration
├── logout.php              # Session logout
│
├── admin_dashboard.php     # Admin home panel
├── admin_trains.php        # Train management (Add/Edit/Delete)
├── admin_stations.php      # Station management
├── admin_bookings.php      # View all bookings
├── admin_status.php        # Train status management
├── admin_users.php         # User account management
│
├── user_dashboard.php      # User home panel
├── search.php              # Train search
├── booking.php             # Ticket booking
├── bookings.php            # User booking history
├── profile.php             # User profile management
│
├── schema.sql              # Database schema with sample data
├── style.css               # Global styles
├── script.js               # Client-side JavaScript
├── rail.gif                # Background animation
│
├── BCNF_analysis.md        # Database normalization analysis
├── queries.md              # Sample SQL queries
├── process.md              # Development process notes
├── php.md                  # PHP implementation notes
│
├── document/               # Project documentation
└── screenshot/             # Application screenshots
```

---

## ✨ Features

### 👨‍💼 Admin Panel
- Manage trains — Add, Edit, Delete (`admin_trains.php`)
- Manage stations (`admin_stations.php`)
- Manage train status per date/class (`admin_status.php`)
- View all bookings across users (`admin_bookings.php`)
- Manage registered users (`admin_users.php`)

### 👤 User Dashboard
- Search available trains by route/date (`search.php`)
- Book tickets with seat availability check (`booking.php`)
- View booking history with status (`bookings.php`)
- Manage personal profile (`profile.php`)
- Ticket status: **CNF** (Confirmed) / **WTL** (Waiting List) / **RJD** (Rejected)

### 🔐 Authentication
- Secure password hashing with **bcrypt**
- Session-based authentication
- Role-based access control (Admin / User)
- Login and registration with validation

---

## 🗄️ Database Schema

### Tables

| Table       | Description                                               |
|-------------|-----------------------------------------------------------|
| `USERS`     | User accounts with roles (admin/user)                     |
| `STATION`   | Train stations                                            |
| `TRAIN`     | Train information and routes                              |
| `PASSENGER` | Passenger details linked to users                         |
| `TSTATUS`   | Per-train, per-date, per-class availability and fare      |
| `TICKET`    | Booking records                                           |

All tables are in **BCNF (Boyce-Codd Normal Form)** with proper foreign key relationships. See [`BCNF_analysis.md`](./BCNF_analysis.md) for full normalization details.

---

## 🔑 Demo Credentials

### User Account
| Field    | Value             |
|----------|-------------------|
| Email    | `user@gmail.com`  |
| Password | `user123`         |
| Role     | Book trains, manage passengers |

---

## ☁️ Cloud Database Setup (TiDB Cloud Starter — Free, No Credit Card)

This project connects to a MySQL-compatible **TiDB Cloud Starter** database (migrated from Aiven free trial) using PHP `mysqli` with TLS/SSL via [`db.php`](./db.php).

### Database Details
| Field | Value |
|-------|-------|
| Provider | [TiDB Cloud Starter](https://tidbcloud.com/) (`$0` free tier, no credit card) |
| Database Name | `train_booking` |
| Port | `4000` |
| Connection Type | `Public` (with TLS/SSL) |
| CA Certificate (Render / Debian) | `/etc/ssl/certs/ca-certificates.crt` |

### Setup Steps
1. **Create a free cluster** at [tidbcloud.com](https://tidbcloud.com/) → choose **Starter** (`$0` spending limit) and select a region close to your Render service.
2. **Create the database & tables** in TiDB Cloud **SQL Editor**:
   - First run:
     ```sql
     CREATE DATABASE IF NOT EXISTS train_booking;
     ```
   - Select **`train_booking`** from the database dropdown in the SQL Editor, then paste and run lines `6–132` of [`schema.sql`](./schema.sql) (from `DROP TABLE IF EXISTS TSTATUS;` through the last `CREATE INDEX`).
   - Verify all 6 tables exist:
     ```sql
     SHOW TABLES FROM train_booking;
     ```
     Expected: `PASSENGER`, `STATION`, `TICKET`, `TRAIN`, `TSTATUS`, `USERS`.
3. **Get public connection credentials:** Click **Connect** on your cluster → set **Connection Type** to **`Public`**, OS to **`Debian/Ubuntu/Arch`**, and click **Generate Password** (save it immediately).
4. **Set environment variables on Render** (Dashboard → your service → **Environment**):
   | Variable | Value |
   |----------|-------|
   | `DB_HOST` | Your TiDB public host (e.g. `gateway01.<region>.prod.aws.tidbcloud.com`) |
   | `DB_PORT` | `4000` |
   | `DB_USER` | Your TiDB username including prefix (e.g. `<prefix>.root`) |
   | `DB_PASS` | Your generated TiDB password |
   | `DB_NAME` | `train_booking` |
   *(Optional: `DB_SSL_CA` can override the default CA bundle path `/etc/ssl/certs/ca-certificates.crt`.)*
5. **Deploy & test:** Save changes on Render and open the live app URL. The first query after idle time may take 1–2 seconds as TiDB Cloud Starter wakes from scale-to-zero.

---

## 🚀 Local Setup

### Prerequisites
- PHP 7.4+ (PHP 8.2 used in [`Dockerfile`](./Dockerfile))
- MySQL / MariaDB server (or a TiDB Cloud Starter cluster)
- Apache / Nginx (or built-in PHP server)
- Modern web browser

### Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/JAYASURYA-KK/Railway_Reservation_System.git
   cd Railway_Reservation_System
   ```

2. **Create the database**
   ```bash
   mysql -u root -p < schema.sql
   ```
   *(Database name created: `train_booking`.)*

3. **Set database environment variables**

   All PHP files connect through [`db.php`](./db.php), which reads these environment variables:

   ```bash
   DB_HOST=your_host
   DB_PORT=4000
   DB_USER=your_username
   DB_PASS=your_password
   DB_NAME=train_booking
   ```

4. **Start the server**
   ```bash
   # Using PHP's built-in server
   php -S localhost:8000

   # OR place files in XAMPP htdocs:
   # htdocs/Railway_Reservation_System/
   ```

5. **Open in browser**
   ```
   http://localhost:8000/index.php
   ```

---

## 📋 Booking Status Codes

| Code  | Meaning                              |
|-------|--------------------------------------|
| `CNF` | Confirmed — seat reserved            |
| `WTL` | Waiting List — seat not available    |
| `RJD` | Rejected — booking could not proceed |

---

## 🎨 UI Highlights

- Railway-themed design with responsive layout
- Color-coded booking status badges
- Modal forms for admin operations
- Mobile-friendly with flexbox/grid layouts

**Color Scheme:**
- Primary Blue: `#0066cc`
- Dark Blue: `#004999`
- Success Green: `#4CAF50`
- Danger Red: `#f44336`

---

## 🔮 Future Enhancements

- Payment gateway integration
- Email / SMS booking notifications
- Ticket cancellation and refund processing
- Real-time seat availability updates
- Advanced admin analytics dashboard
- Train schedule management

---

## 📄 License

This project is open source and available for educational and commercial use.

---

**GitHub:** [JAYASURYA-KK/Railway_Reservation_System](https://github.com/JAYASURYA-KK/Railway_Reservation_System)  
**Live Demo:** [railway-reservation-system-rho7.onrender.com](https://railway-reservation-system-rho7.onrender.com/index.php)  
**Version:** 1.0  
**Author:** JAYASURYA-KK
