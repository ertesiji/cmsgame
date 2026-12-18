# GamePortalScript Free CMS VPS install guide

Use this guide when you have a fresh VPS and want to install the CMS from zero.

Files needed in the site root:

- `install.php`
- `free-cms.zip`
- `database.sql`

Do not unzip `free-cms.zip` before running the installer.

## 1. Prepare the VPS

You need:

- a Linux VPS
- web server installed
- PHP 8 or newer
- MySQL or MariaDB
- HTTPS enabled

Typical stacks:

- Ubuntu + Nginx + PHP-FPM + MariaDB
- Ubuntu + Apache + PHP + MySQL

## 2. Upload the files

Upload the files to the web root of the site, for example:

- `/var/www/html`
- `/home/user/public_html`
- your subdomain document root

Then open:

`https://your-domain.com/install.php`

## 3. Create a database

Create one new empty MySQL database on the VPS.

You can do this from a panel or from the MySQL shell.

The database must exist, but it must contain no tables.

Example from shell:

```bash
mysql -u root -p
CREATE DATABASE gps_free;
CREATE USER 'gps_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON gps_free.* TO 'gps_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 4. Open the installer

Open `install.php` in your browser.

The installer checks:

- PHP version
- mysqli extension
- zip extension
- json extension
- write permission on the root folder
- presence of `free-cms.zip`
- presence of `database.sql`

## 5. Fill the form

Enter:

- MySQL host, usually `localhost`
- MySQL port, usually `3306`
- database name
- database username
- database password
- admin username, or leave it blank to auto-generate one from the domain/subdomain
- admin email
- admin password
- confirm password

The site URL is detected automatically from the current domain.

The website title is also detected automatically, but you can change it.
The admin account name is created from the site title, and the username can be generated from the current domain or subdomain.

## 6. Install

Click:

`Test connection and install`

If the install succeeds, the CMS writes the configuration file, creates the admin account, and finishes the setup.

## 7. After install

Delete the installer file from the server after setup:

- `install.php`

Then log in at:

`https://your-domain.com/login`

## 8. If something fails

Check these first:

- the database is empty
- the MySQL user has access to that database
- `free-cms.zip` is uploaded
- `database.sql` is uploaded
- PHP extensions are enabled

If the installer says the database is not empty, create a new empty database and try again.

## 9. PRO note

Free CMS installs with `install.php`.
PRO features are activated later from the dashboard with a valid license.

## 10. Autopost note

Autopost is enabled automatically during install.
Use the Add Cron button only if you need to repair or refresh the link.
If you save it manually, set the cron to run every 1 hour.
