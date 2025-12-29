<?php
include "config.php";

$id = $_GET['id'];

$sql = "DELETE FROM subcategories WHERE id=$id";

$conn->query($sql);

header("Location: subcategories.php");
?>
