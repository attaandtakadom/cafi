<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../include/connection.php";

$result = $conn->query("SELECT * FROM section LIMIT 1");
if ($result) {
    echo "الاتصال ناجح! عدد الأقسام: " . $result->num_rows;
} else {
    echo "خطأ: " . $conn->error;
}