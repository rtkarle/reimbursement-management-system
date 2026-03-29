# ReimburseApp — Setup Guide

## Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache/Nginx with mod_rewrite (or XAMPP/WAMP/Laragon)

---

## Step 1 — Database Setup

```sql
-- Run schema.sql in your MySQL client or phpMyAdmin
mysql -u root -p < reimbursement/schema.sql
```

This creates the `reimbursement_db` database with all tables and seeds:
- Default admin user: `admin@company.com` / `admin123`
- 6 expense categories
- 1 default workflow (Manager → Finance → Director)

---

## Step 2 — Configure Database

Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'reimbursement_db');
```

---

## Step 3 — Web Server

### XAMPP / WAMP
Place the `reimbursement/` folder inside `htdocs/` (XAMPP) or `www/` (WAMP).
Access at: `http://localhost/reimbursement/`

### Apache VirtualHost
```apache
<VirtualHost *:80>
    DocumentRoot "/path/to/reimbursement"
    ServerName reimburse.local
</VirtualHost>
```

---

## Step 4 — Uploads Directory

The app auto-creates `uploads/` on first receipt upload.
Ensure the web server has write permission:
```bash
chmod 755 reimbursement/uploads/
```

---

## Step 5 — First Login & Setup

1. Login as `admin@company.com` / `admin123`
2. Go to **Manage Users** → create employees, managers, finance, director, CFO users
3. Assign managers to employees
4. Go to **Workflows** → create or customize approval workflows
5. Employees can now log in and submit expenses

---

## Role Capabilities

| Role     | Submit | My Expenses | Approve | Admin | Reports |
|----------|--------|-------------|---------|-------|---------|
| Employee | ✓      | ✓           |         |       |         |
| Manager  | ✓      | ✓           | ✓       |       |         |
| Finance  | ✓      | ✓           | ✓       |       |         |
| Director | ✓      | ✓           | ✓       |       |         |
| CFO      | ✓      | ✓           | ✓       |       |         |
| Admin    | ✓      | ✓           | ✓       | ✓     | ✓       |

---

## Approval Logic

1. **Sequential**: Steps execute in order (Manager → Finance → Director)
2. **Threshold auto-approve**: If ≥60% of approvers approve → auto-approved
3. **Trigger approver**: Mark any step as "auto-approve trigger" (e.g. CFO) — their approval immediately approves the expense
4. **Rejection**: Any single rejection immediately rejects the expense

---

## File Structure

```
reimbursement/
├── config/db.php              # DB connection
├── auth/logout.php            # Logout handler
├── api/approval_engine.php    # Core approval logic
├── includes/
│   ├── auth_check.php         # Session/role guards
│   ├── header.php             # HTML head + navbar
│   ├── sidebar.php            # Navigation sidebar
│   └── footer.php             # Scripts + closing tags
├── pages/
│   ├── dashboard.php          # Role-aware dashboard
│   ├── submit_expense.php     # Expense submission form
│   ├── my_expenses.php        # Employee expense list
│   ├── approve_expense.php    # Approver queue
│   ├── expense_detail.php     # Expense + timeline view
│   ├── admin.php              # User management
│   ├── workflows.php          # Workflow builder
│   └── reports.php            # Analytics (admin)
├── assets/
│   ├── style.css              # Custom styles
│   └── app.js                 # UI helpers
├── uploads/                   # Receipt files (auto-created)
├── schema.sql                 # Database schema + seed data
└── index.php                  # Login page
```
