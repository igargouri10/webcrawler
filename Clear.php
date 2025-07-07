<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$host     = "undcemmysql.mysql.database.azure.com";
$username = "ismail_gargouri";
$database = "ismail_gargouri";
$password = "ismail6287"; // Consider moving to a secure config file

$conn = mysqli_init();
if (!$conn) {
    die("mysqli_init failed");
}

if (!mysqli_ssl_set($conn, NULL, NULL, "DigiCertGlobalRootCA.crt.pem", NULL, NULL)) {
    die("mysqli_ssl_set failed: " . mysqli_error($conn));
}

if (!mysqli_real_connect($conn, $host, $username, $password, $database, 3306)) {
    die('Failed to connect to MySQL: (' . mysqli_connect_errno() . ') ' . mysqli_connect_error());
}
echo "Successfully connected to database.\n\n";

// Order of deletion matters due to Foreign Key constraints if ON DELETE RESTRICT is used.
// With ON DELETE CASCADE, deleting from parent tables will cascade.
// It's safer to delete from child tables first if unsure.

$tables_to_clear = ["www_index", "keywords", "url_title"]; // Child first, then parents

foreach ($tables_to_clear as $table) {
    $sql = "DELETE FROM " . $table . ";";
    echo($sql . "\n");
    if ($conn->query($sql) === TRUE) {
        echo "All records from table " . $table . " deleted successfully.\n";
        // Optionally, reset auto_increment if desired (use with caution)
        // $reset_sql = "ALTER TABLE " . $table . " AUTO_INCREMENT = 1;";
        // if ($conn->query($reset_sql) === TRUE) {
        //     echo "AUTO_INCREMENT for table " . $table . " reset successfully.\n";
        // } else {
        //     echo "Error resetting AUTO_INCREMENT for table " . $table . ": " . $conn->error . "\n";
        // }
    } else {
        echo "Error clearing table " . $table . ": " . $conn->error . "\n";
    }
    echo "\n";
}

# Close the database connection.
$conn->close();
echo "System clear process complete.\n";
?>
