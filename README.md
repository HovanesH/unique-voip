# Unique VoIP — Support Portal (CIT Final Project)

A web-based IT support ticketing system with a **client portal** and an **IT administrator portal**.
Built with HTML5, CSS3, vanilla JavaScript, PHP and MySQL. No frameworks or external services.

> All companies, people, emails and data are fictional. Emails use the reserved `.example` domain.

**Live site:** https://uniquevoip.online

![IT ticket page](docs/screenshots/ticket-admin.png)

| Client dashboard | IT dashboard |
|---|---|
| ![Client dashboard](docs/screenshots/client-dashboard.png) | ![IT dashboard](docs/screenshots/admin-dashboard.png) |

## Tech stack

| Layer | Technology |
|---|---|
| Front end | HTML5, CSS3 (Grid + Flexbox), vanilla JavaScript |
| Back end | PHP 8 with PDO and sessions |
| Database | MySQL — `users`, `tickets`, `ticket_replies` |
| Hosting | Apache on Namecheap shared hosting, SSL (HTTPS) |
| Local development | XAMPP |

---

## Folder structure

```
uniquevoip/
├── index.php          Login page (shared, role-based redirect)
├── dashboard.php      Client dashboard (own tickets + stats)
├── new-ticket.php     Client: submit a ticket
├── admin.php          IT dashboard (all tickets, stats, chart)
├── ticket.php         Ticket details + replies (both roles)
├── logout.php         Ends the session
├── .htaccess          Forces HTTPS when live, security headers
├── includes/
│   ├── config.php     ← database settings (the only file you edit)
│   ├── db.php         PDO database connection
│   ├── functions.php  Sessions, login/role checks, CSRF, helpers
│   ├── header.php     Shared page header
│   └── footer.php     Shared page footer
├── assets/
│   ├── css/style.css
│   ├── js/app.js      Search, filters, form validation
│   └── img/           Logo + favicons
└── database/
    └── uniquevoip.sql Tables + fictional demo data
```

## Run it locally with XAMPP (about 10 minutes)

1. **Install XAMPP** from apachefriends.org (choose the PHP 8.x version).
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
3. **Copy the `uniquevoip` folder** into XAMPP's `htdocs` folder:
   - Windows: `C:\xampp\htdocs\uniquevoip`
   - Mac: `/Applications/XAMPP/htdocs/uniquevoip`
4. **Create the database:**
   - Go to <http://localhost/phpmyadmin>
   - Click **New** (left side) → database name `uniquevoip` → collation `utf8mb4_general_ci` → **Create**
   - With `uniquevoip` selected, click the **Import** tab → **Choose File** → `database/uniquevoip.sql` → **Import** (bottom of page)
   - You should see 3 tables: `users`, `tickets`, `ticket_replies`
5. Open <http://localhost/uniquevoip> and log in with a demo account.

`includes/config.php` is already set for XAMPP's defaults (user `root`, no password).

## Demo accounts (local only)

| Role     | Email                                   | Password      |
|----------|-----------------------------------------|---------------|
| Client   | melissa.carter@summitdental.example     | Client2026!   |
| Client   | derek.owens@pacificauto.example         | Client2026!   |
| Client   | angela.brooks@horizonmedical.example    | Client2026!   |
| Client   | marcus.lee@oaklinefinancial.example     | Client2026!   |
| Client   | sofia.ramirez@westbridge.example        | Client2026!   |
| IT Admin | jordan.reyes@uniquevoip.example         | Admin2026!    |
| IT Admin | priya.nair@uniquevoip.example           | Admin2026!    |

The admin password is changed to a strong private one before the site goes live.

## Quick test checklist

1. Log in as **Melissa (client)**: you see 3 tickets and 4 stat cards.
2. Type in the search box and change the filters: the table filters instantly.
3. Visit `http://localhost/uniquevoip/admin.php`: you're sent back with a "no permission" message.
4. Visit `http://localhost/uniquevoip/ticket.php?id=1004` (another company's ticket): "Ticket not found."
5. Click **New Ticket** and press Submit with empty fields: red error messages appear.
6. Submit a real ticket: you land on the new ticket page with a green confirmation.
7. In a **second browser** (or private window), log in as **Jordan (admin)**: the new ticket is at the top of the list.
8. Reply as Jordan: status becomes **Pending**.
9. Back as Melissa, reply: status becomes **In Progress**.
10. As Jordan, click **Resolve Ticket**: Melissa's Resolved count goes up by one.

**To reset the demo data** (e.g. right before your presentation): import `database/uniquevoip.sql` again.

## Security features (for Q&A)

- **Password hashing:** bcrypt via `password_hash()` / `password_verify()`
- **SQL injection:** every query uses PDO prepared statements
- **XSS:** all user text is printed through `htmlspecialchars()` (`e()` helper)
- **CSRF:** every form carries a secret session token, checked with `hash_equals()`
- **Sessions:** HttpOnly + SameSite cookies, Secure on HTTPS, ID regenerated at login
- **Role checks on the server:** clients can't open `admin.php` or send admin actions
- **Ticket ownership:** clients can only load tickets where `user_id` matches their own
- **Input validation:** JavaScript for instant feedback, PHP re-validates everything
- **Brute-force limit:** 5 failed logins → 60-second lockout
- **`.htaccess`:** blocks direct access to `includes/` and `database/`, forces HTTPS when live
