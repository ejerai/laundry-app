<?php
/**
 * INSTALLER — jalankan sekali: http://localhost/alle-laundry/install.php
 * Membuat database, tabel, dan data awal (layanan, voucher, akun admin & demo).
 */
require __DIR__ . '/config/db.php';

header('Content-Type: text/html; charset=utf-8');
echo "<pre style='font:14px ui-monospace,monospace;padding:24px;line-height:1.6'>";

try {
    // 1. Buat database
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✔ Database '" . DB_NAME . "' siap\n";
    $pdo->exec("USE `" . DB_NAME . "`");

    // 2. Tabel
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(160) NOT NULL UNIQUE,
      phone VARCHAR(40),
      birthdate DATE NULL,
      address VARCHAR(255),
      password VARCHAR(255) NOT NULL,
      points INT NOT NULL DEFAULT 0,
      total_spent INT NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS admins (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(160) NOT NULL UNIQUE,
      password VARCHAR(255) NOT NULL,
      role VARCHAR(40) NOT NULL DEFAULT 'admin'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS services (
      code VARCHAR(40) PRIMARY KEY,
      label VARCHAR(120) NOT NULL,
      price INT NOT NULL,
      unit VARCHAR(10) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS orders (
      id INT AUTO_INCREMENT PRIMARY KEY,
      invoice VARCHAR(40) NOT NULL UNIQUE,
      user_id INT NOT NULL,
      service_code VARCHAR(40) NOT NULL,
      service_label VARCHAR(120) NOT NULL,
      qty DECIMAL(10,2) NOT NULL,
      unit_price INT NOT NULL,
      subtotal_price INT NOT NULL DEFAULT 0,
      user_voucher_id INT NULL,
      discount_label VARCHAR(80) NULL,
      discount_amount INT NOT NULL DEFAULT 0,
      total_price INT NOT NULL,
      delivery ENUM('pickup','toko') NOT NULL,
      address VARCHAR(255) NULL,
      status VARCHAR(40) NOT NULL,
      payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
      snap_token VARCHAR(255) NULL,
      paid_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      estimated_ready_at DATETIME NULL,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS order_steps (
      id INT AUTO_INCREMENT PRIMARY KEY,
      order_id INT NOT NULL,
      step_order INT NOT NULL,
      status_key VARCHAR(40) NOT NULL,
      label VARCHAR(120) NOT NULL,
      completed TINYINT(1) NOT NULL DEFAULT 0,
      completed_at DATETIME NULL,
      eta DATETIME NULL,
      FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS vouchers (
      id INT AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(120) NOT NULL,
      discount_label VARCHAR(80) NOT NULL,
      discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
      discount_value INT NOT NULL DEFAULT 0,
      max_discount INT NULL,
      point_cost INT NOT NULL,
      active TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS user_vouchers (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      voucher_id INT NOT NULL,
      code VARCHAR(40) NOT NULL,
      title VARCHAR(120) NOT NULL,
      discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
      discount_value INT NOT NULL DEFAULT 0,
      max_discount INT NULL,
      redeemed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      used TINYINT(1) NOT NULL DEFAULT 0,
      used_order_id INT NULL,
      used_at DATETIME NULL,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS point_history (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      description VARCHAR(160) NOT NULL,
      amount INT NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS feedback (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      order_id INT NULL,
      rating TINYINT NOT NULL,
      comment TEXT NOT NULL,
      admin_reply TEXT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "✔ Semua tabel dibuat\n";

    // 2b. Migrasi: tambah kolom yang mungkin belum ada di database lama
    //    (HARUS dijalankan SEBELUM seed data di bawah, karena seed butuh kolom ini sudah ada)
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending' AFTER status");
        $pdo->exec("ALTER TABLE orders ADD COLUMN snap_token VARCHAR(255) NULL AFTER payment_status");
        $pdo->exec("ALTER TABLE orders ADD COLUMN paid_at DATETIME NULL AFTER snap_token");
    } catch (Throwable $e) {
        // Kolom sudah ada, skip
    }

    try { $pdo->exec("ALTER TABLE users ADD COLUMN total_spent INT NOT NULL DEFAULT 0 AFTER points"); } catch (Throwable $e) {}
    // Untuk database lama: isi ulang total_spent dari transaksi yang sudah pernah lunas,
    // supaya akumulasi belanja yang sudah terjadi sebelumnya tidak hilang/dianggap nol.
    try {
        $pdo->exec("UPDATE users u SET total_spent = (
                        SELECT COALESCE(SUM(o.total_price), 0) FROM orders o
                        WHERE o.user_id = u.id AND o.payment_status = 'paid'
                    ) WHERE total_spent = 0");
    } catch (Throwable $e) {}

    try { $pdo->exec("ALTER TABLE orders ADD COLUMN subtotal_price INT NOT NULL DEFAULT 0 AFTER unit_price"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN user_voucher_id INT NULL AFTER subtotal_price"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN discount_label VARCHAR(80) NULL AFTER user_voucher_id"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN discount_amount INT NOT NULL DEFAULT 0 AFTER discount_label"); } catch (Throwable $e) {}
    try { $pdo->exec("UPDATE orders SET subtotal_price = total_price WHERE subtotal_price = 0"); } catch (Throwable $e) {}

    try { $pdo->exec("ALTER TABLE vouchers ADD COLUMN discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent' AFTER discount_label"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE vouchers ADD COLUMN discount_value INT NOT NULL DEFAULT 0 AFTER discount_type"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE vouchers ADD COLUMN max_discount INT NULL AFTER discount_value"); } catch (Throwable $e) {}

    try { $pdo->exec("ALTER TABLE user_vouchers ADD COLUMN discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent' AFTER title"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE user_vouchers ADD COLUMN discount_value INT NOT NULL DEFAULT 0 AFTER discount_type"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE user_vouchers ADD COLUMN max_discount INT NULL AFTER discount_value"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE user_vouchers ADD COLUMN used_order_id INT NULL AFTER used"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE user_vouchers ADD COLUMN used_at DATETIME NULL AFTER used_order_id"); } catch (Throwable $e) {}
    echo "✔ Migrasi kolom diskon & voucher selesai\n";

    // 3. Seed layanan
    $svc = $pdo->prepare("INSERT IGNORE INTO services (code,label,price,unit) VALUES (?,?,?,?)");
    foreach ([
        ['kiloan', 'Laundry Kiloan', 7000, 'kg'],
        ['satuan', 'Laundry Satuan', 6000, 'pcs'],
        ['drycleaning', 'Dry Cleaning', 35000, 'pcs'],
    ] as $s) $svc->execute($s);
    echo "✔ Layanan ditambahkan\n";

    // 4. Seed voucher (Tukar Poin)
    $vc = $pdo->prepare("INSERT IGNORE INTO vouchers (id,title,discount_label,discount_type,discount_value,max_discount,point_cost,active) VALUES (?,?,?,?,?,?,?,1)");
    foreach ([
        // id, title, label tampilan, tipe, nilai, batas maks diskon (rupiah, null=tanpa batas), biaya poin
        [1, 'Diskon 30%', 'Diskon 30%', 'percent', 30, 20000, 300],
        [2, 'Cuci 5kg Gratis', 'Potongan Rp35.000', 'fixed', 35000, null, 500],
        [3, 'Setrika Gratis', 'Potongan Rp10.000', 'fixed', 10000, null, 150],
        [4, 'Diskon 50% Dry Clean', 'Diskon 50%', 'percent', 50, 50000, 400],
    ] as $v) $vc->execute($v);
    // Untuk database lama yang vouchernya sudah ada tapi discount_value masih 0, isi ulang nilainya
    try {
        $pdo->exec("UPDATE vouchers SET discount_type='percent', discount_value=30, max_discount=20000 WHERE id=1 AND discount_value=0");
        $pdo->exec("UPDATE vouchers SET discount_type='fixed',   discount_value=35000              WHERE id=2 AND discount_value=0");
        $pdo->exec("UPDATE vouchers SET discount_type='fixed',   discount_value=10000              WHERE id=3 AND discount_value=0");
        $pdo->exec("UPDATE vouchers SET discount_type='percent', discount_value=50, max_discount=50000 WHERE id=4 AND discount_value=0");
    } catch (Throwable $e) {}
    echo "✔ Voucher ditambahkan\n";

    // 5. Akun admin
    $adm = $pdo->prepare("INSERT IGNORE INTO admins (name,email,password,role) VALUES (?,?,?,?)");
    $adm->execute(['Admin Laundry', 'admin@allelaundry.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $adm->execute(['Staff Laundry', 'staff@allelaundry.com', password_hash('staff123', PASSWORD_DEFAULT), 'staff']);
    echo "✔ Akun admin: admin@allelaundry.com / admin123\n";

    // 6. Akun demo pelanggan
    $chk = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $chk->execute(['ezra@gmail.com']);
    if (!$chk->fetch()) {
        $u = $pdo->prepare("INSERT INTO users (name,email,phone,birthdate,address,password,points) VALUES (?,?,?,?,?,?,0)");
        $u->execute(['ezra', 'ezra@gmail.com', '08210110380', '2007-09-17', 'Permata Green Cinere',
            password_hash('ezra123', PASSWORD_DEFAULT)]);
        echo "✔ Akun demo: ezra@gmail.com / ezra123\n";
    }

    // 7. Salin nilai diskon dari tabel vouchers ke voucher milik user yang lama (kalau masih 0)
    try {
        $pdo->exec("UPDATE user_vouchers uv JOIN vouchers v ON v.id = uv.voucher_id
                     SET uv.discount_type = v.discount_type, uv.discount_value = v.discount_value, uv.max_discount = v.max_discount
                     WHERE uv.discount_value = 0");
    } catch (Throwable $e) {}

    echo "\n✅ Instalasi selesai! Hapus install.php lalu buka <a href='index.php'>index.php</a>.";
} catch (Throwable $e) {
    echo "\n❌ Error: " . htmlspecialchars($e->getMessage());
}
echo "</pre>";
