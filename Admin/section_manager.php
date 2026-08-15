<?php
// تفعيل عرض الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once ("../include/connection.php");

// التحقق من صلاحيات المستخدم
if (!isset($_SESSION['EMAIL'])) {
    header("Location: admin.php");
    exit();
}
if (!file_exists('../uploads/sections')) {
    mkdir('../uploads/sections', 0777, true);
}


// معالجة إضافة قسم جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_section'])) {
    try {
        $section_name = $conn->real_escape_string($_POST['section_name']);
        $default_image = 'default-section.jpg';

        if (!empty($_FILES['section_image']['name'])) {
            $allowed_types = ['image/jpeg', 'image/png'];
            $file_type = $_FILES['section_image']['type'];

            if (!in_array($file_type, $allowed_types)) {
                throw new Exception("يجب أن تكون الصورة بصيغة JPEG أو PNG فقط");
            }

            $file_name = 'section_' . time() . '.' . pathinfo($_FILES['section_image']['name'], PATHINFO_EXTENSION);
            $upload_path = '../uploads/sections/' . $file_name;

            if (move_uploaded_file($_FILES['section_image']['tmp_name'], $upload_path)) {
                $default_image = $file_name;
            }
        }

        $sql = "INSERT INTO section (section_name, default_image) VALUES ('$section_name', '$default_image')";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "تمت إضافة القسم بنجاح";
        } else {
            throw new Exception("خطأ في الإضافة: " . $conn->error);
        }

        header("Location: section_manager.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header("Location: section_manager.php");
        exit();
    }
}

// معالجة تحديث القسم
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_section'])) {
    try {
        $section_id = intval($_POST['section_id']);
        $section_name = htmlspecialchars(trim($_POST['section_name']));

        // إذا تم تحميل صورة جديدة
        if (!empty($_FILES['section_image']['name'])) {
            $image = $_FILES['section_image'];

            // التحقق من صحة الصورة
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($image['type'], $allowed_types)) {
                throw new Exception("نوع الملف غير مدعوم");
            }

            // إنشاء اسم جديد للصورة
            $file_ext = pathinfo($image['name'], PATHINFO_EXTENSION);
            $file_name = 'section_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
            $upload_path = '../uploads/sections/' . $file_name;

            // نقل الملف الجديد
            if (!move_uploaded_file($image['tmp_name'], $upload_path)) {
                throw new Exception("فشل في حفظ الملف الجديد");
            }

            // جلب اسم الصورة القديمة لحذفها
            $stmt = $conn->prepare("SELECT default_image FROM section WHERE id = ?");
            $stmt->bind_param("i", $section_id);
            $stmt->execute();
            $old_image = $stmt->get_result()->fetch_assoc()['default_image'];

            // تحديث البيانات مع الصورة الجديدة
            $update_stmt = $conn->prepare("UPDATE section SET section_name = ?, default_image = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $section_name, $file_name, $section_id);

            if ($update_stmt->execute()) {
                // حذف الصورة القديمة بعد التحديث الناجح
                if (file_exists('../uploads/sections/' . $old_image)) {
                    unlink('../uploads/sections/' . $old_image);
                }
                $_SESSION['success'] = "تم تحديث القسم بنجاح";
            } else {
                // في حالة الخطأ، احذف الصورة الجديدة
                unlink($upload_path);
                throw new Exception("حدث خطأ أثناء التحديث");
            }
        } else {
            // تحديث الاسم فقط بدون تغيير الصورة
            $update_stmt = $conn->prepare("UPDATE section SET section_name = ? WHERE id = ?");
            $update_stmt->bind_param("si", $section_name, $section_id);

            if (!$update_stmt->execute()) {
                throw new Exception("حدث خطأ أثناء تحديث الاسم");
            }
            $_SESSION['success'] = "تم تحديث اسم القسم بنجاح";
        }

        header("Location: section_manager.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header("Location: section_manager.php");
        exit();
    }
}

