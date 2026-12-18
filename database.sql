CREATE DATABASE IF NOT EXISTS jonmelt
    CHARACTER SET utf8mb4;

USE jonmelt;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    full_name  VARCHAR(100) NOT NULL,
    email      VARCHAR(120) NOT NULL UNIQUE,
    phone      VARCHAR(30),
    password   VARCHAR(255) NOT NULL,
    role       ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (full_name,email,password,role)
SELECT 'JONMELT Admin','admin@jonmelt.com','$2y$10$GF.gzwtCO0LvjaXbmgqauOrY8k8EFKwEXA/nZORzQXBsHLw/kF/sm','admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role='admin');

ALTER TABLE users MODIFY COLUMN role ENUM(
    'customer', 'admin', 'general_manager', 'production_head',
    'marketing_sales_head', 'operations_head', 'finance_head',
    'ice_cream_maker', 'shop_crew', 'cart_vendor', 'delivery_rider'
) NOT NULL DEFAULT 'customer';

CREATE TABLE IF NOT EXISTS departments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO departments (name) VALUES
    ('General Management'),
    ('Production'),
    ('Marketing and Online Sales'),
    ('Operations'),
    ('Finance');

CREATE TABLE IF NOT EXISTS roles (
    role_key      VARCHAR(40) PRIMARY KEY,
    display_name  VARCHAR(100) NOT NULL,
    role_type     ENUM('system', 'customer', 'management', 'employee') NOT NULL,
    department_id INT NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

INSERT IGNORE INTO roles (role_key, display_name, role_type, department_id) VALUES
    ('admin', 'System Administrator', 'system', NULL),
    ('customer', 'Customer', 'customer', NULL),
    ('general_manager', 'General Manager', 'management', (SELECT id FROM departments WHERE name='General Management')),
    ('production_head', 'Production Head', 'management', (SELECT id FROM departments WHERE name='Production')),
    ('marketing_sales_head', 'Marketing and Online Sales Head', 'management', (SELECT id FROM departments WHERE name='Marketing and Online Sales')),
    ('operations_head', 'Operations Head', 'management', (SELECT id FROM departments WHERE name='Operations')),
    ('finance_head', 'Finance Head', 'management', (SELECT id FROM departments WHERE name='Finance')),
    ('ice_cream_maker', 'Ice Cream Maker', 'employee', (SELECT id FROM departments WHERE name='Production')),
    ('shop_crew', 'Shop Crew', 'employee', (SELECT id FROM departments WHERE name='Operations')),
    ('cart_vendor', 'Cart Vendor', 'employee', (SELECT id FROM departments WHERE name='Operations')),
    ('delivery_rider', 'Delivery Rider', 'employee', (SELECT id FROM departments WHERE name='Operations'));

CREATE TABLE IF NOT EXISTS permissions (
    permission_key VARCHAR(80) PRIMARY KEY,
    description    VARCHAR(180) NOT NULL
);

INSERT IGNORE INTO permissions (permission_key, description) VALUES
    ('*', 'Access all existing system administrator functions'),
    ('staff.dashboard.view', 'Access the staff landing page'),
    ('general.dashboard.view', 'View the General Manager dashboard and business summaries'),
    ('employees.view', 'View employee profiles'),
    ('employees.manage', 'Create employee accounts and manage employee access');

CREATE TABLE IF NOT EXISTS role_permissions (
    role_key       VARCHAR(40) NOT NULL,
    permission_key VARCHAR(80) NOT NULL,
    PRIMARY KEY (role_key, permission_key),
    FOREIGN KEY (role_key) REFERENCES roles(role_key) ON DELETE CASCADE,
    FOREIGN KEY (permission_key) REFERENCES permissions(permission_key) ON DELETE CASCADE
);

INSERT IGNORE INTO role_permissions (role_key, permission_key) VALUES
    ('admin', '*'),
    ('general_manager', 'staff.dashboard.view'),
    ('general_manager', 'general.dashboard.view'),
    ('general_manager', 'employees.view'),
    ('production_head', 'staff.dashboard.view'),
    ('marketing_sales_head', 'staff.dashboard.view'),
    ('operations_head', 'staff.dashboard.view'),
    ('finance_head', 'staff.dashboard.view'),
    ('ice_cream_maker', 'staff.dashboard.view'),
    ('shop_crew', 'staff.dashboard.view'),
    ('cart_vendor', 'staff.dashboard.view'),
    ('delivery_rider', 'staff.dashboard.view');

CREATE TABLE IF NOT EXISTS employees (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NULL UNIQUE,
    role_key          VARCHAR(40) NOT NULL,
    department_id     INT NOT NULL,
    full_name         VARCHAR(100) NOT NULL,
    email             VARCHAR(120) NULL UNIQUE,
    phone             VARCHAR(30) NULL,
    employment_status ENUM('active', 'inactive', 'planned') NOT NULL DEFAULT 'active',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY employee_position_name (role_key, full_name),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (role_key) REFERENCES roles(role_key),
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

INSERT IGNORE INTO employees (role_key, department_id, full_name, employment_status)
SELECT r.role_key, r.department_id, staff.full_name, 'active'
FROM roles r
JOIN (
    SELECT 'general_manager' AS role_key, 'Melven Eran' AS full_name UNION ALL
    SELECT 'production_head', 'Diether Salo' UNION ALL
    SELECT 'marketing_sales_head', 'Erwin Lacida' UNION ALL
    SELECT 'operations_head', 'Levy Catipay' UNION ALL
    SELECT 'finance_head', 'Rey Canubas'
) staff ON staff.role_key=r.role_key;

CREATE TABLE IF NOT EXISTS audit_logs (
    id            BIGINT AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NULL,
    action_key    VARCHAR(80) NOT NULL,
    entity_type   VARCHAR(80) NOT NULL,
    entity_id     BIGINT NULL,
    details       TEXT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY audit_entity (entity_type, entity_id, created_at),
    KEY audit_actor (actor_user_id, created_at),
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS products (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    category  ENUM('Budget', 'Scoops', 'Take-home', 'Party') NOT NULL,
    price     DECIMAL(10,2) NOT NULL,
    flavours  INT NOT NULL DEFAULT 1,
    description VARCHAR(500) NULL,
    image     VARCHAR(255) NULL,
    stock_qty INT NOT NULL DEFAULT 100,
    delivery_required TINYINT(1) NOT NULL DEFAULT 0,
    available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ice_cream_addons (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    name   VARCHAR(80) NOT NULL UNIQUE,
    fee    DECIMAL(10,2) NOT NULL DEFAULT 0,
    available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS product_sizes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    product_id       INT NOT NULL,
    name             VARCHAR(80) NOT NULL,
    price_adjustment DECIMAL(10,2) NOT NULL DEFAULT 0,
    available        TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY product_size_name (product_id,name),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

INSERT IGNORE INTO ice_cream_addons (name,fee) VALUES
    ('Chocolate chips',15),
    ('Sprinkles',10),
    ('Crushed Oreo',20),
    ('Caramel sauce',15),
    ('Marshmallows',15),
    ('Chopped nuts',20);

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Small',0 FROM products p
WHERE p.category IN ('Budget','Scoops') AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id);

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Medium',0 FROM products p
WHERE p.category IN ('Budget','Scoops') AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id AND ps.name='Medium');

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Large',20 FROM products p
WHERE p.category IN ('Budget','Scoops') AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id AND ps.name='Large');

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Regular',0 FROM products p
WHERE p.category='Take-home' AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id);

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Family',100 FROM products p
WHERE p.category='Take-home' AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id AND ps.name='Family');

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Standard',0 FROM products p
WHERE p.category='Party' AND NOT EXISTS (SELECT 1 FROM product_sizes ps WHERE ps.product_id=p.id);

