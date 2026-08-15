<?php
include "../include/connection.php";

if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT * FROM section WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $section = mysqli_fetch_assoc($result);
}

if(isset($_POST['update_section'])) {
    $id = intval($_POST['id']);
    $section_name = mysqli_real_escape_string($conn, $_POST['section_name']);
    
    $update_query = "UPDATE section SET section_name = '$section_name' WHERE id = $id";
    if(mysqli_query($conn, $update_query)) {
        echo "<script>alert('تم تحديث القسم بنجاح')</script>";
        echo "<script>window.location.href='section_manager.php'</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل القسم</title>
    <!-- إضافة روابط التصميم من لوحة التحكم -->
</head>
<body>
    <div class="main-content">
        <h2>تعديل القسم</h2>
        
        <form method="post">
            <input type="hidden" name="id" value="<?= $section['id'] ?>">
            
            <div style="margin-bottom: 15px;">
                <label for="section_name">اسم القسم:</label>
                <input type="text" id="section_name" name="section_name" 
                       value="<?= $section['section_name'] ?>" required style="padding: 8px; width: 300px;">
            </div>
            
            <button type="submit" name="update_section" class="btn">
                <i class="fa fa-save"></i> حفظ التعديلات
            </button>
        </form>
    </div>
</body>
</html>