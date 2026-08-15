<?php
$servername = "sql107.infinityfree.com";
$username = "if0_39537152";
$password = "ybuKCyk8qWj3gJl"; // استبدل بكلمة المرور الفعلية
$dbname = "if0_39537152_mol_database";
// إنشاء الاتصال
$conn = mysqli_connect($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// التحقق من الاتصال
if (!$conn) {
    die("فشل الاتصال: " . mysqli_connect_error());
}
//echo "تم الاتصال بنجاح";
?>