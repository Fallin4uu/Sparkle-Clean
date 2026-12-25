# SparkleClean

The website of a cleaning company in Dhaka. Customers see their price, book a visit and choose their cleaner. Staff run the whole business from the admin area.

Built with plain PHP, MariaDB, CSS and JavaScript. No framework and nothing to compile.

## What it does

**Everybody**
- Wipes a dusty window clean on the first page, with a mouse, a finger or one click.
- Sees the price change with the service, the number of rooms and the extras.

**Customers**
- Book a day and time. Only times with a free cleaner are offered, and a cleaner can be chosen by name.
- See who is coming, and move or cancel the visit without writing to anybody.
- Review a finished visit, book the same one again, and keep their address and password up to date.

**Staff**
- Confirm visits and assign cleaners. The site refuses two visits at the same time for one cleaner.
- Check the NID photos of new customers. The photos are deleted as soon as the check is done.
- Change services, prices, extras and the team, and see what was earned this month.
- Read messages, remove reviews, suspend accounts, and make one-time password links.

**Security**
- Passwords are hashed, every form carries a token, and every query is a prepared statement.
- The server works out every price again, so a changed page cannot change it.
- After several wrong passwords an account's login pauses for a while.
- NID photos cannot be opened by address. Only an admin can see them.

## Run it on your computer

1. Install [XAMPP](https://www.apachefriends.org/) and start Apache and MySQL.
2. Put this folder in `htdocs`, for example `C:/xampp/htdocs/sparkle-clean`.
3. Open http://localhost/phpmyadmin, choose **Import**, and import `sparkle_clean.sql`.
   If you already have an older `sparkle_clean` database, import `upgrade.sql` instead. It keeps your data.
4. Open http://localhost/sparkle-clean

The connection settings are at the top of `includes/app.php` and already match a new XAMPP installation.

## Demo accounts

| Role | Login | Password | Page |
| --- | --- | --- | --- |
| Customer | demo@example.com | demo1234 | `login.php` |
| Admin | admin | admin123 | `admin_login.php` |

Every person, price, visit and review in the database is a sample. Change these passwords before you put the site online.

## Where things are

| Folder or file | What is in it |
| --- | --- |
| `includes/app.php` | Database, prices, free times and other shared code |
| `includes/layout.php` | The top bar, footer and drawings |
| `style.css`, `site.js` | All styling and interaction |
| `api/` | The scripts that forms are sent to |
| `admin_dashboard.php` | The admin area |

## Not included

- The site sends no email or text message.
- No online payment. Customers pay after the visit.

Designed and built by [Ashfaq Rahman Khan Araf](https://ashfaqaraf.github.io).
