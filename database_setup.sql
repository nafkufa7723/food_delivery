-- Initial Database Setup for QuickBite
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'restaurant_owner', 'driver', 'admin') DEFAULT 'customer',
    google_id VARCHAR(255) NULL,
    two_factor_enabled TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    owner_user_id INT NULL,
    cuisine VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT 'default-rest.jpg',
    delivery_time VARCHAR(50) DEFAULT '30 min',
    rating DECIMAL(2,1) DEFAULT 4.5,
    is_featured TINYINT(1) DEFAULT 0,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8)
    FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(10) -- Emoji or icon class
);

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    category VARCHAR(100),
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT 'default-food.jpg',
    emoji VARCHAR(10) DEFAULT '🍔',
    rating DECIMAL(2,1) DEFAULT 4.0,
    availability TINYINT(1) DEFAULT 1,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    restaurant_id INT,
    customer_name VARCHAR(255),
    delivery_address TEXT,
    items_summary TEXT, -- Kept for quick UI rendering
    total_price DECIMAL(10,2),
    payment_method VARCHAR(50),
    payment_status VARCHAR(50),
    status VARCHAR(50) DEFAULT 'pending', -- pending, accepted, cooking, picked, delivered
    assigned_driver_id INT,
    eta_minutes INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL,
    price_at_time DECIMAL(10,2), -- Historical price at time of purchase
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS delivery_drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(255),
    phone VARCHAR(20),
    status VARCHAR(20) DEFAULT 'Available',
    deliveries_today INT DEFAULT 0,
    rating DECIMAL(2,1) DEFAULT 5.0,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS delivery_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS security_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    status ENUM('success', 'failure') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id)
);

CREATE TABLE IF NOT EXISTS trusted_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, ip_address)
);

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(20),
    restaurant_id INT,
    customer_name VARCHAR(255),
    rating INT,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample Data
INSERT INTO categories (name, icon) VALUES ('Pizza', '🍕'), ('Burger', '🍔'), ('Sushi', '🍣'), ('Drinks', '🍹');

-- First, make sure you're using the correct database
USE quickbite_db;

-- Insert sample restaurants
INSERT INTO restaurants (name, slug, cuisine, description, rating, delivery_time, is_featured) VALUES
('Pizza Palace', 'pizza-palace', 'Pizza', 'Authentic Italian pizzas baked in wood-fired oven', 4.8, '25-35 min', 1),
('Burger House', 'burger-house', 'Burger', 'Juicy gourmet burgers with fresh ingredients', 4.7, '20-30 min', 1),
('Sushi Master', 'sushi-master', 'Sushi', 'Fresh and authentic Japanese sushi', 4.9, '30-40 min', 1),
('Pasta Paradise', 'pasta-paradise', 'Pasta', 'Homemade pasta with delicious sauces', 4.6, '25-35 min', 0),
('Taco Fiesta', 'taco-fiesta', 'Tacos', 'Authentic Mexican tacos and burritos', 4.5, '20-30 min', 0),
('Wok This Way', 'wok-this-way', 'Asian', 'Delicious stir-fry and noodle dishes', 4.7, '25-35 min', 0);

-- Insert sample menu items for Pizza Palace (id 1)
INSERT INTO menu_items (restaurant_id, category, name, description, price, emoji) VALUES
(1, 'Pizza', 'Margherita Pizza', 'Fresh mozzarella, tomato sauce, basil', 350, '🍕'),
(1, 'Pizza', 'Pepperoni Pizza', 'Spicy pepperoni, mozzarella, tomato sauce', 420, '🍕'),
(1, 'Pizza', 'Hawaiian Pizza', 'Ham, pineapple, mozzarella', 390, '🍍');

-- Insert sample menu items for Burger House (id 2)
INSERT INTO menu_items (restaurant_id, category, name, description, price, emoji) VALUES
(2, 'Burgers', 'Classic Cheeseburger', 'Beef patty, cheddar cheese, lettuce, tomato', 250, '🍔'),
(2, 'Burgers', 'Double Smash Burger', 'Two beef patties, double cheese, special sauce', 350, '🍔'),
(2, 'Sides', 'Crispy Fries', 'Golden crispy french fries', 80, '🍟');

-- Insert sample menu items for Sushi Master (id 3)
INSERT INTO menu_items (restaurant_id, category, name, description, price, emoji) VALUES
(3, 'Sushi', 'California Roll', 'Crab, avocado, cucumber', 450, '🍣'),
(3, 'Sushi', 'Dragon Roll', 'Eel, avocado, cucumber, eel sauce', 580, '🐉'),
(3, 'Sushi', 'Spicy Tuna Roll', 'Tuna, spicy mayo, cucumber', 520, '🌶️');

-- Insert sample user (admin)
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@quickbite.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample customer
INSERT INTO users (name, email, password, role) VALUES
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');