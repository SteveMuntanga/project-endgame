CREATE TABLE likes (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    listing_id VARCHAR(64) NOT NULL,
    last_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    UNIQUE KEY unique_user_product (user_id, listing_id)
);

CREATE TABLE users (
    user_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    profile_id VARCHAR(64) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    username VARCHAR(150) NOT NULL,
    bio VARCHAR(300) DEFAULT NULL,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    town_id INT NOT NULL,
    listing_eligible BOOLEAN NOT NULL DEFAULT FALSE,
    verified_badge BOOLEAN NOT NULL DEFAULT FALSE,
    profile_picture VARCHAR(100) NOT NULL DEFAULT 'default_profile_picture.jpg',
    cover_photo VARCHAR(100) NOT NULL DEFAULT 'default_cover_photo.jpg',
    pwd VARCHAR(255) NOT NULL,
    username_changed DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    failed_attempts int NOT NULL DEFAULT 0,
    last_reset  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    last_failed datetime NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    last_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP()
);

CREATE TABLE pending_users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    username VARCHAR(150) NOT NULL,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    town_id INT NOT NULL,
    pwd varchar(255) NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE categories (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) UNIQUE NOT NULL,
    category_bio VARCHAR(250),
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE listings (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id VARCHAR(64) NOT NULL UNIQUE,
    seller_id INT NOT NULL,
    category_id INT NOT NULL,
    condition_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    delivery_fee INT NOT NULL,
    price INT NOT NULL,
    min_price INT NOT NULL,
    specs VARCHAR(3000),
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE sponsored (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id VARCHAR(64) NOT NULL UNIQUE,
    end_date DATETIME NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE product_conditions (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    condition_name VARCHAR(25) NOT NULL UNIQUE,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

INSERT INTO product_conditions(condition_name) VALUES
('Brand new (boxed)'),
('New (open box)'),
('New Preowned'),
('Used');

CREATE TABLE resets (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    token VARCHAR(64) NOT NULL UNIQUE,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE listing_pics (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id VARCHAR(64) NOT NULL UNIQUE,
    image_name varchar(100) NOT NULL UNIQUE,
    image_order tinyint unsigned NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
    UNIQUE KEY unique_listing_image_order (listing_id,image_order)
);

CREATE TABLE cart_items (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    listing_id VARCHAR(64) NOT NULL,
    price INT NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    UNIQUE KEY unique_user_product (user_id, listing_id)
);

CREATE TABLE orders (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(40) NOT NULL UNIQUE,
    listing_id VARCHAR(64) NOT NULL,
    price INT NOT NULL,
    user_id INT NOT NULL,
    address_id INT DEFAULT NULL,
    order_status ENUM('Awaiting Payment', 'Automatically Cancelled', 'Awaiting Seller', 'In Transit', 'Awaiting Settlement', 'Order Fulfilled') NOT NULL DEFAULT 'Awaiting Payment',
    last_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE delivery_receipts (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(40) NOT NULL UNIQUE,
    image_name VARCHAR(40) NOT NULL UNIQUE,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE management (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    user_role ENUM('Admin', 'Moderator') NOT NULL DEFAULT 'Moderator',
    system_password VARCHAR(255) NOT NULL DEFAULT '',
    system_otp VARCHAR(255) DEFAULT NULL,
    otp_last_sent DATETIME NOT NULL DEFAULT '2000-01-01 00:00:00',
    password_last_generated DATETIME NOT NULL DEFAULT '2000-01-01 00:00:00',
    last_failed DATETIME NOT NULL DEFAULT '2000-01-01 00:00:00',
    last_login DATETIME NOT NULL DEFAULT '2000-01-01 00:00:00',
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE complaints (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    complaint VARCHAR(3000) NOT NULL,
    user_role ENUM('Admin', 'Moderator') NOT NULL DEFAULT 'Moderator',
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE towns (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    town_name VARCHAR(50) NOT NULL UNIQUE,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE addresses (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    address_name VARCHAR(300),
    town_id INT NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE listing_applications (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    fb_listing_link VARCHAR(200) NOT NULL UNIQUE,
    ig_link VARCHAR(100) NOT NULL UNIQUE,
    declined BOOLEAN NOT NULL DEFAULT FALSE,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE mtn_momo_withdrawal_fees (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    min_amount DECIMAL(10,2) NOT NULL,
    max_amount DECIMAL(10,2) NOT NULL,
    charge DECIMAL(10,2) NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

INSERT INTO mtn_momo_withdrawal_fees (min_amount, max_amount, charge)
VALUES
(5, 150, 2.50),
(151, 300, 5.00),
(301, 500, 10.00),
(501, 1000, 20.00),
(1001, 2000, 30.00),
(2001, 3000, 40.00),
(3001, 5000, 55.00),
(5001, 10000, 60.00);

remaining
- footer intergration

addresses
LUSAKA
    INSERT INTO addresses (town_id, address_name) VALUES (1, "Lusaka Central Post Office
    Main Office
    Cairo Road, Lusaka Central, Lusaka");
    INSERT INTO addresses (town_id, address_name) VALUES (1, "Kabulonga Post Office
    Branch Office
    Kabulonga Shopping Centre");

    

NDOLA
    INSERT INTO addresses (town_id, address_name) VALUES (6, "Ndola Main Post Office
    Main Office
    Broadway, Ndola Central");

INSERT INTO addresses (town_id, address_name)
SELECT t.id, CONCAT(t.town_name, ' Main Post Office')
FROM towns t
JOIN (
    SELECT 'Lusaka' AS town_name
    UNION ALL SELECT 'Kafue'
    UNION ALL SELECT 'Chongwe'
    UNION ALL SELECT 'Ndola'
    UNION ALL SELECT 'Kitwe'
    UNION ALL SELECT 'Chingola'
    UNION ALL SELECT 'Mufulira'
    UNION ALL SELECT 'Livingstone'
    UNION ALL SELECT 'Choma'
    UNION ALL SELECT 'Mazabuka'
    UNION ALL SELECT 'Kabwe'
    UNION ALL SELECT 'Kapiri Mposhi'
    UNION ALL SELECT 'Mumbwa'
    UNION ALL SELECT 'Chipata'
    UNION ALL SELECT 'Petauke'
    UNION ALL SELECT 'Katete'
    UNION ALL SELECT 'Mongu'
    UNION ALL SELECT 'Kaoma'
    UNION ALL SELECT 'Senanga'
    UNION ALL SELECT 'Kasama'
    UNION ALL SELECT 'Mbala'
    UNION ALL SELECT 'Luwingu'
    UNION ALL SELECT 'Mansa'
    UNION ALL SELECT 'Kawambwa'
    UNION ALL SELECT 'Nchelenge'
    UNION ALL SELECT 'Solwezi'
    UNION ALL SELECT 'Mufumbwe'
    UNION ALL SELECT 'Kasempa'
    UNION ALL SELECT 'Chinsali'
    UNION ALL SELECT 'Mpika'
    UNION ALL SELECT 'Isoka'
) AS cities ON LOWER(TRIM(t.town_name)) = LOWER(cities.town_name)
WHERE NOT EXISTS (
    SELECT 1
    FROM addresses a
    WHERE a.town_id = t.id
    AND a.address_name = CONCAT(t.town_name, ' Main Post Office')
);

INSERT INTO towns (town_name) VALUES 
-- Lusaka Province
('Lusaka'), ('Chongwe'), ('Kafue'), ('Chirundu'), ('Luangwa'),

-- Copperbelt Province
('Ndola'), ('Kitwe'), ('Chingola'), ('Mufulira'), ('Luanshya'), ('Kalulushi'), ('Chililabombwe'),

-- Southern Province
('Livingstone'), ('Choma'), ('Mazabuka'), ('Monze'), ('Kalomo'), ('Kazungula'), ('Namwala'), ('Siavonga'), ('Sinazongwe'), ('Pemba'), ('Zimba'),

-- Central Province
('Kabwe'), ('Kapiri Mposhi'), ('Mumbwa'), ('Mkushi'), ('Serenje'), ('Chibombo'), ('Itezhi-Tezhi'),

-- Eastern Province
('Chipata'), ('Petauke'), ('Katete'), ('Lundazi'), ('Nyimba'), ('Chama'), ('Chadiza'), ('Sinda'),

-- North-Western Province
('Solwezi'), ('Kasempa'), ('Mufumbwe'), ('Mwinilunga'), ('Kabompo'), ('Zambezi'), ('Chavuma'),

-- Western Province
('Mongu'), ('Kaoma'), ('Senanga'), ('Kalabo'), ('Sesheke'), ('Shang''ombo'), ('Lukulu'),

-- Northern Province
('Kasama'), ('Mbala'), ('Luwingu'), ('Mporokoso'), ('Chilubi'), ('Kaputa'),

-- Luapula Province
('Mansa'), ('Kawambwa'), ('Nchelenge'), ('Samfya'), ('Mwense'), ('Nsama'),

-- Muchinga Province
('Chinsali'), ('Mpika'), ('Isoka'), ('Nakonde'), ("Shiwang'andu"), ('Mafinga');

INSERT INTO categories (category_name, category_bio) VALUES
('Phone/Smartwatch', 'Mobile phones, smartphones, and wearable technology from various brands.'),

('Laptop/Desktop', 'Desktop computers, workstation systems, laptops, notebooks, and portable computers.'),

('BT Headphone/Speaker/Headset', 'Wired and wireless headphones, earbuds and headsets.'),

('Storage Media', 'USB flash drives, hard drives and SSDs'),

('Cable', 'USB, HDMI, networking and other connection cables.'),

('Gaming Console', 'Video game consoles and gaming systems.'),
('Controller', 'Gaming controllers, joysticks and gamepads.'),
('Keyboard/Mouse', 'Computer keyboards, mice and other input peripherals.'),

('Home Theater/Soundbar', 'Home theater systems, soundbars and surround sound equipment.'),

('Battery/Powerbank', 'Rechargeable batteries, power banks and portable charging solutions.'),

('TV', 'Televisions and entertainment displays.'),

('Power Station', 'Portable power stations and backup power solutions.'),
('Generator', 'Diesel, petrol and other electric generators.'),

('Camera/Drone', 'Digital cameras, photography, video recording equipment, and consumer, professional, and camera drones.'),
('Recording Microphones', 'Studio microphones, podcasting and audio recording equipment.');