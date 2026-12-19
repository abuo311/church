CHURCH WEBSITE + MANAGEMENT SYSTEM (PHP 8+ / MySQL)

SETUP
1. Create an empty MySQL database (e.g. church_db).
2. Edit config.php with your database details.
3. Upload/copy everything to your web root; make the uploads/ folder writable.
4. Open /install.php, create the admin account, then DELETE install.php.
5. Log in at /admin/.  New tables are created automatically on upgrade.

MODULES
Public: News (daily/weekly/special, with images), Events, Gallery, Branches.
Admin:  Members, Attendance, Events, Income & Expenses, Reports, News, Gallery,
        Site Settings, Districts & Branches, Users & Roles.
Roles:  Administrator | Secretary | Treasurer | District Minister (view-only, own district) | Catechist (own branch).
