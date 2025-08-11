-- Fix MariaDB Connection Issues for phpMyAdmin
-- Run this script in MariaDB command line or through another database client

-- 1. Create/Update root user with proper permissions for localhost
CREATE USER IF NOT EXISTS 'root'@'localhost' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'localhost' WITH GRANT OPTION;

-- 2. Create/Update root user for 127.0.0.1 (alternative localhost)
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;

-- 3. Create/Update root user for % (any host) - for development only
CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;

-- 4. Create a dedicated user for the luxury_dining database
CREATE USER IF NOT EXISTS 'luxury_user'@'localhost' IDENTIFIED BY 'luxury_pass';
GRANT ALL PRIVILEGES ON luxury_dining.* TO 'luxury_user'@'localhost';

-- 5. Flush privileges to apply changes
FLUSH PRIVILEGES;

-- 6. Show current users to verify
SELECT User, Host FROM mysql.user WHERE User = 'root' OR User = 'luxury_user';
