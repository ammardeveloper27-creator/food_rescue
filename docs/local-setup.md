# Local setup on this computer

Open [FoodRescue Simple](http://127.0.0.1:8922/FoodRescueSimple/) in a browser on this computer. It is a local coursework setup, not a public deployment.

| Item | Location |
| --- | --- |
| Application source | `C:\xampp\htdocs\FoodRescueSimple` |
| Local launcher and Apache configuration | `C:\xampp\FoodRescueSimple-local` |
| MariaDB data | `C:\xampp\FoodRescueSimple-local\data` |
| PHP database settings | `C:\xampp\htdocs\FoodRescueSimple\config\local.php` |
| Apache / MariaDB ports | `127.0.0.1:8922` / `127.0.0.1:33318` |

The launcher's database is `food_rescue_simple_db`. It is not on the original FoodRescue database port `33317` or the shared XAMPP database port `3306`. PHP connects as a limited database user, not root. Neither Windows service registration nor autostart is required; the processes can be stopped without losing data.

## Start after reboot

In PowerShell, use:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\xampp\FoodRescueSimple-local\local.ps1' -Mode Start
```

Use `-Mode Status` to check the two listeners or `-Mode Stop` to stop only this copy. `-Mode Install` is for a fresh instance only and refuses to overwrite an existing one. If startup fails, look at `apache-error.log` or `mariadb-error.log` in the launcher folder. Do not switch the connection to one of the original database ports.

The installed instance was stopped and restarted successfully. Its fresh database contained seven categories and no users, donations, or requests. Two homepage loads produced two new log entries, and Apache returned `403` for direct requests to the log and database configuration. The connected homepage loaded in Chromium without console errors.

## Create the first administrator

The site initially has no login accounts. Register donor and recipient accounts in the browser. To create the single administrator, start the app and run the following once in PowerShell. The prompt hides the password as you type; choose a unique password of at least 12 characters and at most 72 bytes. Keep it somewhere private.

```powershell
$adminPassword = Read-Host 'Choose the FoodRescue Simple administrator password' -AsSecureString
try {
    $env:FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $adminPassword).Password
    & 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\FoodRescueSimple\tools\setup-admin.php' 'admin@example.invalid' 'Demo Administrator' '0001234567'
} finally {
    Remove-Item Env:FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    $adminPassword.Dispose()
}
```

The admin email is the sign-in name for the demo, not a mailbox the app needs to contact. The setup tool refuses to create a second administrator. Donor and recipient account registration cannot assign the admin role.

## Sharing the source

Share the project source, the schema SQL, and the guides. Exclude the machine's `config/local.php`, `storage/homepage.log`, `storage/sessions/`, uploaded user photos, and runtime database files and credentials. Keep the `.htaccess` files, `config/local.example.php`, and the original project media in `assets/`. For a fresh installation with XAMPP at `C:\xampp`, copy the two launcher files (`local.ps1` and `httpd.conf`) into a new `C:\xampp\FoodRescueSimple-local` folder, copy the source into `C:\xampp\htdocs\FoodRescueSimple`, and use `-Mode Install` once.
