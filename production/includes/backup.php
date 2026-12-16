<?php

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database_name = "mawadi";

// Get connection object and set the charset
$conn = mysqli_connect($host, $username, $password, $database_name);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
$conn->set_charset("utf8");

// Get All Table Names From the Database
$tables = array();
$sql = "SHOW TABLES";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error getting tables: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_row($result)) {
    $tables[] = $row[0];
}

$sqlScript = "";
foreach ($tables as $table) {
    
    // Prepare SQL script for creating table structure
    $query = "SHOW CREATE TABLE $table";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("Error getting table structure: " . mysqli_error($conn));
    }

    $row = mysqli_fetch_row($result);
    $sqlScript .= "\n\n" . $row[1] . ";\n\n";
    
    // Prepare SQL script for dumping data for each table
    $query = "SELECT * FROM $table";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("Error getting data from $table: " . mysqli_error($conn));
    }

    $columnCount = mysqli_num_fields($result);

    while ($row = mysqli_fetch_assoc($result)) {
        $sqlScript .= "INSERT INTO $table VALUES(";

        foreach ($row as $key => $value) {
            $value = mysqli_real_escape_string($conn, $value);
            $sqlScript .= "'$value',";
        }

        $sqlScript = rtrim($sqlScript, ',');
        $sqlScript .= ");\n";
    }

    $sqlScript .= "\n"; 
}

// Save the SQL script to a backup file
$backup_file_name = $database_name . '_backup_' . date("Y-m-d") . '.sql';
$fileHandler = fopen($backup_file_name, 'w+');
$number_of_lines = fwrite($fileHandler, $sqlScript);
fclose($fileHandler);

// Download the SQL backup file to the browser
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename=' . basename($backup_file_name));
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($backup_file_name));
ob_clean();
flush();
readfile($backup_file_name);

// Remove the backup file
unlink($backup_file_name);

// Close the database connection
mysqli_close($conn);
?>
