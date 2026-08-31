CREATE DATABASE IF NOT EXISTS papoutsomageia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE papoutsomageia;
CREATE TABLE admins (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, image_url TEXT NULL, sort_order INT DEFAULT 0);
CREATE TABLE products (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id INT UNSIGNED NOT NULL, name VARCHAR(180) NOT NULL, price DECIMAL(10,2) NULL, description TEXT NULL, image_url TEXT NULL, badge VARCHAR(40) NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE CASCADE);
INSERT INTO categories(name,image_url,sort_order) VALUES
('Γυναικεία','https://images.unsplash.com/photo-1543163521-1bf539c55dd2?auto=format&fit=crop&w=900&q=80',1),
('Ανδρικά','https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=900&q=80',2),
('Παιδικά','https://images.unsplash.com/photo-1551107696-a4b0c5a0d9a2?auto=format&fit=crop&w=900&q=80',3),
('Αθλητικά','https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=900&q=80',4),
('Δερμάτινα & Αξεσουάρ','https://images.unsplash.com/photo-1523779917675-b6ed3a42a561?auto=format&fit=crop&w=900&q=80',5);
-- Demo admin. Change the password immediately after first login.
INSERT INTO admins(username,password_hash) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.g5wV7wQ9oX0hG3O2');
-- Demo products
INSERT INTO products(category_id,name,price,description,image_url,badge,active) VALUES
(4,'Αθλητικό sneaker',79.90,'Ενδεικτικό προϊόν — αντικατάστησέ το από το Admin Panel.','https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80','New',1),
(1,'Γυναικείο παπούτσι',69.90,'Ενδεικτικό προϊόν — αντικατάστησέ το από το Admin Panel.','https://images.unsplash.com/photo-1495555961986-6d4c1ecb7be3?auto=format&fit=crop&w=800&q=80','New',1),
(2,'Ανδρικό δερμάτινο',89.90,'Ενδεικτικό προϊόν — αντικατάστησέ το από το Admin Panel.','https://images.unsplash.com/photo-1614252235316-8c857d38b5f4?auto=format&fit=crop&w=800&q=80','',1),
(3,'Παιδικό sneaker',49.90,'Ενδεικτικό προϊόν — αντικατάστησέ το από το Admin Panel.','https://images.unsplash.com/photo-1551107696-a4b0c5a0d9a2?auto=format&fit=crop&w=800&q=80','Kids',1);