CREATE TABLE IF NOT EXISTS branches (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL UNIQUE,
    address         VARCHAR(255) NOT NULL,
    phone           VARCHAR(30) NULL,
    operating_hours VARCHAR(150) NULL,
    available       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS delivery_zones (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    branch_id      INT NOT NULL,
    name           VARCHAR(100) NOT NULL,
    area_name      VARCHAR(150) NOT NULL,
    fee            DECIMAL(10,2) NOT NULL DEFAULT 0,
    minimum_order  DECIMAL(10,2) NOT NULL DEFAULT 0,
    free_over      DECIMAL(10,2) NULL,
    available      TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY branch_zone_name (branch_id,name),
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS flavours (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE,
    type        ENUM('Classic Collection', 'Signature Collection', 'Premium Collection') NOT NULL,
    color       VARCHAR(9) DEFAULT '#F9A8C0',
    description VARCHAR(200),
    image       VARCHAR(255) NULL,
    available   TINYINT(1) DEFAULT 1
);

ALTER TABLE flavours MODIFY COLUMN type ENUM('Core', 'Signature', 'International', 'Local', 'Classic Collection', 'Signature Collection', 'Premium Collection') NOT NULL;
UPDATE flavours SET type='Classic Collection' WHERE type='Core';
UPDATE flavours SET type='Signature Collection' WHERE type='Signature';
UPDATE flavours SET type='Premium Collection' WHERE type IN ('Local', 'International');
ALTER TABLE flavours MODIFY COLUMN type ENUM('Classic Collection', 'Signature Collection', 'Premium Collection') NOT NULL;

CREATE TABLE IF NOT EXISTS orders (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_no     VARCHAR(20) NOT NULL UNIQUE,
    user_id      INT NOT NULL,
    branch_id    INT NULL,
    delivery_zone_id INT NULL,
    customer_phone VARCHAR(30) NULL,
    fulfillment  ENUM('Pick-up', 'Delivery') NOT NULL,
    address      VARCHAR(255),
    delivery_lat DECIMAL(10,7) NULL,
    delivery_lng DECIMAL(10,7) NULL,
    event_date   DATE NULL,
    scheduled_at DATETIME NULL,
    payment      ENUM('Cash', 'GCash', 'Maya') NOT NULL,
    pay_ref      VARCHAR(60),
    receipt_path VARCHAR(255) NULL,
    payment_status ENUM('Unpaid', 'Awaiting verification', 'Verified', 'Rejected') NOT NULL DEFAULT 'Unpaid',
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    promo_code   VARCHAR(40) NULL,
    points_redeemed INT UNSIGNED NOT NULL DEFAULT 0,
    points_earned   INT UNSIGNED NOT NULL DEFAULT 0,
    subtotal     DECIMAL(10,2) NOT NULL DEFAULT 0,
    total        DECIMAL(10,2) NOT NULL,
    status       ENUM('Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for delivery', 'Completed', 'Cancelled') DEFAULT 'Pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id),
    FOREIGN KEY (branch_id) REFERENCES branches (id),
    FOREIGN KEY (delivery_zone_id) REFERENCES delivery_zones (id)
);

CREATE TABLE IF NOT EXISTS order_items (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    product_id INT NOT NULL,
    name       VARCHAR(100) NOT NULL,
    flavour    VARCHAR(200) NOT NULL,
    price      DECIMAL(10,2) NOT NULL,
    qty        INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products (id)
);

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='size_name')=0,
    'ALTER TABLE order_items ADD COLUMN size_name VARCHAR(80) NOT NULL DEFAULT \'Regular\'',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;
SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='addons')=0,
    'ALTER TABLE order_items ADD COLUMN addons VARCHAR(255) NOT NULL DEFAULT \'\'',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;
SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='instructions')=0,
    'ALTER TABLE order_items ADD COLUMN instructions VARCHAR(500) NOT NULL DEFAULT \'\'',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

CREATE TABLE IF NOT EXISTS reviews (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    order_id   INT NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    review     VARCHAR(1000) NOT NULL,
    approved   TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_review_per_customer_product (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products (id),
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS store_settings (
    setting_key   VARCHAR(80) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL DEFAULT ''
);
INSERT IGNORE INTO store_settings (setting_key,setting_value) VALUES
    ('gcash_account_name',''),
    ('gcash_account_number','09919211973'),
    ('gcash_qr_path',''),
    ('maya_account_name',''),
    ('maya_account_number','09385995331'),
    ('maya_qr_path',''),
    ('loyalty_points_per_100','1'),
    ('loyalty_value_per_point','1'),
    ('loyalty_min_redeem','10');

UPDATE store_settings SET setting_value='09919211973'
WHERE setting_key='gcash_account_number' AND setting_value='';
UPDATE store_settings SET setting_value='09385995331'
WHERE setting_key='maya_account_number' AND setting_value='';

CREATE TABLE IF NOT EXISTS branch_inventory (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    branch_id    INT NOT NULL,
    product_id   INT NOT NULL,
    stock_qty    INT UNSIGNED NOT NULL DEFAULT 0,
    low_stock_at INT UNSIGNED NOT NULL DEFAULT 5,
    UNIQUE KEY branch_product (branch_id,product_id),
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inventory_reservations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    branch_id  INT NOT NULL,
    product_id INT NOT NULL,
    qty        INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY order_branch_product (order_id,branch_id,product_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS inventory_history (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    branch_id    INT NOT NULL,
    product_id   INT NOT NULL,
    order_id     INT NULL,
    changed_by   INT NULL,
    movement     ENUM('restock','sale','restore','adjustment') NOT NULL,
    quantity     INT NOT NULL,
    note         VARCHAR(255) NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS promotions (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(40) NOT NULL UNIQUE,
    description    VARCHAR(255) NULL,
    discount_type  ENUM('percent','fixed','bogo','free_delivery') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL DEFAULT 0,
    minimum_order  DECIMAL(10,2) NOT NULL DEFAULT 0,
    usage_limit    INT UNSIGNED NULL,
    starts_at      DATETIME NULL,
    expires_at     DATETIME NULL,
    available      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS promotion_uses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    promotion_id INT NOT NULL,
    order_id     INT NOT NULL UNIQUE,
    user_id      INT NOT NULL,
    discount     DECIMAL(10,2) NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (promotion_id) REFERENCES promotions(id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS loyalty_accounts (
    user_id      INT PRIMARY KEY,
    points       INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    order_id   INT NULL,
    kind       ENUM('earned','redeemed','earned_reversed','redeemed_refunded') NOT NULL,
    points     INT NOT NULL,
    note       VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_loyalty_order_kind (user_id,order_id,kind),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    order_id   INT NULL,
    title      VARCHAR(120) NOT NULL,
    message    VARCHAR(500) NOT NULL,
    read_at    DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY user_unread (user_id,read_at,created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS saved_addresses (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    label      VARCHAR(50) NOT NULL,
    address    VARCHAR(255) NOT NULL,
    latitude   DECIMAL(10,7) NULL,
    longitude  DECIMAL(10,7) NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wishlists (
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id,product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payment_transactions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    method       ENUM('Cash','GCash','Maya') NOT NULL,
    reference_no VARCHAR(60) NULL,
    amount       DECIMAL(10,2) NOT NULL,
    status       ENUM('Unpaid','Awaiting verification','Verified','Rejected') NOT NULL DEFAULT 'Unpaid',
    receipt_path VARCHAR(255) NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY one_payment_per_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_transactions' AND COLUMN_NAME='receipt_path')=0,
    'ALTER TABLE payment_transactions ADD COLUMN receipt_path VARCHAR(255) NULL',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

INSERT INTO branches (name,address,phone,operating_hours)
SELECT 'Escalante Main Branch','Escalante City Poblacion',NULL,'Daily, 10:00 AM - 9:00 PM'
WHERE NOT EXISTS (SELECT 1 FROM branches WHERE name='Escalante Main Branch');

INSERT INTO delivery_zones (branch_id,name,area_name,fee,minimum_order,free_over)
SELECT b.id,'Escalante City','Escalante City',0,0,NULL
FROM branches b
WHERE b.name='Escalante Main Branch'
AND NOT EXISTS (SELECT 1 FROM delivery_zones z WHERE z.branch_id=b.id AND z.name='Escalante City');

-- Upgrade existing installations without dropping customer or order data.
SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active') = 0,
    'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image') = 0,
    'ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'created_at') = 0,
    'ALTER TABLE products ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'description') = 0,
    'ALTER TABLE products ADD COLUMN description VARCHAR(500) NULL',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'stock_qty') = 0,
    'ALTER TABLE products ADD COLUMN stock_qty INT NOT NULL DEFAULT 100',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'delivery_required') = 0,
    'ALTER TABLE products ADD COLUMN delivery_required TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'receipt_path') = 0,
    'ALTER TABLE orders ADD COLUMN receipt_path VARCHAR(255) NULL',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'payment_status') = 0,
    'ALTER TABLE orders ADD COLUMN payment_status ENUM(''Unpaid'', ''Awaiting verification'', ''Verified'', ''Rejected'') NOT NULL DEFAULT ''Unpaid''',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='branch_id')=0,'ALTER TABLE orders ADD COLUMN branch_id INT NULL','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_zone_id')=0,'ALTER TABLE orders ADD COLUMN delivery_zone_id INT NULL','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='customer_phone')=0,'ALTER TABLE orders ADD COLUMN customer_phone VARCHAR(30) NULL','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='scheduled_at')=0,'ALTER TABLE orders ADD COLUMN scheduled_at DATETIME NULL','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_fee')=0,'ALTER TABLE orders ADD COLUMN delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='discount_amount')=0,'ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='promo_code')=0,'ALTER TABLE orders ADD COLUMN promo_code VARCHAR(40) NULL','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='points_redeemed')=0,'ALTER TABLE orders ADD COLUMN points_redeemed INT UNSIGNED NOT NULL DEFAULT 0','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='points_earned')=0,'ALTER TABLE orders ADD COLUMN points_earned INT UNSIGNED NOT NULL DEFAULT 0','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='subtotal')=0,'ALTER TABLE orders ADD COLUMN subtotal DECIMAL(10,2) NOT NULL DEFAULT 0','SELECT 1');
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

ALTER TABLE orders MODIFY COLUMN status ENUM('Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for delivery', 'Completed', 'Cancelled') DEFAULT 'Pending';

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='branch_id' AND REFERENCED_TABLE_NAME='branches')=0,
    'ALTER TABLE orders ADD CONSTRAINT fk_orders_branch FOREIGN KEY (branch_id) REFERENCES branches(id)',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

