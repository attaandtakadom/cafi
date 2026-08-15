<?php
// test_images.php
include("./include/connection.php");

$query = "SELECT id, section_name, default_image FROM section";
$result = mysqli_query($conn, $query);

echo "<h1>فحص وجود ملفات الصور</h1>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>القسم</th><th>اسم الملف</th><th>موجود؟</th><th>مسار كامل</th></tr>";

while($row = mysqli_fetch_assoc($result)) {
    $file_path = $_SERVER['DOCUMENT_ROOT'].'/uploads/sections/'.$row['default_image'];
    $exists = file_exists($file_path) ? 'نعم' : 'لا';
    
    echo "<tr>";
    echo "<td>".$row['id']."</td>";
    echo "<td>".$row['section_name']."</td>";
    echo "<td>".$row['default_image']."</td>";
    echo "<td>".$exists."</td>";
    echo "<td>".$file_path."</td>";
    echo "</tr>";
}

echo "</table>";
?>