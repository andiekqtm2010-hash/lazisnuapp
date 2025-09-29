<?php
require_once "db.php";

// ---- Ambil id & back dari GET dengan fallback aman ----
$id   = isset($_GET['id'])   ? (string)$_GET['id']   : '';
$back = isset($_GET['back']) ? (string)$_GET['back'] : '';
$msg  = '';

// ---- POST: Simpan perubahan ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil dari POST
    $id        = (string)($_POST['id'] ?? '');
    $nama      = trim((string)($_POST['nama'] ?? ''));
    $tgl_lahir = trim((string)($_POST['tgl_lahir'] ?? ''));
    $alamat    = trim((string)($_POST['alamat'] ?? ''));
    $telp      = trim((string)($_POST['telp'] ?? ''));
    $pic       = trim((string)($_POST['pic'] ?? ''));
    $status    = trim((string)($_POST['status'] ?? ''));
    $back      = (string)($_POST['back'] ?? $back); // fallback ke GET jika perlu

    if ($id !== '' && $nama !== '' && $tgl_lahir !== '') {
        $sql = "UPDATE anakyatim
                   SET nama = ?, tgl_lahir = ?, alamat = ?, telp = ?, pic = ?, status = ?
                 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die("Prepare gagal: " . $conn->error);
        }
        $stmt->bind_param("sssssss", $nama, $tgl_lahir, $alamat, $telp, $pic, $status, $id);
        $ok = $stmt->execute();
        $stmt->close();

        // Redirect balik ke list + pesan, bawa kembali filter/page via $back
        $redir = "bantuan.php";
        $qs_msg = "msg=" . urlencode($ok ? "Data berhasil diperbarui" : "Update gagal");
        if ($back !== '') {
            // back sudah berupa query string (mis. "nama=...&page=2")
            $redir .= "?" . $back . "&" . $qs_msg;
        } else {
            $redir .= "?" . $qs_msg;
        }
        header("Location: $redir");
        exit;
    } else {
        $msg = "Nama dan Tanggal Lahir wajib diisi.";
    }
}

// ---- GET: Validasi id ----
if ($id === '') {
    die("Parameter id tidak ditemukan.");
}

// ---- Ambil data lama ----
$sql_get = "SELECT * FROM anakyatim WHERE id = ? LIMIT 1";
$stmt_get = $conn->prepare($sql_get);
if ($stmt_get === false) {
    die("Prepare gagal: " . $conn->error);
}
$stmt_get->bind_param("s", $id);
$stmt_get->execute();
$res  = $stmt_get->get_result();
$data = $res ? $res->fetch_assoc() : null;
$stmt_get->close();

if (!$data) {
    die("Data tidak ditemukan.");
}

// ---- Utility: buat action URL agar back tetap ikut saat POST ----
function build_action_url($id, $back) {
    $qs = ['id' => $id];
    if ($back !== '') $qs['back'] = $back;
    return 'edit_bantuan.php?' . http_build_query($qs);
}
$action_url = build_action_url($id, $back);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Penerima Bantuan</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container my-5" style="max-width: 720px;">
    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Edit Penerima Bantuan</strong>
        <a class="btn btn-sm btn-outline-secondary"
           href="bantuan.php<?= $back !== '' ? ('?'.htmlspecialchars($back)) : '' ?>">← Kembali</a>
      </div>
      <div class="card-body">
        <?php if (!empty($msg)): ?>
          <div class="alert alert-warning"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($action_url) ?>">
          <input type="hidden" name="id" value="<?= htmlspecialchars($data['id'] ?? '') ?>">
          <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">

          <div class="mb-3">
            <label class="form-label">ID (tidak dapat diubah)</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($data['id'] ?? '') ?>" disabled>
          </div>

          <div class="mb-3">
            <label class="form-label">Nama</label>
            <input type="text" name="nama" class="form-control"
                   value="<?= htmlspecialchars($data['nama'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Tanggal Lahir</label>
            <input type="date" name="tgl_lahir" class="form-control"
                   value="<?= htmlspecialchars($data['tgl_lahir'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Alamat</label>
            <input type="text" name="alamat" class="form-control"
                   value="<?= htmlspecialchars($data['alamat'] ?? '') ?>">
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Telp</label>
              <input type="text" name="telp" class="form-control"
                     value="<?= htmlspecialchars($data['telp'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">PIC</label>
              <input type="text" name="pic" class="form-control"
                     value="<?= htmlspecialchars($data['pic'] ?? '') ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Status</label>
            <input type="text" name="status" class="form-control"
                   value="<?= htmlspecialchars($data['status'] ?? '') ?>" placeholder="Aktif / Tidak aktif">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a class="btn btn-outline-secondary"
               href="bantuan.php<?= $back !== '' ? ('?'.htmlspecialchars($back)) : '' ?>">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