// معالجة حذف القسم
if (isset($_GET['delete'])) {
    try {
        $section_id = intval($_GET['delete']);
        $conn->begin_transaction();

        // 1. حذف جميع المنتجات المرتبطة بهذا القسم أولاً
        $conn->query("DELETE FROM products WHERE section_id = $section_id");

        // 2. جلب معلومات الصورة لحذفها لاحقاً
        $image_result = $conn->query("SELECT default_image FROM section WHERE id = $section_id");
        $image_to_delete = $image_result->fetch_assoc()['default_image'];

        // 3. حذف القسم نفسه
        $conn->query("DELETE FROM section WHERE id = $section_id");

        // 4. حذف الصورة إذا لم تكن افتراضية
        if ($image_to_delete != 'default-section.jpg') {
            $image_path = '../uploads/sections/' . $image_to_delete;
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        $conn->commit();
        $_SESSION['success'] = "تم حذف القسم والمنتجات المرتبطة به بنجاح";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "حدث خطأ: " . $e->getMessage();
    }

    header("Location: section_manager.php");
    exit();
}

// جلب جميع الأقسام
$sections = [];
$result = $conn->query("SELECT * FROM section ORDER BY id DESC");
if ($result) {
    $sections = $result->fetch_all(MYSQLI_ASSOC);
}

// جلب بيانات القسم للتعديل إذا كان هناك معرف
$edit_section = null;
if (isset($_GET['edit'])) {
    $section_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM section WHERE id = ?");
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $edit_section = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - إدارة الأقسام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* نفس الموجود في الكود الأصلي */
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }
        body {
            background-color: #f5f7fb;
            color: var(--dark-color);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        .card-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-title {
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-color);
        }
        input[type="text"],
        input[type="file"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus,
        input[type="file"]:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: var(--secondary-color);
        }
        .btn-danger {
            background-color: var(--danger-color);
        }
        .btn-danger:hover {
            background-color: #d1144a;
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin-top: 15px;
            display: none;
            border-radius: 6px;
            border: 1px solid #ddd;
        }
        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .section-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .section-card:hover {
            transform: translateY(-5px);
        }
        .section-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .section-body {
            padding: 15px;
        }
        .section-title {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        .section-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #ddd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="container">
            <a href="admianpanel.php" class="btn">
                <i class="fas fa-arrow-right"></i> العودة للوحة التحكم
            </a>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><?= isset($edit_section) ? 'تعديل القسم' : 'إضافة قسم جديد' ?></h2>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <?php if (isset($edit_section)): ?>
                        <input type="hidden" name="section_id" value="<?= $edit_section['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="section_name">اسم القسم</label>
                        <input type="text" id="section_name" name="section_name" required
                               value="<?= isset($edit_section) ? htmlspecialchars($edit_section['section_name']) : '' ?>"
                               placeholder="أدخل اسم القسم">
                    </div>
                    
                    <div class="form-group">
                        <label for="section_image">صورة القسم</label>
                        <input type="file" id="section_image" name="section_image" accept="image/*" <?= !isset($edit_section) ? 'required' : '' ?>>
                        <img id="imagePreview" class="preview-image" 
                             src="<?= isset($edit_section) ? '../uploads/sections/' . $edit_section['default_image'] : '#' ?>" 
                             alt="معاينة الصورة" 
                             style="<?= isset($edit_section) ? 'display:block' : 'display:none' ?>">
                        <?php if (isset($edit_section)): ?>
                            <small>اترك الحقل فارغاً إذا كنت لا تريد تغيير الصورة</small>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($edit_section)): ?>
                        <button type="submit" name="update_section" class="btn">
                            <i class="fas fa-save"></i> حفظ التعديلات
                        </button>
                        <a href="section_manager.php" class="btn btn-danger">
                            <i class="fas fa-times"></i> إلغاء
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add_section" class="btn">
                            <i class="fas fa-plus"></i> إضافة القسم
                        </button>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">قائمة الأقسام</h2>
                </div>
                
                <?php if (empty($sections)): ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>لا توجد أقسام مضافة</h3>
                        <p>ابدأ بإضافة أول قسم باستخدام النموذج أعلاه</p>
                    </div>
                <?php else: ?>
                    <div class="sections-grid">
                        <?php foreach ($sections as $section): ?>
                            <div class="section-card">
                                <img src="../uploads/sections/<?= $section['default_image'] ?>" 
                                     alt="<?= htmlspecialchars($section['section_name']) ?>" 
                                     class="section-image">
                                <div class="section-body">
                                    <h3 class="section-title"><?= htmlspecialchars($section['section_name']) ?></h3>
                                    <div class="section-actions">
                                        <a href="section_manager.php?edit=<?= $section['id'] ?>" class="btn">
                                            <i class="fas fa-edit"></i> تعديل
                                        </a>
                                        <a href="section_manager.php?delete=<?= $section['id'] ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('هل أنت متأكد من حذف هذا القسم؟ جميع البيانات المرتبطة به سيتم حذفها.');">
                                            <i class="fas fa-trash"></i> حذف
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // عرض معاينة الصورة
        document.getElementById('section_image').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });

        // تأكيد قبل الحذف
        document.querySelectorAll('.btn-danger').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('هل أنت متأكد من الحذف؟')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>