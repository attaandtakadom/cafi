<?php
session_start();
include("./include/connection.php");
include("file/header5.php");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>متجرنا</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<main>
    <!-- تضمين مكون البحث -->
    <?php include "file/searsh_component.php"; ?>
    
    <!-- باقي محتوى الصفحة -->
    <div class="other-content">
        <!-- محتوى إضافي للصفحة -->
    </div>
</main>

<?php include "footer.php"; ?>
</body>
</html>