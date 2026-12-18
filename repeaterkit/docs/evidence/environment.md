# RepeaterKit Test Environment Specification & Verification Log

**Generated:** 2026-10-29  
**Status:** Operational & Verified  
**Methodology:** Option 2 (Local XAMPP MariaDB + WP-CLI + Dual Isolated WordPress Site Profiles)

---

## 1. System & Runtime Environment

| Component | Path / Configuration | Version |
|---|---|---|
| Operating System | Windows 11 Pro 64-bit | Windows NT 10.0 |
| PHP CLI | `C:\xampp\php\php.exe` | PHP 8.2.12 (cli, ZTS Visual C++ 2019 x64) |
| MariaDB / MySQL | `C:\xampp\mysql\bin\mysqld.exe` | 10.4.32-MariaDB |
| WP-CLI | `C:\xampp\php\wp-cli.phar` | 2.12.0 |
| Composer | `C:\xampp\php\composer.phar` | 2.10.3 |
| Node.js / npm | System PATH | Node v22.22.2 / npm 10.9.7 |
| PHP `max_input_vars` | `C:\xampp\php\php.ini` | 1000 |

---

## 2. Test Profiles Architecture

To strictly honor the architectural reality that **SCF deactivates ACF by design**, testing is split across two physically separate filesystem directories and two dedicated MySQL databases.

```
E:\wp-pluggin\test-env\
├── site-acf\          (DB: rpk_test_acf, Port: 8081)
│   ├── wp-content\plugins\
│   │   ├── advanced-custom-fields\ (v6.8.10)
│   │   ├── plugin-check\           (v2.1.0)
│   │   ├── query-monitor\          (v4.1.1)
│   │   └── repeaterkit\            (v1.0.0, installed from ZIP)
└── site-scf\          (DB: rpk_test_scf, Port: 8082)
    ├── wp-content\plugins\
    │   ├── secure-custom-fields\   (v6.9.7)
    │   ├── plugin-check\           (v2.1.0)
    │   ├── query-monitor\          (v4.1.1)
    │   └── repeaterkit\            (v1.0.0, installed from ZIP)
```

---

## 3. WP-CLI Diagnostic Captures

Captured directly via WP-CLI on 2026-10-29:

### 3.1 PHP Version & Max Input Vars
```powershell
PS> & "C:\xampp\php\php.exe" -v
PHP 8.2.12 (cli) (built: Oct 24 2023 21:15:15) (ZTS Visual C++ 2019 x64)
Copyright (c) The PHP Group
Zend Engine v4.2.12, Copyright (c) Zend Technologies

PS> & "C:\xampp\php\php.exe" -i | Select-String "max_input_vars"
max_input_vars => 1000 => 1000
```

### 3.2 Site ACF Profile Verification (`E:\wp-pluggin\test-env\site-acf`)
```powershell
PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" core version --path="E:\wp-pluggin\test-env\site-acf"
7.0.2

PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" plugin list --path="E:\wp-pluggin\test-env\site-acf"
name                    status    update    version  update_version  auto_update
advanced-custom-fields  active    none      6.8.10                   off
akismet                 inactive  available 5.7      5.7.2           off
hello                   inactive  none      1.7.2                    off
plugin-check            active    none      2.1.0                    off
query-monitor           active    none      4.1.1                    off
repeaterkit             active    none      1.0.0                    off
db.php                  dropin                                       off

PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" eval "echo ini_get('max_input_vars');" --path="E:\wp-pluggin\test-env\site-acf"
1000
```

### 3.3 Site SCF Profile Verification (`E:\wp-pluggin\test-env\site-scf`)
```powershell
PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" core version --path="E:\wp-pluggin\test-env\site-scf"
7.0.2

PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" plugin list --path="E:\wp-pluggin\test-env\site-scf"
name                  status    update    version  update_version  auto_update
akismet               inactive  available 5.7      5.7.2           off
hello                 inactive  none      1.7.2                    off
plugin-check          active    none      2.1.0                    off
query-monitor         active    none      4.1.1                    off
repeaterkit           active    none      1.0.0                    off
secure-custom-fields  active    none      6.9.7                    off
db.php                dropin                                       off

PS> & "C:\xampp\php\php.exe" "C:\xampp\php\wp-cli.phar" eval "echo ini_get('max_input_vars');" --path="E:\wp-pluggin\test-env\site-scf"
1000
```

---

## 4. Reproducible Setup Commands

Any developer can reproduce this test environment on Windows with XAMPP using PowerShell:

```powershell
# 1. Variables
$php = "C:\xampp\php\php.exe"
$wp = "C:\xampp\php\wp-cli.phar"
$mysql = "C:\xampp\mysql\bin\mysql.exe"
$envRoot = "E:\wp-pluggin\test-env"
$pluginZip = "E:\wp-pluggin\wp-pluggin\build\repeaterkit.zip"

# 2. Start MariaDB if not running
& "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini"

# 3. Create Databases
& $mysql -u root -e "CREATE DATABASE IF NOT EXISTS rpk_test_acf DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& $mysql -u root -e "CREATE DATABASE IF NOT EXISTS rpk_test_scf DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Profile 1: ACF Free Site
New-Item -ItemType Directory -Force -Path "$envRoot\site-acf"
& $php $wp core download --path="$envRoot\site-acf"
& $php $wp config create --path="$envRoot\site-acf" --dbname="rpk_test_acf" --dbuser="root" --dbpass="" --extra-php="define('WP_DEBUG', true); define('WP_DEBUG_LOG', true); define('SCRIPT_DEBUG', true);"
& $php $wp core install --path="$envRoot\site-acf" --url="http://127.0.0.1:8081" --title="RepeaterKit ACF Test" --admin_user="admin" --admin_password="password" --admin_email="admin@test.local" --skip-email
& $php $wp plugin install advanced-custom-fields --activate --path="$envRoot\site-acf"
& $php $wp plugin install query-monitor plugin-check --activate --path="$envRoot\site-acf"
& $php $wp plugin install $pluginZip --activate --force --path="$envRoot\site-acf"

# 5. Profile 2: SCF Site
New-Item -ItemType Directory -Force -Path "$envRoot\site-scf"
& $php $wp core download --path="$envRoot\site-scf"
& $php $wp config create --path="$envRoot\site-scf" --dbname="rpk_test_scf" --dbuser="root" --dbpass="" --extra-php="define('WP_DEBUG', true); define('WP_DEBUG_LOG', true); define('SCRIPT_DEBUG', true);"
& $php $wp core install --path="$envRoot\site-scf" --url="http://127.0.0.1:8082" --title="RepeaterKit SCF Test" --admin_user="admin" --admin_password="password" --admin_email="admin@test.local" --skip-email
& $php $wp plugin install secure-custom-fields --activate --path="$envRoot\site-scf"
& $php $wp plugin install query-monitor plugin-check --activate --path="$envRoot\site-scf"
& $php $wp plugin install $pluginZip --activate --force --path="$envRoot\site-scf"
```
