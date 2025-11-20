<?php
include('../config/session.php');
include('../config/database.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include('partials/header.php'); ?>
    <?php include('partials/sidebar.php'); ?>
    <div class="main-content">
        <h1>Teacher Dashboard</h1>
        <p>Welcome, Teacher!</p>
    </div>
    <?php include('partials/footer.php'); ?>
</body>
</html>