<?php
declare(strict_types=1);
$done = is_file(__DIR__.'/.installed');
$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD']==='POST' && !$done) {
    $host=trim($_POST['db_host']??'localhost'); $name=trim($_POST['db_name']??'');
    $user=trim($_POST['db_user']??''); $pass=(string)($_POST['db_pass']??'');
    $admin=trim($_POST['admin_name']??'Restaurant Admin'); $email=trim($_POST['admin_email']??'');
    $password=(string)($_POST['admin_password']??'');
    if (!$name || !$user || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12) {
        $error='Enter database details, a valid admin email, and an admin password of at least 12 characters.';
    } else {
        try {
            $pdo=new PDO("mysql:host={$host};charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `".str_replace('`','',$name)."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `".str_replace('`','',$name)."`");
            $sql = [
            "CREATE TABLE IF NOT EXISTS admins (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS dining_tables (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,table_name VARCHAR(80) NOT NULL,capacity TINYINT UNSIGNED NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,notes VARCHAR(255) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS reservations (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,customer_name VARCHAR(120) NOT NULL,phone VARCHAR(40) NOT NULL,email VARCHAR(190) NULL,reservation_date DATE NOT NULL,reservation_time TIME NOT NULL,guests TINYINT UNSIGNED NOT NULL, duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 120,table_id INT UNSIGNED NULL,status ENUM('pending','confirmed','cancelled','completed','no_show') NOT NULL DEFAULT 'pending',notes TEXT NULL,source VARCHAR(30) NOT NULL DEFAULT 'website',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_res_date(reservation_date,reservation_time),INDEX idx_res_status(status),CONSTRAINT fk_res_table FOREIGN KEY(table_id) REFERENCES dining_tables(id) ON DELETE SET NULL) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS menu_categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,description VARCHAR(255) NULL,sort_order INT NOT NULL DEFAULT 0,is_active TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS menu_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category_id INT UNSIGNED NOT NULL,name VARCHAR(150) NOT NULL,description TEXT NULL,price DECIMAL(8,2) NOT NULL DEFAULT 0,image_url VARCHAR(500) NULL,is_available TINYINT(1) NOT NULL DEFAULT 1,is_featured TINYINT(1) NOT NULL DEFAULT 0,sort_order INT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_menu_cat FOREIGN KEY(category_id) REFERENCES menu_categories(id) ON DELETE CASCADE) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY,setting_value TEXT NULL) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS opening_hours (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,day_of_week TINYINT UNSIGNED NOT NULL UNIQUE,open_time TIME NULL,close_time TIME NULL,is_closed TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB"
            ];
            foreach ($sql as $statement) $pdo->exec($statement);
            foreach (require __DIR__ . '/config/migrations.php' as $statement) $pdo->exec($statement);
            $ins=$pdo->prepare('INSERT INTO admins(name,email,password_hash) VALUES(?,?,?)');
            $ins->execute([$admin,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $defaults=[
              ['notification_email',$email],['from_email',$email],['restaurant_name',"The Cat's Whiskers"],
              ['restaurant_phone','415-415-6456'],['restaurant_address','3532 Balboa St, San Francisco, CA 94121'],
              ['reservation_duration','120'],['booking_lead_hours','2'],['max_party_size','8'],['tax_rate','0'],
            ];
            $st=$pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)');
            foreach($defaults as $d) $st->execute($d);
            $days=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            $oh=$pdo->prepare('INSERT IGNORE INTO opening_hours(day_of_week,open_time,close_time,is_closed) VALUES(?,?,?,0)');
            foreach($days as $i=>$day) $oh->execute([$i,'17:00:00','21:00:00']);
            $tables=$pdo->prepare('INSERT INTO dining_tables(table_name,capacity) VALUES(?,?)');
            foreach([['Table 1',2],['Table 2',2],['Table 3',2],['Table 4',4],['Table 5',4],['Table 6',4],['Table 7',4],['Table 8',6],['Table 9',6]] as $t) $tables->execute($t);
            $cats=$pdo->prepare('INSERT INTO menu_categories(name,sort_order) VALUES(?,?)');
            foreach(['Small Plates','For the Table','Desserts','Drinks'] as $i=>$n) $cats->execute([$n,$i]);
            $cfg="<?php\nreturn ".var_export(['host'=>$host,'database'=>$name,'username'=>$user,'password'=>$pass,'charset'=>'utf8mb4'],true).";\n";
            file_put_contents(__DIR__.'/config/database.php',$cfg,LOCK_EX);
            file_put_contents(__DIR__.'/.installed',date('c'));
            $success=true; $done=true;
        } catch(Throwable $t) { $error='Setup failed: '.$t->getMessage(); }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install · The Cat’s Whiskers</title><link rel="stylesheet" href="assets/admin.css"></head><body class="install-body"><div class="install-card"><div class="admin-brand">The Cat’s Whiskers <small>Restaurant system installer</small></div>
<?php if($done && !$success): ?><h1>Already installed</h1><p>The system has already been installed. For security, delete or rename setup.php now.</p><a class="btn" href="admin/login.php">Go to admin login</a>
<?php elseif($success): ?><h1>Installation complete</h1><p>Your database tables, first administrator, starter menu categories, opening hours, and nine sample table records have been created.</p><p><strong>Next:</strong> Delete setup.php and log in to your dashboard.</p><a class="btn" href="admin/login.php">Open admin login</a>
<?php else: ?><h1>Set up your restaurant</h1><p>Enter your MySQL database and create the first administrator account. Create the database in your hosting control panel first if your host does not allow database creation from PHP.</p><?php if($error): ?><div class="alert error"><?=htmlspecialchars($error)?></div><?php endif; ?><form method="post"><h3>Database</h3><label>Database host<input name="db_host" value="localhost" required></label><label>Database name<input name="db_name" required></label><label>Database username<input name="db_user" required></label><label>Database password<input name="db_pass" type="password"></label><h3>Administrator</h3><label>Admin name<input name="admin_name" value="Restaurant Admin" required></label><label>Admin email<input name="admin_email" type="email" required></label><label>Password (minimum 12 characters)<input name="admin_password" type="password" minlength="12" required></label><button class="btn" type="submit">Install system</button></form><?php endif; ?></div></body></html>
