<?php
/** Adds the newer tables and columns to an existing installation. Safe to run repeatedly; nothing is dropped. */
function ensure_schema(PDO $pdo): void {
    try {
        $v = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='schema_version'")->fetchColumn();
        if ((int)$v >= 2) return;
        $has = function (string $table, string $column) use ($pdo): bool {
            $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
            $q->execute([$table, $column]); return (bool)$q->fetchColumn();
        };
        if (!$has('menu_items','dietary_tags')) $pdo->exec('ALTER TABLE menu_items ADD dietary_tags VARCHAR(255) NULL');
        if (!$has('orders','tip_amount')) $pdo->exec('ALTER TABLE orders ADD tip_amount DECIMAL(10,2) NOT NULL DEFAULT 0');
        if (!$has('orders','delivery_fee')) $pdo->exec('ALTER TABLE orders ADD delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0');
        $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL,phone VARCHAR(40) NULL,subject VARCHAR(80) NOT NULL,message TEXT NOT NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,customer_name VARCHAR(120) NOT NULL,rating TINYINT UNSIGNED NOT NULL,comment TEXT NOT NULL,is_approved TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS closures (closed_date DATE PRIMARY KEY,reason VARCHAR(150) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES('tax_rate','0'),('delivery_fee','0'),('online_ordering','1')");
        $pdo->exec("INSERT INTO settings(setting_key,setting_value) VALUES('schema_version','2') ON DUPLICATE KEY UPDATE setting_value='2'");
    } catch (PDOException $e) {
        error_log('Schema upgrade failed: '.$e->getMessage());
    }
}