SET @upgrade_sql = IF(
    (SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_zone_id' AND REFERENCED_TABLE_NAME='delivery_zones')=0,
    'ALTER TABLE orders ADD CONSTRAINT fk_orders_delivery_zone FOREIGN KEY (delivery_zone_id) REFERENCES delivery_zones(id)',
    'SELECT 1'
);
PREPARE upgrade_stmt FROM @upgrade_sql; EXECUTE upgrade_stmt; DEALLOCATE PREPARE upgrade_stmt;

INSERT INTO products (name, category, price, flavours)
SELECT product_seed.name,product_seed.category,product_seed.price,product_seed.flavours FROM (
    SELECT 'Small plastic pack' name,'Budget' category,10 price,1 flavours UNION ALL
    SELECT 'Medium plastic pack','Budget',15,1 UNION ALL
    SELECT 'Large plastic pack','Budget',20,1 UNION ALL
    SELECT 'Cornetto-style cone','Budget',25,1 UNION ALL
    SELECT 'Regular cup','Budget',30,1 UNION ALL
    SELECT 'Single scoop (cone or cup)','Scoops',40,1 UNION ALL
    SELECT 'Double scoop','Scoops',50,2 UNION ALL
    SELECT 'Half-pint','Take-home',140,1 UNION ALL
    SELECT 'Pint (473 ml)','Take-home',180,1 UNION ALL
    SELECT '1-litre tub','Take-home',240,1 UNION ALL
    SELECT 'Tub (1.5 litres)','Take-home',420,1 UNION ALL
    SELECT 'Mid-size party tub','Party',350,1 UNION ALL
    SELECT 'Party cart (2 flavours, with server, 3 hours)','Party',3500,2
) product_seed
WHERE NOT EXISTS (SELECT 1 FROM products current_product WHERE current_product.name=product_seed.name);

INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Small',0 FROM products p
WHERE p.category IN ('Budget','Scoops');
INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Medium',0 FROM products p
WHERE p.category IN ('Budget','Scoops');
INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Large',20 FROM products p
WHERE p.category IN ('Budget','Scoops');
INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Regular',0 FROM products p
WHERE p.category='Take-home';
INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Family',100 FROM products p
WHERE p.category='Take-home';
INSERT IGNORE INTO product_sizes (product_id,name,price_adjustment)
SELECT p.id,'Standard',0 FROM products p
WHERE p.category='Party';

UPDATE products SET delivery_required=1
WHERE name='Party cart (2 flavours, with server, 3 hours)' AND category='Party';
UPDATE products
SET description='Party cart with a server for 3 hours, two flavours, cones and cups. Book online for delivery to your event venue.'
WHERE name='Party cart (2 flavours, with server, 3 hours)' AND category='Party'
AND (description IS NULL OR description='');

INSERT INTO branch_inventory (branch_id,product_id,stock_qty,low_stock_at)
SELECT b.id,p.id,p.stock_qty,5
FROM branches b CROSS JOIN products p
WHERE b.name='Escalante Main Branch'
AND NOT EXISTS (SELECT 1 FROM branch_inventory bi WHERE bi.branch_id=b.id AND bi.product_id=p.id);

INSERT IGNORE INTO loyalty_accounts (user_id)
SELECT id FROM users WHERE role='customer';

UPDATE orders SET branch_id=(SELECT id FROM branches WHERE name='Escalante Main Branch' LIMIT 1) WHERE branch_id IS NULL;
UPDATE orders o JOIN users u ON u.id=o.user_id SET o.customer_phone=u.phone WHERE o.customer_phone IS NULL AND u.phone IS NOT NULL;

INSERT INTO payment_transactions (order_id,method,reference_no,amount,status,receipt_path)
SELECT o.id,o.payment,o.pay_ref,o.total,o.payment_status,o.receipt_path
FROM orders o
LEFT JOIN payment_transactions p ON p.order_id=o.id
WHERE p.id IS NULL;

UPDATE orders
SET payment_status='Awaiting verification'
WHERE payment IN ('GCash','Maya')
  AND receipt_path IS NOT NULL
  AND receipt_path<>''
  AND payment_status='Unpaid'
  AND status<>'Cancelled';

UPDATE payment_transactions p
JOIN orders o ON o.id=p.order_id
SET p.reference_no=o.pay_ref,
    p.receipt_path=o.receipt_path,
    p.status=o.payment_status
WHERE o.payment IN ('GCash','Maya')
  AND o.receipt_path IS NOT NULL
  AND o.receipt_path<>''
  AND o.payment_status='Awaiting verification'
  AND o.status<>'Cancelled'
  AND p.status='Unpaid';

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(120) NOT NULL,
    topic      ENUM('General', 'Party order', 'Reseller inquiry', 'Feedback') NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(120) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add each matching PNG to assets/flavours/ to display it on the flavours page.
INSERT IGNORE INTO flavours (name, type, color, description, image) VALUES
    ('Buko Pandan', 'Classic Collection', '#A8E6A3', 'Young coconut, pandan leaf, carabao milk', 'assets/flavours/buko_pandan.png'),
    ('Strawberry', 'Classic Collection', '#F9A8C0', 'Strawberry purée, cream', 'assets/flavours/strawberry.png'),
    ('Carabao Milk Vanilla', 'Classic Collection', '#FFF1D0', 'Fresh carabao milk, vanilla', 'assets/flavours/carabao_milk_vanilla.png'),
    ('Roseberry Bliss', 'Signature Collection', '#F48FB1', 'Strawberry, raspberry and rose petals', 'assets/flavours/roseberry_bliss.png'),
    ('Golden Quince', 'Signature Collection', '#F6C945', 'Sweet quince fruit', 'assets/flavours/golden_quince.png'),
    ('Citrus Garden', 'Signature Collection', '#F6A04D', 'Grapefruit and rosemary', 'assets/flavours/citrus_garden.png'),
    ('Purple Velvet', 'Signature Collection', '#B39DDB', 'Blackcurrant and lavender', 'assets/flavours/purple_velvet.png'),
    ('Chai Dream', 'Signature Collection', '#B98B63', 'Milk tea, cinnamon and cardamom', 'assets/flavours/chai_dream.png'),
    ('Berry Yogurt Swirl', 'Signature Collection', '#9575CD', 'Blueberry and raspberry', 'assets/flavours/berry_yogurt_swirl.png'),
    ('Vanilla Pear Crumble', 'Signature Collection', '#F3E5C8', 'Pear and vanilla biscuit', 'assets/flavours/vanilla_pear_crumble.png'),
    ('Saffron Pistachio', 'Signature Collection', '#E8C547', 'Saffron and roasted pistachio', 'assets/flavours/saffron_pistachio.png'),
    ('Royal Spumoni', 'Signature Collection', '#B8E0A0', 'Pistachio, cherry and chocolate', 'assets/flavours/royal_spumoni.png'),
    ('Matcha Dream', 'Premium Collection', '#8BC34A', 'Japanese matcha green tea', 'assets/flavours/matcha_dream.png'),
    ('Choco Stracciatella', 'Premium Collection', '#F5F0EA', 'Milk ice cream with fine chocolate flakes', 'assets/flavours/choco_stracciatella.png'),
    ('Pistachio Bliss', 'Premium Collection', '#C5E1A5', 'Roasted pistachio', 'assets/flavours/pistachio_bliss.png'),
    ('Black Sesame Magic', 'Premium Collection', '#78909C', 'Roasted black sesame', 'assets/flavours/black_sesame_magic.png'),
    ('Sakura Delight', 'Premium Collection', '#F8BBD0', 'Cherry blossom (sakura)', 'assets/flavours/sakura_delight.png'),
    ('Golden Saffron', 'Premium Collection', '#E0A800', 'Saffron', 'assets/flavours/golden_saffron.png'),
    ('Honeycomb Crunch', 'Premium Collection', '#E6A23C', 'Honey and crunchy honeycomb toffee', 'assets/flavours/honeycomb_crunch.png'),
    ('Dulce Caramel', 'Premium Collection', '#C68E5A', 'Dulce de leche caramel', 'assets/flavours/dulce_caramel.png'),
    ('Belgian Chocolate', 'Premium Collection', '#6D4C41', 'Belgian chocolate', 'assets/flavours/belgian_chocolate.png'),
    ('French Vanilla', 'Premium Collection', '#FFF8E1', 'Rich French-style vanilla custard', 'assets/flavours/french_vanilla.png'),
    ('Cookies & Cream', 'Premium Collection', '#ECEFF1', 'Chocolate cookies and cream', 'assets/flavours/cookies_cream.png'),
    ('Blueberry Cheesecake', 'Premium Collection', '#9FA8DA', 'Blueberry and cheesecake pieces', 'assets/flavours/blueberry_cheesecake.png');

SELECT 'users' AS table_name, COUNT(*) AS row_count FROM users
UNION ALL SELECT 'products', COUNT(*) FROM products
UNION ALL SELECT 'branches', COUNT(*) FROM branches
UNION ALL SELECT 'flavours', COUNT(*) FROM flavours
UNION ALL SELECT 'store_settings', COUNT(*) FROM store_settings
UNION ALL SELECT 'employees', COUNT(*) FROM employees
UNION ALL SELECT 'roles', COUNT(*) FROM roles;

