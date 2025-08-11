<?php
include("db/db.php"); // الاتصال بقاعدة البيانات
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dishId = $conn->real_escape_string($_POST['dish_id']);
    $action = $_POST['action'];

    if ($action === "increase") {
        // زيادة الكمية بإضافة صف جديد
        $query = "INSERT INTO bill_items (bill_id, category_name, dish_name, price, user_id) 
                  SELECT bill_id, category_name, dish_name, price, user_id 
                  FROM bill_items WHERE id = '$dishId' LIMIT 1";

        if ($conn->query($query)) {
            header("Location: menu.php"); // إعادة التوجيه إلى الصفحة
            exit;
        } else {
            echo "خطأ أثناء زيادة الكمية: " . $conn->error;
        }
    } elseif ($action === "decrease") {
        // تقليل الكمية بحذف صف واحد
        $query = "DELETE FROM bill_items WHERE id = '$dishId' LIMIT 1";

        if ($conn->query($query)) {
            header("Location: menu.php"); // إعادة التوجيه إلى الصفحة
            exit;
        } else {
            echo "خطأ أثناء تقليل الكمية: " . $conn->error;
        }
    } else {
        echo "الإجراء غير معروف.";
    }
} else {
    echo "طلب غير صالح.";
}

$conn->close();
?>
