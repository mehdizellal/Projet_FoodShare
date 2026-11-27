-- Apply once to the EXISTING FoodShare database selected in phpMyAdmin.
-- Does not alter existing tables or seed data. Safe to run again.
CREATE TABLE IF NOT EXISTS user_profiles (
 user_id INT UNSIGNED NOT NULL PRIMARY KEY,
 ville VARCHAR(100) NOT NULL DEFAULT '',
 telephone VARCHAR(30) NOT NULL DEFAULT '',
 CONSTRAINT user_profiles_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
