<?php
/**
 * backend/constants.php
 * Pure constants only. Safe to include from other PHP scripts.
 *
 * Usage:
 *   require_once __DIR__ . '/constants.php';
 *
 * This file must NOT contain SQL or executable logic.
 */

/* Prevent direct browser access */
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit('Access denied');
}

/* ===== DATABASE & API CONSTANTS ===== */
define('TABLE_USERS', 'users');
define('TABLE_FOODS', 'foods');
define('TABLE_MEAL_LOGS', 'meal_logs');
define('TABLE_FAVORITES', 'favorite_foods');

/* ===== VALIDATION CONSTANTS ===== */
define('MIN_AGE', 13);
define('MAX_AGE', 120);
define('MIN_HEIGHT_CM', 100);
define('MAX_HEIGHT_CM', 250);
define('MIN_WEIGHT_KG', 20);
define('MAX_WEIGHT_KG', 500);
define('MIN_PASSWORD_LENGTH', 6);
define('MAX_USERNAME_LENGTH', 50);
define('DEFAULT_PAGE', 1);
define('DEFAULT_LIMIT', 20);

/* ===== DATE & TIME CONSTANTS ===== */
define('DATE_FORMAT_YMD', 'Y-m-d');
define('DATE_FORMAT_READABLE', 'M j, Y');
define('TIME_FORMAT_24H', 'H:i:s');
define('TIMEZONE_IST', '+05:30');

/* JWT CONSTANTS */
define('JWT_EXPIRY_SECONDS', 24 * 60 * 60); // 24 hours

/* UPLOAD CONSTANTS */
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_PROFILE_IMAGE_SIZE', 2 * 1024 * 1024); // 2MB

/* FILE & UPLOAD PATHS */
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PROFILE_IMAGES_DIR', UPLOAD_DIR . 'profiles/');
define('MAX_FILE_NAME_LENGTH', 255);

/* PAGINATION & LIMITS */
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);
define('DEFAULT_RECENT_DAYS', 30);

/* MEAL & FOOD CONSTANTS */
define('MEAL_TYPES', ['Breakfast', 'Lunch', 'Snacks', 'Dinner']);
define('FOOD_TYPES', ['Veg', 'Non-Veg', 'Dairy', 'Grains', 'Fruits', 'Vegetables']);
define('DEFAULT_MEAL_PORTION_GRAMS', 100);

/* NUTRITION CONSTANTS */
define('CALORIES_PER_GRAM_CARBS', 4);
define('CALORIES_PER_GRAM_PROTEIN', 4);
define('CALORIES_PER_GRAM_FAT', 9);
define('DAILY_WATER_GOAL_LITERS', 3.0);

/* MACRO SPLIT */
define('MACRO_SPLIT', [
    'carbs' => 40,
    'protein' => 30,
    'fat' => 30
]);

/* BMI CATEGORIES */
define('BMI_CATEGORIES', [
    'underweight' => ['min' => 0, 'max' => 18.4, 'color' => '#ff6b6b', 'risk' => 'Low'],
    'normal' => ['min' => 18.5, 'max' => 24.9, 'color' => '#51cf66', 'risk' => 'Normal'],
    'overweight' => ['min' => 25.0, 'max' => 29.9, 'color' => '#ffd43b', 'risk' => 'Increased'],
    'obese' => ['min' => 30.0, 'max' => 999, 'color' => '#ff4757', 'risk' => 'High']
]);

/* ACTIVITY LEVELS */
define('ACTIVITY_LEVELS', [
    'sedentary' => ['multiplier' => 1.2, 'desc' => 'Little/no exercise'],
    'lightly_active' => ['multiplier' => 1.375, 'desc' => 'Light 1-3 days/wk'],
    'moderately_active' => ['multiplier' => 1.55, 'desc' => 'Moderate 3-5 days/wk'],
    'very_active' => ['multiplier' => 1.725, 'desc' => 'Hard 6-7 days/wk'],
    'extremely_active' => ['multiplier' => 1.9, 'desc' => 'Very hard 2x daily']
]);

/* Macro variants */
define('MACRO_40_30_30', [40, 30, 30]);
define('MACRO_50_25_25', [50, 25, 25]);
define('MACRO_30_40_30', [30, 40, 30]);

/* ACTIVITY SHORTCUTS */
define('ACTIVITY_SEDENTARY', 1.2);
define('ACTIVITY_LIGHT', 1.375);
define('ACTIVITY_MODERATE', 1.55);
define('ACTIVITY_ACTIVE', 1.725);
define('ACTIVITY_VERY_ACTIVE', 1.9);

/* GOAL ADJUSTMENTS */
define('GOAL_LOSS_CALORIES', -500);
define('GOAL_MAINTAIN_CALORIES', 0);
define('GOAL_GAIN_CALORIES', 500);

/* HTTP STATUS */
define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_CONFLICT', 409);
define('HTTP_SERVER_ERROR', 500);

/* CACHE & API */
define('CACHE_TTL_MINUTES', 5);
define('MAX_CACHE_SIZE', 1000);
define('API_V1_PREFIX', '/api/v1');
define('CURRENT_API_VERSION', '1.0');

/* ERROR / SUCCESS CODES */
define('ERR_INVALID_EMAIL', 1001);
define('ERR_WEAK_PASSWORD', 1002);
define('ERR_USER_EXISTS', 1003);
define('ERR_INVALID_TOKEN', 1004);
define('ERR_NO_PERMISSION', 1005);
define('ERR_DUPLICATE_MEAL', 1006);

define('SUCCESS_CREATED', 2001);
define('SUCCESS_UPDATED', 2002);
define('SUCCESS_DELETED', 2003);

/* APP INFO */
define('APP_NAME', 'Diet Tracker');
define('APP_VERSION', '2.0.0');
define('DEFAULT_TIMEZONE', 'Asia/Kolkata');

/* REGEX */
define('EMAIL_REGEX', '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/');
define('PHONE_REGEX', '/^\+?[1-9]\d{1,14}$/');
define('USERNAME_REGEX', '/^[a-zA-Z0-9_]{3,50}$/');

/* BMI numeric */
define('BMI_UNDERWEIGHT', 1);
define('BMI_NORMAL', 2);
define('BMI_OVERWEIGHT', 3);
define('BMI_OBESE', 4);
define('BMI_SEVERELY_OBESE', 5);

/* UNITS */
define('UNIT_KG', 'kg');
define('UNIT_CM', 'cm');
define('UNIT_G', 'g');
define('UNIT_ML', 'ml');
define('UNIT_KCAL', 'kcal');

/* mark loaded */
define('CONSTANTS_LOADED', true);
