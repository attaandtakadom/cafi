<?php
require_once "../include/connection.php";

// اختر أي قسم موجود
$result = $conn->query("SELECT id FROM section LIMIT 1");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $test_id = $row['id'];
    
    // جرب الحذف
    if ($conn->query("DELETE FROM section WHERE id = $test_id")) {
        echo "تم الحذف بنجاح. عدد الصفوف المتأثرة: " . $conn->affected_rows;
    } else {
        echo "خطأ: " . $conn->error;
    }
} else {
    echo "لا توجد أقسام لاختبار الحذف";
}