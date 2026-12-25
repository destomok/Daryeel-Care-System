<div align="center">
<p align="center">
  <img src="./banner.svg" alt="Daryeel Care System Banner" width="100%">
</p>

<br>

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS](https://img.shields.io/badge/CSS-1572B6?style=for-the-badge&logo=css&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

**A clinic appointment system for patients, doctors and the clinic admin.**

[✨ Features](#-features) · [🚀 Quick start](#-quick-start) · [🗄️ Database](#️-database) · [🔒 Security](#-security)

</div>

---

## ✨ Features

<table>
<tr>
<th width="33%">🧑 Patient</th>
<th width="33%">🩺 Doctor</th>
<th width="33%">🛠️ Admin</th>
</tr>
<tr valign="top">
<td>

- Register and log in by phone
- Book a free time slot
- Cancel with a reason
- View visits and lab results

</td>
<td>

- See today’s appointments
- Record diagnosis and prescription
- Mark no-shows
- Upload lab files (PDF, JPG, PNG)

</td>
<td>

- Manage departments
- Add, edit and deactivate doctors
- Set working schedules
- See today’s numbers

</td>
</tr>
</table>

## 🔄 How a visit works

```mermaid
flowchart LR
    A([🛠️ Admin sets schedule]):::admin --> B([🧑 Patient books]):::patient
    B --> C([🩺 Doctor records visit]):::doctor
    C --> D([🧪 Lab result added]):::doctor
    D --> E([📋 Patient sees history]):::patient
    B -.-> X([❌ Cancelled or no-show]):::stop
    classDef admin fill:#7c3aed,color:#fff,stroke:#5b21b6
    classDef patient fill:#0891b2,color:#fff,stroke:#155e75
    classDef doctor fill:#0f766e,color:#fff,stroke:#115e59
    classDef stop fill:#e11d48,color:#fff,stroke:#9f1239
```

### 📏 Booking rules

| Rule | What it means |
|:--|:--|
| 📅 Date window | Today up to 30 days ahead |
| ⏰ Working hours | Only inside the doctor’s schedule |
| 🚫 No double booking | One active booking per doctor and time |
| ↩️ Cancelling | Only before the appointment time, and it frees the slot |
| 📝 Visit record | One per appointment |

## 🚀 Quick start

> [!IMPORTANT]
> The project folder must be named **`daryeelcare`** inside `htdocs`. To use another name, change `BASE_URL` in `includes/config.php`.

**1. Clone into XAMPP** (default Windows path shown)

```bash
cd C:\xampp\htdocs
git clone https://github.com/destomok/Daryeel-Care-System.git daryeelcare
```

**2. Start** Apache and MySQL in the XAMPP Control Panel.

**3. Import the database** in [phpMyAdmin](http://localhost/phpmyadmin), in this order:

1. `database/daryeelcare_db.sql`
2. `database/phase2_departments.sql`
3. `database/phase3_tables.sql`

**4. Set the admin and doctor password.** Generate a hash:

```bash
C:\xampp\php\php.exe -r "echo password_hash('ChooseYourPassword', PASSWORD_DEFAULT);"
```

Then run this in phpMyAdmin, pasting your hash:

```sql
UPDATE daryeelcare_db.users
SET password_hash = 'PASTE_HASH_HERE'
WHERE phone IN ('0907000001', '0907000002');
```

**5. Open** <http://localhost/daryeelcare/>

| Role | Phone |
|:--|:--|
| 🟣 Admin | `0907000001` |
| 🟢 Doctor | `0907000002` |
| 🔵 Patient | Register your own |

> [!TIP]
> Log in as admin and add a doctor schedule first. Without one, patients see no free times.

## 🗄️ Database

```mermaid
erDiagram
    users ||--o| patients : is
    users ||--o| doctors : is
    departments ||--o{ doctors : has
    doctors ||--o{ doctor_schedules : works
    doctors ||--o{ appointments : receives
    patients ||--o{ appointments : books
    appointments ||--o| visits : becomes
    visits ||--o{ lab_results : includes
```

## 📁 Project structure

```text
daryeelcare/
├── 🏠 index.php        Home page
├── 🎨 assets/css/      Styles
├── 🗄️ database/        SQL files
├── 🧩 includes/        Config, database, auth, layout
├── 📄 pages/
│   ├── admin/          Departments, doctors, schedules
│   ├── doctor/         Today, visits, lab results
│   └── patient/        Booking, appointments, history
└── 📎 uploads/         Lab result files
```

## 🔒 Security

| ✅ In place | How |
|:--|:--|
| Password hashing | `password_hash()` and `password_verify()` |
| SQL injection protection | PDO prepared statements |
| XSS protection | Output escaping with `e()` |
| CSRF protection | Token checked on data-changing requests |
| Role-based access | `require_role()` on private pages |
| Safer uploads | Size and type checks, random names, PHP execution off |

> [!WARNING]
> This setup is for local development. Before going live, set `DEV_MODE` to `false`, use a strong database password, and put lab files behind a login check, since anyone with a file’s link can currently open it.

---

<div align="center">

**Made with 💚 for better clinic care in Galkacyo**

</div>
