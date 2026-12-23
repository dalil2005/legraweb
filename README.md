<div align="center">

<img src="legra-admin/assets/images/logo.png" alt="LEGRA logo" width="140">

# 🌾 LEGRA

### Warehouse & Grain Management System

**Monitor capacity · Organize zones · Manage appointments · See the big picture**

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap_5.1.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)

![Status](https://img.shields.io/badge/status-in_development-orange?style=flat-square)
![Deliveries](https://img.shields.io/badge/deliveries_module-under_construction-yellow?style=flat-square)

[Features](#-features) •
[Architecture](#-architecture) •
[Quick Start](#-quick-start) •
[Roles](#-user-roles) •
[Security](#-security) •
[Roadmap](#-current-limitations)

</div>

---

## 📖 Overview

**LEGRA** is a PHP web application for managing grain warehouses and their daily operations. It gives **system administrators** and **warehouse administrators** separate workflows for tracking capacity, organizing storage zones, handling farmer appointments and reviewing operational reports.

## ✨ Features

```mermaid
mindmap
  root((LEGRA))
    Dashboard
      Summary cards
      Recent appointments
    Users
      Two admin roles
      Session timeout
      Login lockout
    Warehouses
      Capacity tracking
      Storage zones
    Appointments
      Filter and confirm
      Missed visits
    Reports
      Utilization
      Trends
      Farmer activity
```

<table>
<tr>
<td width="50%" valign="top">

### 📊 Dashboard
- Warehouse and appointment overview
- Summary cards for key figures
- Recent appointment information

</td>
<td width="50%" valign="top">

### 🔐 Users & Roles
- Login and logout
- `system_admin` and `warehouse_admin` roles
- Administrator account management
- Session timeout and login lockout

</td>
</tr>
<tr>
<td valign="top">

### 🏭 Warehouses
- Records with location, admin and capacity
- Occupancy and utilization status
- Zones with code, name, grain type, capacity and status
- Zone totals can't exceed warehouse capacity

</td>
<td valign="top">

### 📅 Appointments
- Filter by status, warehouse and date range
- Farmer and warehouse details
- Confirm and update statuses
- Missed appointment view

</td>
</tr>
<tr>
<td valign="top">

### 📈 Reports & Analytics
- Appointment reports
- Warehouse utilization and farmer activity
- Capacity, trend and grain distribution statistics
- Performance summaries

</td>
<td valign="top">

### 🕒 Warehouse Activity
- Activity for the assigned warehouse
- Date range filtering
- Appointment summaries
- Recent activity

</td>
</tr>
</table>

## 🏗 Architecture

```mermaid
flowchart LR
    U(["👤 Administrator"]) --> B["🖥️ Browser<br/>HTML · CSS · JS<br/>Bootstrap · Chart.js"]
    B <-->|HTTP| P["⚙️ PHP application"]
    P --> A{"🔐 Session and<br/>role check"}
    A --> M["📦 Modules<br/>Warehouses · Appointments<br/>Reports · Statistics"]
    M <-->|PDO| D[("🗄️ MySQL<br/>legra_db")]
    C["🌐 CDNs"] -.->|frontend assets| B
```

### 🔑 Access flow

```mermaid
flowchart TD
    L["Login page"] --> K{"Locked out?"}
    K -- Yes --> W["Wait for lockout to end"]
    K -- No --> V{"Valid credentials?"}
    V -- No --> L
    V -- Yes --> R{"Role?"}
    R -- system_admin --> S["System dashboard"]
    R -- warehouse_admin --> H["Warehouse dashboard"]
```

### 🗃 Data model (conceptual)

> [!NOTE]
> This diagram is an **illustration inferred from the features**, not the real schema. No SQL file is included, and the application may use additional tables.

```mermaid
erDiagram
    USERS |o--o{ WAREHOUSES : administers
    WAREHOUSES ||--o{ WAREHOUSE_ZONES : contains
    WAREHOUSES ||--o{ APPOINTMENTS : receives
    APPOINTMENTS ||--o{ DELIVERIES : "may produce"
    USERS ||--o{ LOGIN_ATTEMPTS : "linked to"
```

## 👥 User Roles

```mermaid
flowchart LR
    SA(["🛡️ system_admin"]) --> A1["System dashboard"]
    SA --> A2["Admin management"]
    SA --> A3["Warehouses"]
    SA --> A4["Appointments"]
    SA --> A5["Reports and statistics"]
    WA(["🏭 warehouse_admin"]) --> B1["Assigned warehouse"]
    WA --> B2["Zones and capacity"]
    WA --> A4
    WA --> B3["Warehouse activity"]
```

Access is enforced through PHP sessions and role checks.

## 🧰 Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP |
| **Database** | MySQL / MariaDB |
| **Data access** | PHP Data Objects (PDO) |
| **Frontend** | HTML, CSS, JavaScript |
| **UI** | Bootstrap 5.1.3, Bootstrap Icons |
| **Charts** | Chart.js |
| **Font** | Poppins (Google Fonts) |

> [!TIP]
> Some libraries load from CDNs. You need an internet connection unless you configure local copies.

## 🚀 Quick Start

### Requirements

- A web server with PHP support (for example, Apache)
- MySQL or MariaDB
- PHP PDO with the MySQL driver enabled
- A browser with JavaScript enabled

### 1️⃣ Clone

```bash
git clone https://github.com/dalil2005/legraweb.git
cd legraweb
```

With XAMPP on Windows, place the folder in `htdocs`, for example `C:\xampp\htdocs\legraweb\`.

### 2️⃣ Create the database

```sql
CREATE DATABASE legra_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

> [!IMPORTANT]
> **No schema or SQL dump is included.** Obtain the matching schema and any initial data separately. The app expects tables for users, login attempts, warehouses, warehouse zones, appointments and deliveries, among others.

### 3️⃣ Configure the connection

Edit `legra-admin/config/database.php`:

```php
private $host = "localhost";
private $db_name = "legra_db";
private $username = "root";
private $password = "";
```

### 4️⃣ Run

Start Apache and MySQL, then open the address below and sign in with an account from your database.

```text
http://localhost/legraweb/legra-admin/
```

## ⚙️ Configuration

| Setting | Location |
|---|---|
| Session timeout (currently 1 hour) | `config/constants.php` |
| Login attempt limit and lockout duration | `config/constants.php` |
| Database connection | `config/database.php` |
| Styles | `assets/css/style.css` |
| Scripts | `assets/js/script.js` |

## 📂 Project Structure

<details>
<summary><b>Click to expand the file tree</b></summary>

```text
legraweb/
└── legra-admin/
    ├── activity/
    │   └── index.php
    ├── admins/
    │   └── manage.php
    ├── appointments/
    │   ├── confirm.php
    │   ├── index.php
    │   ├── missed.php
    │   └── update_status.php
    ├── assets/
    │   ├── css/style.css
    │   ├── images/logo.png
    │   └── js/script.js
    ├── config/
    │   ├── constants.php
    │   ├── database.php
    │   └── paths.php
    ├── deliveries/
    │   └── dashboard.php        # 🚧 under construction
    ├── includes/
    │   ├── auth_check.php
    │   ├── footer.php
    │   ├── header.php
    │   └── sidebar.php
    ├── reports/
    │   └── index.php
    ├── statistics/
    │   └── dashboard.php
    ├── warehouse/
    │   ├── capacity.php
    │   ├── manage.php
    │   └── toggle_zone.php
    ├── warehouses/
    │   ├── capacity.php
    │   ├── index.php
    │   ├── manage.php
    │   └── toggle_zone.php
    ├── dashboard.php
    ├── dashboard_warehouse.php
    ├── index.php
    ├── profile.php
    ├── register.php
    └── logout.php
```

</details>

## 🛡 Security

> [!CAUTION]
> The current registration page gives every newly registered account the **`system_admin`** role. Restrict or remove public registration **before** deploying.

- [ ] Restrict public administrator registration
- [ ] Use strong, unique administrator passwords
- [ ] Keep database credentials outside the source code, and never use development credentials in production
- [ ] Enable HTTPS and apply proper server permissions
- [ ] Hide database errors and diagnostic or setup scripts from visitors

## 🚧 Current Limitations

| Item | Status |
|---|---|
| Delivery recording page | 🚧 Under construction |
| Database schema / seed SQL | ❌ Not included in this repository snapshot |

## 🤝 Contributing

Found an issue or want to help? Open an issue or submit a pull request.

## 👨‍💻 Author

**Dalil Kaddour Cherif Zakaria Dalil**
GitHub: [@dalil2005](https://github.com/dalil2005)

---

<div align="center">

**🌾 LEGRA**: smarter grain warehouse management

⭐ If you find this project useful, give it a star!

</div>
