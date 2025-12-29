<?php
include "config.php";

$subcategory_id = $_POST['subcategory_id'];
$category_id = $_POST['category_id'];
$subcategory_name = $_POST['subcategory_name'];

$image = "";
if (!empty($_FILES['image']['name'])) {
    $image = time() . "_" . $_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $image);
}

$sql = "INSERT INTO subcategories(subcategory_id, category_id, subcategory_name, image)
        VALUES('$subcategory_id', '$category_id', '$subcategory_name', '$image')";

if ($conn->query($sql)) {
    header("Location: subcategories.php");
} else {
    echo "Error: " . $conn->error;
}
?>
