# Set up the `food_rescue` clone

These examples assume XAMPP is installed at `C:\xampp` and this checkout is at `C:\xampp\htdocs\food_rescue`. Use a separate MariaDB instance on `127.0.0.1:33319`; the older FoodRescueSimple app uses port `33318` and a different schema with the same database name.

## Start a fresh local instance

1. Start **Apache** from the XAMPP Control Panel. Use [http://127.0.0.1/food_rescue/](http://127.0.0.1/food_rescue/) if Apache is on port 80; otherwise include its port. Apache must honor the project's `.htaccess` files. Enable PHP's `pdo_mysql`, `mbstring`, and `fileinfo` extensions. To allow the full 3 MB photo size, set `upload_max_filesize` to `3M` or more and `post_max_size` above `3M` in `C:\xampp\php\php.ini`, then restart Apache.
2. If you have not created this clone's database instance yet, initialize a **new** data directory in PowerShell. Choose a unique root password at the prompt:

   ```powershell
   $rootPassword = Read-Host 'Choose a root password for the food_rescue instance' -AsSecureString
   try {
       & 'C:\xampp\mysql\bin\mysql_install_db.exe' '--datadir=C:\xampp\food_rescue-local-data' '--port=33319' `
           "--password=$([System.Net.NetworkCredential]::new('', $rootPassword).Password)"
   } finally {
       $rootPassword.Dispose()
   }
   ```

3. Start the server in its own PowerShell window. Run just this command on later starts:

   ```powershell
   & 'C:\xampp\mysql\bin\mysqld.exe' --no-defaults --basedir=C:/xampp/mysql `
       --datadir=C:/xampp/food_rescue-local-data --port=33319 --bind-address=127.0.0.1 --console
   ```

4. From a second PowerShell window, open the SQL client:

   ```powershell
   Set-Location 'C:\xampp\htdocs\food_rescue'
   & 'C:\xampp\mysql\bin\mysql.exe' --no-defaults --protocol=TCP --host=127.0.0.1 --port=33319 --user=root --password
   ```

   Run the following **once** on the fresh instance. Replace `REPLACE_WITH_A_UNIQUE_PASSWORD` with a password for the application database user, separate from the database root password.

   ```sql
   SOURCE database/food_rescue_simple_db.sql
   CREATE USER 'food_rescue_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE ON food_rescue_simple_db.* TO 'food_rescue_app'@'127.0.0.1';
   ```

5. Copy `config/local.example.php` to `config/local.php`. Keep the host `127.0.0.1` and port `33319`, set `user` to `food_rescue_app`, and enter its database password. Set `timezone` to the community time zone if it differs from UTC. Open the site and check that **Find food** loads.

To stop this database cleanly:

```powershell
& 'C:\xampp\mysql\bin\mysqladmin.exe' --no-defaults --protocol=TCP --host=127.0.0.1 --port=33319 --user=root --password shutdown
```

## Create the first administrator

Public registration creates donor accounts. To create the administrator, run this from `C:\xampp\htdocs\food_rescue` while the database is running. Choose a password of at least 12 characters and at most 72 bytes.

```powershell
$adminPassword = Read-Host 'Choose the application administrator password' -AsSecureString
try {
    $env:FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $adminPassword).Password
    & 'C:\xampp\php\php.exe' 'tools\setup-admin.php' 'admin@example.invalid' 'Demo Administrator' '0001234567'
} finally {
    Remove-Item Env:FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    $adminPassword.Dispose()
}
```

The CLI refuses to create a second administrator. Use the same **Log in** page as donors.

## Hosted container

The repository includes `Dockerfile` and `docker-entrypoint.sh` for the hosted app. Provide a fresh database and set `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD` on the app service. Set `APP_TIMEZONE` if needed. The database user needs permission to create the tables and view as well as read and write the application's data. The entrypoint runs `tools/init-db.php` before starting Apache on `PORT` (default `8080`). Startup stops if schema initialization fails. Create the administrator with `php tools/setup-admin.php <email> <full-name> <contact-number>` in the app environment after setting `FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD` for that command.

Keep `config/local.php`, passwords, logs, sessions, and uploaded user photos out of the shared repository. Keep the tracked `.htaccess` files with the source.
