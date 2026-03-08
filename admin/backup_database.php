<?php
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Set timeout to unlimited
set_time_limit(0);

// Get all tables
$tables = [];
$result = mysqli_query($conn, "SHOW TABLES");
while ($row = mysqli_fetch_row($result)) {
    $tables[] = $row[0];
}

// Start building SQL dump
$sql = "-- Database Backup for " . SITE_NAME . "\n";
$sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$sql .= "-- --------------------------------------------------\n\n";

// Loop through tables
foreach ($tables as $table) {
    // Get create table syntax
    $result = mysqli_query($conn, "SHOW CREATE TABLE $table");
    $row = mysqli_fetch_row($result);
    $sql .= "\n-- Table structure for table `$table`\n";
    $sql .= "DROP TABLE IF EXISTS `$table`;\n";
    $sql .= $row[1] . ";\n\n";
    
    // Get table data
    $result = mysqli_query($conn, "SELECT * FROM $table");
    $num_fields = mysqli_num_fields($result);
    
    if (mysqli_num_rows($result) > 0) {
        $sql .= "-- Dumping data for table `$table`\n";
        
        while ($row = mysqli_fetch_row($result)) {
            $sql .= "INSERT INTO `$table` VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                $row[$j] = addslashes($row[$j]);
                $row[$j] = str_replace("\n", "\\n", $row[$j]);
                if (isset($row[$j])) {
                    $sql .= '"' . $row[$j] . '"';
                } else {
                    $sql .= 'NULL';
                }
                if ($j < ($num_fields - 1)) {
                    $sql .= ',';
                }
            }
            $sql .= ");\n";
        }
    }
    $sql .= "\n";
}

// Set headers for download
$filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($sql));

echo $sql;
exit();
?>