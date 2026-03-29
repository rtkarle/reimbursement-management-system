# ReimburseApp — Enterprise Expense Reimbursement System

> A production-grade, multi-role expense reimbursement management system built with PHP, MySQL, and vanilla JavaScript. Designed to feel like a real SaaS product — not a college project.

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-blue?style=flat-square)

---

## Screenshots

| Login | Dashboard | Pending Approvals |
|-------|-----------|-------------------|
| Blue/white split-panel auth | Role-aware KPI cards + charts | Card-based approval queue |

---

## Features

### Authentication & Company Setup
- **Auto company creation** on first signup — first user becomes Admin
- Secure login with **brute-force protection** (10 attempts / 15 min per IP)
- Session fixation prevention, CSRF tokens, HttpOnly cookies
- Password hashing with `PASSWORD_DEFAULT` (bcrypt)
- 30-minute session timeout with redirect

### Role-Based Access Control
| Role | Permissions |
|------|-------------|
| **Admin** | Create/manage users, assign roles, configure workflows, view all expenses, audit log |
| **Manager** | Approve/reject expenses assigned to them, view team expenses |
| **Finance** | Finance-level approval step |
| **Director** | Director-level approval step |
| **CFO** | Can be set as auto-approve trigger (instant approval) |
| **Employee** | Submit expenses, track own history |

