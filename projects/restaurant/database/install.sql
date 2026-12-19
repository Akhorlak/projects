-- KeoraEats schema. Sample categories/products are DEMONSTRATION DATA: replace before launch.
CREATE DATABASE IF NOT EXISTS keoraeats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE keoraeats;
SET NAMES utf8mb4;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  reset_token_hash CHAR(64) NULL,
  reset_expires DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (reset_token_hash)
) ENGINE=InnoDB;

CREATE TABLE settings (k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, attempted_at), INDEX (ip, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(90) NOT NULL UNIQUE,
  image VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(140) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  short_description VARCHAR(255) NOT NULL,
  description TEXT NULL,
  ingredients TEXT NULL,
  nutrition TEXT NULL,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL,
  rating DECIMAL(2,1) NOT NULL DEFAULT 0,
  review_count INT UNSIGNED NOT NULL DEFAULT 0,
  popularity INT UNSIGNED NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX (is_active, category_id), INDEX (popularity), FULLTEXT (name, short_description)
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_options (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  group_name VARCHAR(60) NOT NULL,
  label VARCHAR(80) NOT NULL,
  price_delta DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  option_ids VARCHAR(120) NOT NULL DEFAULT '',
  quantity SMALLINT UNSIGNED NOT NULL,
  UNIQUE (cart_id, product_id, option_ids),
  FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(80) NOT NULL,
  state VARCHAR(80) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL,
  value DECIMAL(10,2) NOT NULL,
  min_subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  expires_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(20) NOT NULL UNIQUE,
  user_id INT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  customer_email VARCHAR(190) NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(80) NOT NULL,
  state VARCHAR(80) NOT NULL,
  instructions VARCHAR(500) NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  delivery_fee DECIMAL(10,2) NOT NULL,
  tax DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  coupon_code VARCHAR(40) NULL,
  payment_method VARCHAR(30) NOT NULL,
  payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  status ENUM('pending','confirmed','preparing','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (user_id), INDEX (status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  product_name VARCHAR(140) NOT NULL,
  options_text VARCHAR(255) NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  line_total DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  provider_reference VARCHAR(120) NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (product_id, user_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL,
  subject VARCHAR(120) NOT NULL, message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- DEMO DATA (prices are illustrative only)
INSERT INTO categories (id,name,slug,image,sort_order) VALUES
(1,'Rice Dishes','rice-dishes','cat-rice.jpg',1),(2,'Swallows & Soup','swallows-soup','cat-swallow.jpg',2),
(3,'Grilled Meals','grilled-meals','cat-grilled.jpg',3),(4,'Seafood','seafood','cat-seafood.jpg',4),
(5,'Fast Food','fast-food','cat-fast.jpg',5),(6,'Drinks','drinks','cat-drinks.jpg',6);

INSERT INTO products (category_id,name,slug,short_description,description,ingredients,nutrition,price,image,rating,review_count,popularity,is_featured) VALUES
(1,'Jollof Rice & Chicken','jollof-rice-chicken','Classic Nigerian jollof rice with grilled chicken and fried plantain.','Long grain rice cooked in a rich blend of tomatoes, peppers and spices, served with grilled chicken and fried plantain. (Demo copy)','Rice, tomatoes, peppers, onions, chicken, plantain, spices','Demo values: ~650 kcal',8.99,'jollof-rice.jpg',4.8,120,120,1),
(1,'Fried Rice & Prawns','fried-rice-prawns','Nigerian style fried rice with juicy prawns and vegetables.','Fried rice with prawns and mixed vegetables. (Demo copy)','Rice, prawns, carrots, peas, spices','Demo values: ~600 kcal',10.99,'fried-rice-prawns.jpg',4.7,98,98,1),
(3,'Grilled Chicken & Fries','grilled-chicken-fries','Tender grilled chicken with crispy fries and fresh salad.','Tender, juicy grilled chicken with crispy golden fries and a fresh salad. (Demo copy)','Chicken, potatoes, lettuce, tomato, herbs','Demo values: ~700 kcal',9.99,'grilled-chicken.jpg',4.6,76,76,1),
(2,'Efo Riro & Pounded Yam','efo-riro-pounded-yam','Traditional efo riro with smooth pounded yam.','Traditional spinach stew with smooth pounded yam. (Demo copy)','Spinach, peppers, palm oil, yam','Demo values: ~550 kcal',7.99,'efo-riro.jpg',4.9,64,64,1),
(5,'Beef Burger & Fries','beef-burger-fries','Juicy beef burger with fresh veggies and crispy fries.','Beef burger with fresh vegetables and fries. (Demo copy)','Beef, bun, lettuce, tomato, potatoes','Demo values: ~800 kcal',6.99,'burger-fries.jpg',4.5,52,52,0),
(3,'Spicy Chicken Wings','spicy-chicken-wings','Crispy wings with our special spicy sauce.','Crispy wings tossed in spicy sauce. (Demo copy)','Chicken wings, chili, spices','Demo values: ~500 kcal',5.99,'chicken-wings.jpg',4.6,48,48,0),
(4,'Fried Fish & Chips','fried-fish-chips','Crispy fried fish with golden chips and tartar sauce.','Fried fish with chips and tartar sauce. (Demo copy)','Fish, potatoes, batter, tartar sauce','Demo values: ~750 kcal',8.49,'fish-chips.jpg',4.4,41,41,0),
(2,'Assorted Swallow & Soup','assorted-swallow-soup','Choice of swallow with delicious meat or fish soup.','Swallow of your choice with soup. (Demo copy)','Swallow, soup, meat or fish','Demo values: ~600 kcal',9.49,'swallow-soup.jpg',4.8,37,37,0),
(6,'Fresh Fruit Juice','fresh-fruit-juice','Natural and refreshing fruit juices.','Freshly made fruit juice. (Demo copy)','Fresh fruit','Demo values: ~120 kcal',3.99,'fruit-juice.jpg',4.7,29,29,0);

INSERT INTO product_options (product_id,group_name,label,price_delta,is_default) VALUES
(3,'Choose Sauce','Ketchup',0,1),(3,'Choose Sauce','BBQ Sauce',0,0),(3,'Choose Sauce','Spicy Sauce',0,0),(3,'Choose Sauce','Garlic Sauce',0,0),
(1,'Portion','Regular',0,1),(1,'Portion','Large Portion',2.00,0);

INSERT INTO coupons (code,type,value,min_subtotal) VALUES ('WELCOME10','percent',10,0);
-- Create the first admin with: php database/create-admin.php
