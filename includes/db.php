<?php
/**
 * PDO connection + automatic schema/sample-data installation.
 * Every query in the app uses prepared statements.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    global $CONFIG;
    $c = $CONFIG['db'];

    if ($c['driver'] === 'mysql') {
        $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
        $pdo = new PDO($dsn, $c['user'], $c['pass']);
    } else {
        $dir = dirname($c['sqlite_path']);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $c['sqlite_path']);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    install_schema_if_needed($pdo, $c['driver']);
    return $pdo;
}

function install_schema_if_needed(PDO $pdo, string $driver): void
{
    try {
        $pdo->query('SELECT 1 FROM users LIMIT 1');
        return;                                   // already installed
    } catch (PDOException $e) { /* tables missing -> install */ }

    $pk = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $statements = [
        "CREATE TABLE users (
            id $pk,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(15) NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(10) NOT NULL DEFAULT 'customer',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE products (
            id $pk,
            name VARCHAR(120) NOT NULL,
            description TEXT NOT NULL,
            price INT NOT NULL,
            image VARCHAR(255) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            is_active INT NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE orders (
            id $pk,
            order_code VARCHAR(20) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            customer_name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(15) NOT NULL,
            address VARCHAR(255) NOT NULL,
            city VARCHAR(80) NOT NULL,
            pin VARCHAR(6) NOT NULL,
            state VARCHAR(60) NOT NULL,
            delivery_method VARCHAR(20) NOT NULL,
            delivery_fee INT NOT NULL DEFAULT 0,
            payment_method VARCHAR(10) NOT NULL,
            payment_status VARCHAR(12) NOT NULL DEFAULT 'unpaid',
            cod_fee INT NOT NULL DEFAULT 0,
            subtotal INT NOT NULL,
            total INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            gift_message VARCHAR(255) NULL,
            placed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )",
        "CREATE TABLE order_items (
            id $pk,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            name VARCHAR(120) NOT NULL,
            price INT NOT NULL,
            qty INT NOT NULL,
            line_total INT NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )",
        "CREATE TABLE order_status_history (
            id $pk,
            order_id INT NOT NULL,
            status VARCHAR(20) NOT NULL,
            note VARCHAR(255) NULL,
            changed_by INT NULL,
            changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id)
        )",
        "CREATE TABLE messages (
            id $pk,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(15) NULL,
            subject VARCHAR(60) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
    ];
    foreach ($statements as $sql) $pdo->exec($sql);

    seed_data($pdo);
}

function seed_data(PDO $pdo): void
{
    global $CONFIG;
    $a = $CONFIG['admin'];
    $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)')
        ->execute([$a['name'], strtolower($a['email']), password_hash($a['password'], PASSWORD_DEFAULT), 'admin']);

    $products = [
        ['Red Roses',     "A classic symbol of love and passion. Perfect for anniversaries and Valentine's Day.", 399, 'images/red_roses.jpeg'],
        ['White Lilies',  'Elegant lilies, perfect for any occasion. Their fragrance fills any room beautifully.', 699, 'images/white_lilies.png'],
        ['Tulips',        'Bright and cheerful tulips - a joyful sign of spring and new beginnings.', 499, 'images/tulips.jpeg'],
        ['Sunflowers',    'Radiant sunflowers that bring warmth and happiness to any space.', 349, 'images/sunflowers.png'],
        ['Pink Orchids',  'Exotic and elegant orchids. A luxurious gift that lasts for weeks.', 899, 'images/pink_orchids.png'],
        ['Mixed Bouquet', 'A vibrant mix of seasonal blooms, handcrafted for a stunning arrangement.', 799, 'images/mixed_bouquet.png'],
    ];
    $ins = $pdo->prepare('INSERT INTO products (name,description,price,image,stock) VALUES (?,?,?,?,25)');
    foreach ($products as $p) $ins->execute($p);
}
