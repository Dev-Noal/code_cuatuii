<?php
$conn = mysqli_connect("localhost", "root", "", "job_search");

if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
?>