### Expense Management
- Submit with: Amount, Currency, Category, Date, Description, Receipt (JPG/PNG/PDF)
- Multi-currency support with **live conversion** via [ExchangeRate API](https://www.exchangerate-api.com)
- Drag & drop receipt upload with image preview
- Duplicate detection flag

### Multi-Level Sequential Approval Workflow
- Admin defines dynamic approval steps (e.g. Manager → Director → Finance)
- Expense moves to next approver **only after** current approver acts
- Steps stored as `pending` / `waiting` / `approved` / `rejected`
- Full approval timeline visible on expense detail page

### Conditional Approval Logic
- **Percentage rule**: e.g. 60% of approvers approve → auto-approved
- **Trigger approver**: e.g. CFO approves → instant approval regardless of other steps
- **Hybrid**: combine both rules

### OCR Receipt Scanning
- Upload a receipt → auto-extract Amount, Date, Vendor
- Uses [OCR.space API](https://ocr.space/ocrapi) (free tier included)
- One-click "Apply to Form" fills fields automatically

### Currency System
- Country select on signup → default company currency set automatically
- Live conversion on expense submission
- All amounts shown in company base currency for approvers
- APIs: [restcountries.com](https://restcountries.com/v3.1/all) + [exchangerate-api.com](https://api.exchangerate-api.com/v4/latest/)

### Audit Logging
- Every action logged: expense submitted, approved, rejected, user created, etc.
- Immutable `audit_logs` table with IP address + user agent
- Admin-only audit log viewer with pagination

### Premium UI
- Blue & white SaaS-style design
- Dark mode toggle (persisted in localStorage)
- Animated KPI cards with counter animations
- Toast notifications replacing Bootstrap alerts
- Responsive — mobile sidebar collapses
- Chart.js monthly trend + category breakdown charts

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.1+ (no framework) |
| Database | MySQL 8.0+ |
| Frontend | Bootstrap 5.3, Chart.js 4, Vanilla JS |
| Fonts | Inter (Google Fonts) |
| Icons | Bootstrap Icons 1.11 |
| Architecture | MVC (Controllers / Models / Views / Services) |

---

## Project Structure

```
reimbursement/
├── api/                    # Standalone API endpoints
│   ├── approval_engine.php # Backward-compat shim
│   ├── convert.php         # Currency conversion endpoint
│   ├── currency.php        # Country/currency fetch + cache
│   ├── ocr.php             # OCR receipt scanning
│   └── receipt.php         # Secure file server for receipts
│
├── app/
│   ├── Models/             # PDO-based data models
│   │   ├── BaseModel.php
│   │   ├── ApprovalModel.php
│   │   ├── ExpenseModel.php
│   │   ├── UserModel.php
│   │   └── WorkflowModel.php
│   └── Services/           # Business logic layer
│       ├── ApprovalService.php   # Core approval engine
│       ├── AuditService.php      # Audit logging
│       └── ExpenseService.php    # Expense submission + validation
│
├── assets/
│   ├── style.css           # Complete blue/white theme
│   └── app.js              # Dark mode, toasts, charts, drag-drop
│
├── auth/
│   ├── logout.php
│   └── signup.php          # Company + Admin auto-creation
│
├── config/
│   ├── app.php             # App constants
│   └── db.php              # PDO singleton
│
├── controllers/            # MVC controllers
│   ├── AdminController.php
│   ├── ApprovalController.php
│   ├── BaseController.php
│   ├── DashboardController.php
│   └── ExpenseController.php
│
├── includes/               # Shared layout partials
│   ├── auth_check.php      # Session guards + CSRF + flash
│   ├── footer.php
│   ├── header.php          # Navbar with notifications
│   └── sidebar.php         # Role-based navigation
│
├── pages/                  # Page entry points (thin controllers)
│   ├── admin.php
│   ├── all_expenses.php
│   ├── approval_history.php
│   ├── approve_expense.php
│   ├── audit_log.php
│   ├── dashboard.php
│   ├── expense_detail.php
│   ├── my_expenses.php
│   ├── profile.php
│   ├── reports.php
│   ├── submit_expense.php
│   └── workflows.php
│
├── views/                  # HTML view templates
│   ├── admin/users.php
│   ├── approvals/history.php
│   ├── approvals/queue.php
│   ├── expenses/admin_list.php
│   ├── expenses/detail.php
│   ├── expenses/list.php
│   ├── expenses/submit.php
│   └── dashboard.php
│
├── uploads/                # Receipt files (gitignored)
│   └── .gitkeep
│
├── bootstrap.php           # App entry point (loads config + auth)
├── index.php               # Login page
├── schema.sql              # Full DB schema + seed data
├── setup.php               # One-time DB setup script
├── .env.example            # Environment variable template
└── README.md
```

---

## Quick Start

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Apache with `mod_rewrite` (XAMPP recommended for local dev)

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/reimbursement.git
cd reimbursement
```

### 2. Place in web server root

For XAMPP:
```
C:\xampp\htdocs\reimbursement\
```

For Linux/Mac:
```
/var/www/html/reimbursement/
```

### 3. Configure the application

Copy the example config:
```bash
cp .env.example .env
```

Edit `config/app.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'reimbursement_db');
define('APP_URL', '/reimbursement');
define('BASE_CURRENCY', 'USD');
```

### 4. Run database setup

Open in browser:
```
http://localhost/reimbursement/setup.php
```

This will:
- Create the `reimbursement_db` database
- Run all table migrations
- Seed the default admin user
- Create a default approval workflow

### 5. Log in

```
URL:      http://localhost/reimbursement/
Email:    admin@company.com
Password: admin123
```

> ⚠️ **Change the default password immediately after first login.**

### 6. Delete setup.php

```bash
rm setup.php
```

---

## Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@company.com` | `admin123` |

Create additional users from **Admin → Manage Users**.

---

## Workflow Setup

1. Go to **Admin → Workflows**
2. Create a workflow with steps: `Manager → Director → Finance`
3. Set auto-approve threshold (default: 60%)
4. Optionally mark CFO as auto-approve trigger
5. Employees select this workflow when submitting expenses

---

## API Integrations

### Currency & Countries
```
GET https://restcountries.com/v3.1/all?fields=name,currencies
GET https://api.exchangerate-api.com/v4/latest/{BASE_CURRENCY}
```
Both are cached in the `currency_cache` table (countries: 24h, rates: 1h).

### OCR Receipt Scanning
Uses [OCR.space](https://ocr.space/ocrapi) free API.

Replace the key in `api/ocr.php`:
```php
$apiKey = 'your_ocr_space_api_key';
```

Free tier: 25,000 requests/month.

---

## Security

- **SQL Injection**: All queries use PDO prepared statements
- **XSS**: All output escaped with `htmlspecialchars()`
- **CSRF**: Token validation on every POST request
- **Brute Force**: Login attempts tracked per IP (10/15min limit)
- **Session Fixation**: `session_regenerate_id(true)` on login
- **File Upload**: MIME type validation, extension whitelist, 5MB limit
- **Access Control**: Role-based guards on every page and controller
- **Secure Cookies**: HttpOnly, SameSite=Strict, Secure (on HTTPS)

---

## Database Schema

Key tables:

| Table | Purpose |
|-------|---------|
| `companies` | Multi-tenant root |
| `users` | All roles, manager hierarchy |
| `expenses` | Core expense records |
| `workflows` | Approval workflow templates |
| `workflow_steps` | Ordered steps per workflow |
| `approvals` | Per-step approval records (pending/waiting/approved/rejected) |
| `approval_rules` | Conditional rules (percentage/trigger/hybrid) |
| `audit_logs` | Immutable action log |
| `currency_cache` | Cached API responses |
| `login_attempts` | Brute-force tracking |

---

## Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'Add: your feature description'`
4. Push to the branch: `git push origin feature/your-feature`
5. Open a Pull Request

### Commit Convention
```
Add:    new feature
Fix:    bug fix
Update: change to existing feature
Remove: deleted code/file
Docs:   documentation only
Style:  formatting, no logic change
```

---

## Roadmap

- [ ] Email notifications on approval/rejection
- [ ] PDF export for expense reports
- [ ] Mobile app (React Native)
- [ ] Slack/Teams webhook integration
- [ ] Two-factor authentication
- [ ] Bulk expense import (CSV)
- [ ] Manager dashboard with team analytics

---

## License

MIT License — see [LICENSE](LICENSE) for details.

---

## Acknowledgements

- [Bootstrap](https://getbootstrap.com) — UI framework
- [Chart.js](https://www.chartjs.org) — Charts
- [Bootstrap Icons](https://icons.getbootstrap.com) — Icons
- [OCR.space](https://ocr.space) — Receipt OCR API
- [ExchangeRate-API](https://www.exchangerate-api.com) — Currency rates
- [RestCountries](https://restcountries.com) — Country/currency data
