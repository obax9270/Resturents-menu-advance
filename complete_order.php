<?php
header('Content-Type: application/json');
include("db/db.php");

session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = uniqid(); // إنشاء معرف فريد للمستخدم إذا لم يكن موجودًا
}
$user_id = $_SESSION['user_id'];

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "بيانات غير صحيحة"]);
    exit;
}

$bill_id = $data['bill_id'];
$table_number = $data['table_number'];
$name = $data['name'];
$phone = $data['phone'];
$address = $data['address'];

// إضافة البيانات في جدول orders
$sqlOrder = "INSERT INTO orders (bill_id, tabel_number, name, phone, address) 
             VALUES ('$bill_id', '$table_number', '$name', '$phone', '$address')";

if ($conn->query($sqlOrder) === TRUE) {
    // نسخ البيانات من bill_items إلى order_items
    $sqlCopyItems = "INSERT INTO order_items (bill_id, category_name, dish_name, price)
                     SELECT bill_id, category_name, dish_name, price 
                     FROM bill_items 
                     WHERE bill_id = '$bill_id'";

    if ($conn->query($sqlCopyItems) === TRUE) {
        // حذف البيانات من الجدولين bill و bill_items بناءً على user_id
         // تأكد من تمرير user_id مع الطلب
        $sqlDeleteBillItems = "DELETE FROM bill_items WHERE user_id = '$user_id'";
        $sqlDeleteBill = "DELETE FROM bill WHERE user_id = '$user_id'";

        if ($conn->query($sqlDeleteBillItems) === TRUE && $conn->query($sqlDeleteBill) === TRUE) {
            echo json_encode(["success" => true, "message" => "تم إدخال الطلب والعناصر وحذف البيانات بنجاح"]);
        } else {
            echo json_encode(["success" => false, "message" => "فشل في حذف بيانات الفاتورة: " . $conn->error]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "فشل في نسخ بيانات العناصر: " . $conn->error]);
    }
} else {
    echo json_encode(["success" => false, "message" => "فشل في إدخال الطلب: " . $conn->error]);
}

$conn->close();
?>
