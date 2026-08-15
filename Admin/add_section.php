<?php
include "../include/connection.php";

if(isset($_POST['add_section'])) {
    $section_name = mysqli_real_escape_string($conn, $_POST['section_name']);
    
    $insert_query = "INSERT INTO section (section_name) VALUES ('$section_name')";
    if(mysqli_query($conn, $insert_query)) {
        echo "<script>alert('تمت إضافة القسم بنجاح')</script>";
    } else {
        echo "<script>alert('حدث خطأ أثناء إضافة القسم')</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة قسم جديد</title>
    <!-- إضافة روابط التصميم من لوحة التحكم -->
</head>
<body>
    <div class="main-content">
        <h2>إضافة قسم جديد</h2>
        
        <form method="post">
            <div style="margin-bottom: 15px;">
                <label for="section_name">اسم القسم:</label>
                <input type="text" id="section_name" name="section_name" required style="padding: 8px; width: 300px;">
            </div>
            
            <button type="submit" name="add_section" class="btn">
                <i class="fa fa-plus"></i> إضافة القسم
            </button>




        </form>

        <a href="admianpanel.php" class="nav-btn">
                <i class="fas fa-tachometer-alt"></i> لوحة التحكم
            </a>

            <li><a href="manage_sections.php"><i class="fa-solid fa-tags"></i> إدارة الأقسام</a></li>


    </div>
</body>
</html>