<?php
// Management-system tables. Runs once per session; safe on existing installs.
if (empty($_SESSION['schema_v4'])) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS members (id INT AUTO_INCREMENT PRIMARY KEY, member_no VARCHAR(20) NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, gender ENUM('male','female') NULL, dob DATE NULL, marital_status VARCHAR(20) NULL, phone VARCHAR(40) NULL, email VARCHAR(120) NULL, address VARCHAR(255) NULL, occupation VARCHAR(120) NULL, branch_id INT NULL, join_date DATE NULL, baptized TINYINT(1) NOT NULL DEFAULT 0, status ENUM('active','inactive','transferred','deceased') NOT NULL DEFAULT 'active', photo VARCHAR(120) NULL, notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (member_no), INDEX (last_name), INDEX (status), FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (id INT AUTO_INCREMENT PRIMARY KEY, txn_date DATE NOT NULL, type ENUM('income','expense') NOT NULL, category VARCHAR(60) NOT NULL, amount DECIMAL(12,2) NOT NULL, branch_id INT NULL, member_id INT NULL, method VARCHAR(30) NULL, notes VARCHAR(255) NULL, created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (txn_date), INDEX (type), FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL, FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (id INT AUTO_INCREMENT PRIMARY KEY, branch_id INT NULL, service_date DATE NOT NULL, service_type VARCHAR(40) NOT NULL, men INT NOT NULL DEFAULT 0, women INT NOT NULL DEFAULT 0, children INT NOT NULL DEFAULT 0, visitors INT NOT NULL DEFAULT 0, notes VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (service_date), FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS events (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL, description TEXT NULL, event_date DATE NOT NULL, event_time VARCHAR(30) NULL, location VARCHAR(200) NULL, branch_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (event_date), FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL) ENGINE=InnoDB");
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch())
            $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('admin','secretary','treasurer') NOT NULL DEFAULT 'admin', ADD COLUMN full_name VARCHAR(100) NULL");
        $_SESSION['schema_v4'] = 1;
    } catch (Throwable $t) {}
}

// Map coordinates + catechist / district-minister roles
if (empty($_SESSION['schema_v5'])) {
    try {
        if (!$pdo->query("SHOW COLUMNS FROM branches LIKE 'latitude'")->fetch())
            $pdo->exec("ALTER TABLE branches ADD COLUMN latitude DECIMAL(10,7) NULL, ADD COLUMN longitude DECIMAL(10,7) NULL");
        if (!$pdo->query("SHOW COLUMNS FROM districts LIKE 'latitude'")->fetch())
            $pdo->exec("ALTER TABLE districts ADD COLUMN latitude DECIMAL(10,7) NULL, ADD COLUMN longitude DECIMAL(10,7) NULL");
        $r = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
        if ($r) {
            if (strpos($r['Type'], 'catechist') === false)
                $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','secretary','treasurer','minister','catechist') NOT NULL DEFAULT 'admin'");
            if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'branch_id'")->fetch())
                $pdo->exec("ALTER TABLE users ADD COLUMN district_id INT NULL, ADD COLUMN branch_id INT NULL");
            $_SESSION['schema_v5'] = 1;
        }
    } catch (Throwable $t) {}
}
