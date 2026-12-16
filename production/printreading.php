<?php
// Your SQL query goes here

$pConID = $_GET['gtrid'];
$sql = "SELECT
            mawadi_transaction.id as tranId,
            mawadi_transaction.consumer_id as consumerID,
            mawadi_consumer_info.consumer_name as clientName,
            mawadi_consumer_info.consumer_reader_id as clientZone,
            mawadi_transaction.prev_reading_date as prevReadDate,
            mawadi_transaction.prev_reading as prevReading
        FROM mawadi_transaction
        INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_reader_id = '{$pConID}' && mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
        WHERE tran_show = 'Y'
        ORDER BY RIGHT(mawadi_transaction.consumer_id, 4) ASC, mawadi_transaction.consumer_id ASC";

// Database connection parameters
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mawadi";

// Create a database connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Execute the SQL query
$result = $conn->query($sql);

// Set the content type for Excel file
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=exported_data.xls");

// Start HTML table
echo '<table border="1">';

// Add column headers
echo '<tr>';
foreach ($result->fetch_assoc() as $key => $value) {
    echo '<th>' . $key . '</th>';
}
echo '</tr>';
$result->data_seek(0);
// Add data to the table
while ($row_data = $result->fetch_assoc()) {
    echo '<tr>';
    foreach ($row_data as $value) {
        echo '<td>' . $value . '</td>';
    }
    echo '</tr>';
}

// End HTML table
echo '</table>';

// Close the database connection
$conn->close();
?>