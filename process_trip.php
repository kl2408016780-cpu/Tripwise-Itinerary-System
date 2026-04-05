<?php
include 'db_connect.php'; // Ensure you have this file from my previous message

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['trip_name'];
    $dest = $_POST['destination'];
    $budget = $_POST['budget'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    $sql = "INSERT INTO trips (trip_name, destination, start_date, end_date, total_budget) 
            VALUES ('$name', '$dest', '$start', '$end', '$budget')";

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?status=success");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>