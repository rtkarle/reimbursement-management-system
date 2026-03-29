# Contributing to ReimburseApp

Thank you for your interest in contributing! Here's how to get started.

## Development Setup

1. Fork and clone the repo
2. Set up XAMPP (PHP 8.1+, MySQL 8.0+)
3. Copy `.env.example` → edit `config/app.php`
4. Run `http://localhost/reimbursement/setup.php`
5. Log in with `admin@company.com` / `admin123`

## Code Style

- PHP: PSR-12 coding standard
- Use prepared statements for all DB queries — no raw interpolation
- Escape all output with `htmlspecialchars()`
- Controllers stay thin — business logic goes in Services
- Models only handle DB operations

## Commit Messages

```
Add:    new feature or file
Fix:    bug fix
Update: change to existing feature
Remove: deleted code or file
Docs:   documentation only
Style:  CSS/formatting, no logic change
Refactor: code restructure, no behavior change
```

## Pull Request Checklist

- [ ] No syntax errors (`php -l filename.php`)
- [ ] No hardcoded credentials
- [ ] All user input sanitized / validated
- [ ] CSRF token on all POST forms
- [ ] Role-based access check on new pages
- [ ] `uploads/` directory not committed
- [ ] `setup.php` not included in PR

## Reporting Bugs

Open an issue with:
- PHP version
- MySQL version
- Steps to reproduce
- Expected vs actual behavior
- Error message (from Apache error log if blank page)
