/* =====================================================
CREATE DATABASE
===================================================== */

CREATE DATABASE IF NOT EXISTS diet_tracker;
USE diet_tracker;


/* =====================================================
DROP TABLES (SAFE ORDER)
===================================================== */

DROP TABLE IF EXISTS favorite_foods;
DROP TABLE IF EXISTS water_intake;
DROP TABLE IF EXISTS meal_logs;
DROP TABLE IF EXISTS foods;
DROP TABLE IF EXISTS users;


/* =====================================================
USERS TABLE
===================================================== */

CREATE TABLE users (

    id INT AUTO_INCREMENT PRIMARY KEY,

    username VARCHAR(100) NOT NULL,

    email VARCHAR(150) UNIQUE NOT NULL,

    password VARCHAR(255) NOT NULL,

    age INT NULL,
    gender VARCHAR(20) NULL,
    height FLOAT NULL,
    weight FLOAT NULL,

    daily_calorie_target INT DEFAULT 2000,
    water_intake_goal FLOAT DEFAULT 3,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);



/* =====================================================
FOODS MASTER TABLE
===================================================== */

CREATE TABLE foods (

    id INT AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(200) NOT NULL,

    calories_per_100g FLOAT NOT NULL,

    protein_per_100g FLOAT DEFAULT 0,
    carbs_per_100g FLOAT DEFAULT 0,
    fat_per_100g FLOAT DEFAULT 0,

    food_type VARCHAR(50) DEFAULT 'Veg'

);



/* =====================================================
MEAL LOGS (MAIN USER DATA)
===================================================== */

CREATE TABLE meal_logs (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    food_name VARCHAR(255) NOT NULL,

    meal_type VARCHAR(50) DEFAULT 'Meal',

    quantity_grams FLOAT NOT NULL,

    calories_consumed FLOAT NOT NULL,

    logged_date DATE NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE

);



/* =====================================================
WATER INTAKE (VERY IMPORTANT)
===================================================== */

CREATE TABLE water_intake (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    log_date DATE NOT NULL,

    logged_ml INT DEFAULT 0,

    UNIQUE(user_id, log_date),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE

);



/* =====================================================
FAVORITE FOODS
===================================================== */

CREATE TABLE favorite_foods (

    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    food_id INT NOT NULL,

    UNIQUE(user_id, food_id),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (food_id)
        REFERENCES foods(id)
        ON DELETE CASCADE

);



/* =====================================================
INSERT DEFAULT FOODS (VERY IMPORTANT)
===================================================== */

INSERT INTO foods
(name,calories_per_100g,protein_per_100g,carbs_per_100g,fat_per_100g,food_type)

VALUES

('Rice cooked',130,2.4,28,0.2,'Grains'),
('Chicken breast',165,31,0,3.6,'Non-Veg'),
('Milk',60,3.2,5,3.3,'Dairy'),
('Banana',89,1.1,23,0.3,'Fruits'),
('Egg boiled',155,13,1.1,11,'Non-Veg'),
('Chapati',297,11,55,3,'Grains'),
('Apple',52,0.3,14,0.2,'Fruits'),
('Paneer',265,18,1.2,20,'Dairy');
