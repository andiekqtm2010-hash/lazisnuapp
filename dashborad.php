<?php
require_once "auth_check.php";
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Selamat datang, <?= htmlspecialchars($_SESSION['user_nama']) ?></h4>
    <a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
  </div>
  <div class="card"><div class="card-body">
    Ini halaman indext.php yang hanya bisa diakses setelah login.
  </div></div>
</div>
</body>
</html>