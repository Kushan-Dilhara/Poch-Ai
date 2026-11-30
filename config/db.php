<?php
// ---------------------------------------------------------------
// Database connection
// Every page includes this file to get $conn.
// XAMPP default login: user root with no password.
// ---------------------------------------------------------------
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "poch_ai_db";

// mysqli throws an exception if the connection fails, so we can show a friendly message
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("<h3>Could not connect to the database.</h3>
         <p>Make sure MySQL is running in XAMPP and you imported database/poch_ai_db.sql</p>");
}
?>
