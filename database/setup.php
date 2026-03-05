<?php
/**
 * Database Setup Script (SQLite)
 */

$dbPath = __DIR__ . '/contacts.sqlite';

// Delete existing DB to start fresh
if (file_exists($dbPath)) {
    unlink($dbPath);
    echo "[OK] Removed old database\n";
}

echo "=== Contact Listing Database Setup (SQLite) ===\n\n";

try {
    $pdo = new PDO("sqlite:{$dbPath}", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
    echo "[OK] SQLite database at {$dbPath}\n";
} catch (PDOException $e) {
    echo "[ERROR] Cannot create database: " . $e->getMessage() . "\n";
    exit(1);
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS contacts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type VARCHAR(20) NOT NULL,
    first_name VARCHAR(255) DEFAULT NULL,
    last_name VARCHAR(255) DEFAULT NULL,
    name VARCHAR(255) DEFAULT NULL,
    display_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    mobile VARCHAR(50) DEFAULT NULL,
    fax VARCHAR(50) DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    title VARCHAR(255) DEFAULT NULL,
    department VARCHAR(255) DEFAULT NULL,
    industry VARCHAR(100) DEFAULT NULL,
    tax_number VARCHAR(100) DEFAULT NULL,
    registration_number VARCHAR(100) DEFAULT NULL,
    currency VARCHAR(10) DEFAULT NULL,
    payment_terms VARCHAR(50) DEFAULT NULL,
    credit_limit REAL DEFAULT NULL,
    account_code VARCHAR(50) DEFAULT NULL,
    is_customer INTEGER NOT NULL DEFAULT 0,
    is_supplier INTEGER NOT NULL DEFAULT 0,
    send_e_transaction INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    connect_status VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    bank_name VARCHAR(255) DEFAULT NULL,
    bank_account_name VARCHAR(255) DEFAULT NULL,
    bank_account_number VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
");
echo "[OK] contacts table\n";

$pdo->exec("
CREATE TABLE IF NOT EXISTS addresses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    contact_id INTEGER NOT NULL,
    address_line_1 VARCHAR(255) NOT NULL,
    address_line_2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) DEFAULT NULL,
    postal_code VARCHAR(20) DEFAULT NULL,
    country VARCHAR(100) NOT NULL,
    is_primary INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
)
");
echo "[OK] addresses table\n";

$pdo->exec("
CREATE TABLE IF NOT EXISTS contact_persons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    contact_id INTEGER NOT NULL,
    name VARCHAR(255) NOT NULL,
    designation VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
)
");
echo "[OK] contact_persons table\n";

echo "\n[SEED] Adding contacts...\n";
$now = date('Y-m-d H:i:s');

$contacts = [
    // Individuals
    ['individual','Sarah','Ahmad',null,'Sarah Ahmad','sarah@example.com','+60 12-345 6789','+60 12-345 6780',null,null,'Manager','Sales','retail','TAX-001','REG-001','MYR','net30',5000,'ACC-001',1,0,1,'Preferred customer','Maybank','Sarah Ahmad','1234567890'],
    ['individual','Ali','Hassan',null,'Ali Hassan','ali@example.com','+60 13-456 7890','+60 13-456 7891',null,null,'Engineer','IT','technology','TAX-002','REG-002','MYR','net14',3000,'ACC-002',0,1,1,'Reliable supplier',null,null,null],
    ['individual','Mei','Ling',null,'Mei Ling','meiling@example.com',null,'+60 16-789 0123',null,null,'Designer','Creative','technology',null,null,'MYR','immediate',null,'ACC-003',1,0,1,null,null,null,null],
    ['individual','Haima','Nabila',null,'Haima Nabila','haimanabila13@gmail.com','+60 13-923 0876','+60 13-923 0876',null,null,'Developer','Engineering','technology','TAX-004','REG-004','MYR','net30',10000,'ACC-004',1,1,1,'Key account','CIMB','Haima Nabila','9876543210'],
    ['individual','Jovis','Low',null,'Jovis Low','jovis.low@yopmail.com','+60 13-923 0876',null,null,null,'Consultant','Advisory','finance',null,null,'MYR','net60',8000,'ACC-005',1,1,1,null,'Public Bank','Jovis Low','5678901234'],
    ['individual','Raj','Kumar',null,'Raj Kumar','raj.kumar@example.com','+60 17-234 5678','+60 17-234 5679',null,null,'Accountant','Finance','finance','TAX-006','REG-006','MYR','net30',4000,'ACC-006',1,0,1,null,'Hong Leong','Raj Kumar','3456789012'],
    ['individual','Siti','Aminah',null,'Siti Aminah','siti.aminah@example.com','+60 19-876 5432',null,null,null,'Teacher','Education','education',null,null,'MYR','immediate',null,null,1,0,1,null,null,null,null],
    ['individual','David','Chen',null,'David Chen','david.chen@example.com','+60 11-222 3344','+60 11-222 3345','+60 3-2222 3346',null,'Director','Operations','manufacturing','TAX-008','REG-008','USD','net60',25000,'ACC-008',1,1,1,'International client','HSBC','David Chen','7890123456'],
    ['individual','Nurul','Izzah',null,'Nurul Izzah','nurul@example.com',null,'+60 14-555 6677',null,null,'Nurse','Healthcare','healthcare',null,null,'MYR','immediate',null,null,0,0,1,null,null,null,null],
    ['individual','James','Wong',null,'James Wong','james.wong@example.com','+60 12-111 2233','+60 12-111 2234',null,'https://jameswong.dev','Architect','Design','construction','TAX-010','REG-010','MYR','net30',15000,'ACC-010',0,1,1,'Freelance architect','RHB','James Wong','2345678901'],
    ['individual','Fatimah','Zahra',null,'Fatimah Zahra',null,'+60 18-999 8877',null,null,null,null,null,null,null,null,'MYR','immediate',null,null,1,0,0,'Inactive contact',null,null,null],
    ['individual','Lim','Wei Jie',null,'Lim Wei Jie','weijie@example.com',null,null,null,null,'Intern','IT','technology',null,null,'MYR','immediate',null,null,0,0,1,null,null,null,null],
    // Businesses
    ['business',null,null,'Rainbow Tech Sdn Bhd','Rainbow Tech','info@rainbowtech.com','+60 3-1234 5678',null,'+60 3-1234 5679','https://rainbowtech.com',null,null,'technology','TAX-B01','REG-B01','MYR','net30',50000,'BIZ-001',1,1,1,'Premium partner','Maybank','Rainbow Tech Sdn Bhd','1111222233'],
    ['business',null,null,'Sunshine Bakery','Sunshine Bakery','hello@sunshinebakery.com','+60 4-5678 1234','+60 12-567 8123',null,'https://sunshinebakery.com',null,null,'food','TAX-B02','REG-B02','MYR','net14',10000,'BIZ-002',0,1,1,'Local bakery supplier',null,null,null],
    ['business',null,null,'Green Valley Farm Sdn Bhd','Green Valley Farm','orders@greenvalley.com','+60 5-9876 5432',null,null,'https://greenvalley.com.my',null,null,'food','TAX-B03','REG-B03','MYR','net30',20000,'BIZ-003',0,1,1,null,'CIMB','Green Valley Farm','4444555566'],
    ['business',null,null,'KL Construction Group','KL Construction','tender@klconstruction.com','+60 3-8888 7777','+60 12-888 7776','+60 3-8888 7778',null,null,null,'construction','TAX-B04','REG-B04','MYR','net60',100000,'BIZ-004',1,0,1,'Major construction firm','Maybank','KL Construction Group','7777888899'],
    ['business',null,null,'MedPlus Healthcare','MedPlus','contact@medplus.com.my','+60 3-6666 5555',null,null,'https://medplus.com.my',null,null,'healthcare','TAX-B05','REG-B05','MYR','net30',30000,'BIZ-005',1,1,1,null,'Public Bank','MedPlus Healthcare','6666777788'],
    ['business',null,null,'EduStar Learning Centre','EduStar','info@edustar.com','+60 3-4444 3333',null,null,'https://edustar.com',null,null,'education','TAX-B06','REG-B06','MYR','immediate',5000,'BIZ-006',1,0,1,null,null,null,null],
    ['business',null,null,'FastShip Logistics','FastShip','ops@fastship.com.my','+60 3-2222 1111','+60 19-222 1110','+60 3-2222 1112','https://fastship.com.my',null,null,'logistics','TAX-B07','REG-B07','MYR','net30',40000,'BIZ-007',0,1,1,'Nationwide delivery','AmBank','FastShip Logistics','3333444455'],
    ['business',null,null,'Pixel Studio','Pixel Studio','hello@pixelstudio.co','+60 3-7777 6666',null,null,'https://pixelstudio.co',null,null,'technology','TAX-B08','REG-B08','USD','net14',15000,'BIZ-008',1,0,0,'Inactive studio',null,null,null],
];

$stmt = $pdo->prepare("INSERT INTO contacts (type, first_name, last_name, name, display_name, email, phone, mobile, fax, website, title, department, industry, tax_number, registration_number, currency, payment_terms, credit_limit, account_code, is_customer, is_supplier, is_active, notes, bank_name, bank_account_name, bank_account_number, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

foreach ($contacts as $c) {
    $stmt->execute(array_merge($c, [$now, $now]));
}
echo "[OK] " . count($contacts) . " contacts seeded\n";

// Addresses
$addresses = [
    [1, '123 Jalan Bunga', null, 'Kuala Lumpur', 'WP KL', '50000', 'Malaysia', 1],
    [4, '45 Jalan Merdeka', 'Taman Sri', 'Petaling Jaya', 'Selangor', '47301', 'Malaysia', 1],
    [5, '88 Jalan Ampang', 'Suite 12-3', 'Kuala Lumpur', 'WP KL', '50450', 'Malaysia', 1],
    [8, '10 Orchard Road', '#05-01', 'Singapore', null, '238801', 'Singapore', 1],
    [10, '77 Jalan Bangsar', null, 'Kuala Lumpur', 'WP KL', '59100', 'Malaysia', 1],
    [13, 'Level 10, Tower A', 'Bangsar South', 'Kuala Lumpur', 'WP KL', '59200', 'Malaysia', 1],
    [13, 'Lot 5, Tech Park', null, 'Cyberjaya', 'Selangor', '63000', 'Malaysia', 0],
    [14, '22 Jalan Roti', null, 'Georgetown', 'Penang', '10200', 'Malaysia', 1],
    [15, 'Lot 3, Agro Park', null, 'Ipoh', 'Perak', '31400', 'Malaysia', 1],
    [16, '1 Jalan Bina', 'Industrial Zone', 'Shah Alam', 'Selangor', '40000', 'Malaysia', 1],
    [17, '55 Jalan Hospital', null, 'Kuala Lumpur', 'WP KL', '50586', 'Malaysia', 1],
    [19, 'Warehouse 7, Port Klang', null, 'Klang', 'Selangor', '42000', 'Malaysia', 1],
];

$addrStmt = $pdo->prepare("INSERT INTO addresses (contact_id, address_line_1, address_line_2, city, state, postal_code, country, is_primary, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
foreach ($addresses as $a) {
    $addrStmt->execute(array_merge($a, [$now, $now]));
}
echo "[OK] " . count($addresses) . " addresses seeded\n";

// Contact persons
$persons = [
    [13, 'John Tan', 'CTO', 'john@rainbowtech.com', '+60 12-999 8888'],
    [13, 'Lisa Ng', 'CFO', 'lisa@rainbowtech.com', '+60 12-999 7777'],
    [14, 'Ahmad Bakri', 'Manager', 'ahmad@sunshinebakery.com', '+60 12-567 8124'],
    [16, 'Tan Ah Kow', 'Project Manager', 'ahkow@klconstruction.com', '+60 12-888 7775'],
    [17, 'Dr. Lim', 'Medical Director', 'drlim@medplus.com.my', '+60 12-666 5554'],
    [19, 'Muthu', 'Operations Head', 'muthu@fastship.com.my', '+60 19-222 1113'],
];

$cpStmt = $pdo->prepare("INSERT INTO contact_persons (contact_id, name, designation, email, phone, created_at, updated_at) VALUES (?,?,?,?,?,?,?)");
foreach ($persons as $p) {
    $cpStmt->execute(array_merge($p, [$now, $now]));
}
echo "[OK] " . count($persons) . " contact persons seeded\n";

echo "\n=== Setup Complete ===\n";
echo "Start the API server: php -S 127.0.0.1:8000 -t public\n";
