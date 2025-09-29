<?php
require_once "auth_check.php";
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Menu Utama</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; display:flex; }
    .sidebar {
      width: 240px; background:#343a40; color:#fff; padding-top:16px;
      display:flex; flex-direction:column; align-items:center;
    }
    .sidebar img {
      width: 150px;  /* atur ukuran logo */
      margin-bottom: 10px;
    }
    .sidebar h5 { text-align:center; margin-bottom:10px; }
    .menu { width:100%; }
    .menu a {
      color:#fff; text-decoration:none; padding:12px 18px; display:block;
    }
    .menu a:hover, .menu a.active { background:#495057; }
    .main-area {
      flex:1; display:flex; flex-direction:column;
    }
    .header {
      background:#fff; border-bottom:1px solid #ddd;
      padding:10px 20px; display:flex; justify-content:space-between; align-items:center;
    }
    .header h5 { margin:0; }
    .content { flex:1; background:#f8f9fa; }
    .frame { width:100%; height:100%; border:0; display:block; }
    @media (max-width: 768px){
      .sidebar { width: 210px; }
    }
  </style>
</head>

<body>
  <!-- Sidebar kiri -->
  <aside class="sidebar">
    <!-- Logo di atas judul -->
    <img src="logo.jpg" alt="Logo NU Care LAZISNU">
    <h5>MENU UTAMA</h5>
    <nav class="menu">
      <a href="dashborad.php" target="mainFrame" class="active">Dashboard</a>
      <a href="bantuan.php" target="mainFrame">Data Anak Yatim</a>
      <a href="laporan.php" target="mainFrame">Laporan</a>
      <a href="pengaturan.php" target="mainFrame">Pengaturan</a>
    </nav>
  </aside>

  <!-- Area kanan (header + konten tengah) -->
  <div class="main-area">
    <!-- Header atas -->
    <header class="header">
      <h5>Selamat datang, <?= htmlspecialchars($_SESSION['user_nama']) ?></h5>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </header>

    <!-- Konten tengah -->
    <main class="content">
      <iframe class="frame" name="mainFrame" src="bantuan.php" id="mainFrame"></iframe>
    </main>
  </div>

  <script>
    // Highlight item menu yang aktif saat diklik
    const links = document.querySelectorAll('.menu a');
    links.forEach(a => {
      a.addEventListener('click', () => {
        links.forEach(x => x.classList.remove('active'));
        a.classList.add('active');
      });
    });
  </script>
</body>
</html>