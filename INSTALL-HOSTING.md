# GamePortalScript Free CMS install guide

Use this guide for normal hosting accounts and shared hosting.

Files needed in the site root:

- `install.php`
- `free-cms.zip`
- `database.sql`

Do not unzip `free-cms.zip` before running the installer.

## 1. Upload the files

Place the files in the web root of the site, for example:

- `public_html`
- `www`
- `htdocs`

Then open:

`https://your-domain.com/install.php`

## 2. Create a database

Create one new empty MySQL database in your hosting panel.

The database must exist, but it must contain no tables.

### cPanel

1. Open MySQL Databases.
2. Create a new database.
3. Create a new database user.
4. Add the user to the database.
5. Give the user All Privileges.

### Plesk

1. Open Databases.
2. Add a database.
3. Create a database user.
4. Give the user full access to that database.

### DirectAdmin

1. Open MySQL Management.
2. Create a new database.
3. Create a database user and password.
4. Add the user to the database.
5. Give full permissions.

## 3. Open the installer

Open `install.php` in your browser.

The installer checks:

- PHP version
- mysqli extension
- zip extension
- json extension
- write permission on the root folder
- presence of `free-cms.zip`
- presence of `database.sql`

## 4. Fill the form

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

## 5. Install

Click:

`Test connection and install`

If the install succeeds, the CMS writes the configuration file, creates the admin account, and finishes the setup.

## 6. After install

Delete the installer file from the server after setup:

- `install.php`

Then log in at:

`https://your-domain.com/login`

## 7. If something fails

Check these first:

- the database is empty
- the MySQL user has access to that database
- `free-cms.zip` is uploaded
- `database.sql` is uploaded
- PHP extensions are enabled

If the installer says the database is not empty, create a new empty database and try again.

## 8. PRO note

Free CMS installs with `install.php`.
PRO features are activated later from the dashboard with a valid license.

## 9. Autopost note

Autopost is enabled automatically during install.
Use the Add Cron button only if you need to repair or refresh the link.
If you save it manually, set the cron to run every 1 hour.
