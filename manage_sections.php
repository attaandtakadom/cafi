<?php
include "../include/connection.php";

// حذف القسم
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $delete_query = "DELETE FROM section WHERE id = $id";
    mysqli_query($conn, $delete_query);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة أقسام المتجر</title>
    <!-- إضافة روابط التصميم من لوحة التحكم -->
</head>
<body>
    <div class="main-content">
        <h2>إدارة أقسام المتجر</h2>
        
        <table class="order-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>اسم القسم</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "SELECT * FROM section ORDER BY id DESC";
                $result = mysqli_query($conn, $query);
                
                while($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['section_name']}</td>
                            <td>
                                <a href='edit_section.php?id={$row['id']}' class='btn'>
                                    <i class='fa fa-edit'></i> تعديل
                                </a>
                                <a href='manage_sections.php?delete={$row['id']}' class='btn' 
                                   onclick=\"return confirm('هل أنت متأكد من حذف هذا القسم؟')\">
                                    <i class='fa fa-trash'></i> حذف
                                </a>
                            </td>
                          </tr>";
                }
                ?>
            </tbody>
        </table>


        <li><a href="add_section.php"><i class="fa-solid fa-plus"></i>   return</a></li>

        <a href="admianpanel.php" class="nav-btn">
                <i class="fas fa-tachometer-alt"></i> لوحة التحكم
            </a>

    </div>
</body>
</html>