<?php
include "config.php";

$id = $_POST['id'];
$subcategory_id = $_POST['subcategory_id'];
$category_id = $_POST['category_id'];
$subcategory_name = $_POST['subcategory_name'];

$old = $conn->query("SELECT image FROM subcategories WHERE id=$id")->fetch_assoc();
$image = $old['image'];

if (!empty($_FILES['image']['name'])) {
    $image = time() . "_" . $_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $image);
}

$sql = "UPDATE subcategories SET 
        subcategory_id='$subcategory_id',
        category_id='$category_id',
        subcategory_name='$subcategory_name',
        image='$image'
        WHERE id=$id";

if ($conn->query($sql)) {
    header("Location: subcategories.php");
} else { echo $conn->error; }
?>
