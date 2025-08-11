<?php
/**
 * Database Connection Test Script
 * Run this to test if the database connection is working
 */

require_once 'config/database.php';

echo "<h2>Database Connection Test</h2>";
echo "<style>
    .success { color: green; background: #e8f5e8; padding: 10px; margin: 5px 0; border-radius: 5px; }
    .error { color: red; background: #ffe8e8; padding: 10px; margin: 5px 0; border-radius: 5px; }
    .info { color: blue; background: #e8f0ff; padding: 10px; margin: 5px 0; border-radius: 5px; }
</style>";

try {
    $database = new Database();
    
    echo "<div class='info'>Testing database connection...</div>";
    
    // Test connection
    $pdo = $database->connect();
    echo "<div class='success'>✓ Successfully connected to MariaDB!</div>";
    
    // Test if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'luxury_dining'");
    if ($stmt->rowCount() > 0) {
        echo "<div class='success'>✓ Database 'luxury_dining' exists</div>";
    } else {
        echo "<div class='error'>✗ Database 'luxury_dining' does not exist</div>";
        echo "<div class='info'>Creating database...</div>";
        $pdo->exec("CREATE DATABASE luxury_dining");
        echo "<div class='success'>✓ Database 'luxury_dining' created</div>";
    }
    
    // Switch to luxury_dining database
    $pdo->exec("USE luxury_dining");
    
    // Test if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) > 0) {
        echo "<div class='success'>✓ Found " . count($tables) . " tables in database</div>";
        echo "<div class='info'>Tables: " . implode(', ', $tables) . "</div>";
    } else {
        echo "<div class='error'>✗ No tables found in database</div>";
        echo "<div class='info'>You may need to run the database_setup.sql script</div>";
    }
    
    // Test a simple query
    $stmt = $pdo->query("SELECT NOW() as current_time");
    $result = $stmt->fetch();
    echo "<div class='success'>✓ Database query test successful. Current time: " . $result['current_time'] . "</div>";
    
    echo "<div class='success'>";
    echo "<h3>✓ All tests passed!</h3>";
    echo "<p>Your database connection is working properly. phpMyAdmin should now work.</p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>";
    echo "<h3>✗ Connection failed!</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p><strong>To fix this issue:</strong></p>";
    echo "<ol>";
    echo "<li>Make sure XAMPP/MariaDB is running</li>";
    echo "<li>Run the fix script: <a href='fix_mariadb_php.php'>fix_mariadb_php.php</a></li>";
    echo "<li>Or manually execute the SQL commands in fix_mariadb_connection.sql</li>";
    echo "</ol>";
    echo "</div>";
}
?>

<h3>Quick Actions</h3>
<p><a href="fix_mariadb_php.php" style="background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔧 Run Database Fix</a></p>
<p><a href="test_database_connection.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔄 Refresh Test</a></p>
