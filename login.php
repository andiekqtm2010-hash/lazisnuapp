<?php
// login.php
session_start();
require_once "db.php"; // $conn = new mysqli(...)

$err = "";

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $err = "Email dan password wajib diisi.";
    } else {
        // Cari user berdasarkan email
        $sql  = "SELECT id, nama, email, password FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res  = $stmt->get_result();
        $user = $res->fetch_assoc();

        // Catatan: di data Anda password disimpan **plaintext** (mis. 123456)
        // maka pembandingnya langsung string ==. (Sebaiknya nanti diganti password_hash)
        if ($user && $password === $user['password']) {
            // Login OK
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['user_nama']= $user['nama'];
            $_SESSION['user_email']= $user['email'];

            header("Location: index"); // sesuai permintaan Anda (bukan index.php)
            exit;
        } else {
            $err = "Email atau password salah.";
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="mb-3 text-center">Login</h5>

          <?php if ($err): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <form method="post" autocomplete="off">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required placeholder="andiek@kano.com">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required placeholder="******">
            </div>
            <button class="btn btn-primary w-100" type="submit">Masuk</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>