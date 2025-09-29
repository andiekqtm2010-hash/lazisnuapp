<?php
require_once "db.php";

use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . "/vendor/autoload.php"; // pastikan path sesuai

// ---- Ambil filter dari query string (sama seperti bantuan.php) ----
$filter_nama   = trim($_GET['nama']   ?? '');
$filter_pic    = trim($_GET['pic']    ?? '');
$filter_alamat = trim($_GET['alamat'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

// WHERE dinamis
$where  = [];
$params = [];
$types  = "";

if ($filter_nama !== "")   { $where[] = "nama LIKE ?";   $params[] = "%{$filter_nama}%";   $types .= "s"; }
if ($filter_pic !== "")    { $where[] = "pic LIKE ?";    $params[] = "%{$filter_pic}%";    $types .= "s"; }
if ($filter_alamat !== "") { $where[] = "alamat LIKE ?"; $params[] = "%{$filter_alamat}%"; $types .= "s"; }
if ($filter_status !== "") { $where[] = "status LIKE ?"; $params[] = "%{$filter_status}%"; $types .= "s"; }

$where_sql = !empty($where) ? (" WHERE " . implode(" AND ", $where)) : "";

// ---- Ambil SEMUA data sesuai filter (tanpa limit/offset) ----
$sql = "SELECT id, nama, tgl_lahir, alamat, telp, pic, status
        FROM anakyatim $where_sql
        ORDER BY id ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $bind = [$types];
    foreach ($params as $k => $v) { $bind[] = &$params[$k]; }
    call_user_func_array([$stmt, 'bind_param'], $bind);
}
$stmt->execute();
$res = $stmt->get_result();
$data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

// ---- (Opsional) sisipkan logo sebagai base64 agar pasti tampil di PDF ----
$logoPath = __DIR__ . "/PRNU KEMANGSEN BAWAH + NOKEP.jpg"; // ganti bila perlu
$logoHtml = "";
if (is_file($logoPath)) {
    $mime = "image/jpeg"; // sesuaikan jika png: image/png
    $b64  = base64_encode(file_get_contents($logoPath));
    $logoHtml = '<img src="data:'.$mime.';base64,'.$b64.'" style="height:70px;">';
}

// ---- Susun HTML untuk PDF ----
$today = date('d/m/Y H:i');

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 20px 25px; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; }
  .header { display:flex; align-items:center; gap:12px; margin-bottom:8px; }
  .title  { font-size:16px; font-weight:bold; }
  .meta   { font-size:11px; color:#555; margin-bottom:10px; }
  table { width:100%; border-collapse:collapse; }
  th, td { border:1px solid #777; padding:6px 8px; }
  th { background:#e6f4ea; text-align:center; }
  .center { text-align:center; }
  .right { text-align:right; }
  .small { font-size:11px; color:#666; }
  footer { position: fixed; bottom: 5px; left: 0; right: 0; text-align: right; font-size:10px; color:#777; }
</style>
</head>
<body>

<div class="header">
  <?= $logoHtml ?>
  <div>
    <div class="title">List Penerima Bantuan</div>
    <div class="small">
      Dicetak: <?= htmlspecialchars($today) ?> |
      Filter:
      <?php
      $fs = [];
      if ($filter_nama)   $fs[] = "Nama: ".htmlspecialchars($filter_nama);
      if ($filter_pic)    $fs[] = "PIC: ".htmlspecialchars($filter_pic);
      if ($filter_alamat) $fs[] = "Alamat: ".htmlspecialchars($filter_alamat);
      if ($filter_status) $fs[] = "Status: ".htmlspecialchars($filter_status);
      echo $fs ? implode(" | ", $fs) : "Semua";
      ?>
    </div>
  </div>
</div>

<table>
  <thead>
    <tr>
      <th style="width:18%;">ID</th>
      <th style="width:20%;">Nama</th>
      <th style="width:12%;">Tanggal Lahir</th>
      <th>Alamat</th>
      <th style="width:13%;">Telp</th>
      <th style="width:10%;">PIC</th>
      <th style="width:10%;">Status</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($data): ?>
      <?php foreach ($data as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['id'] ?? '') ?></td>
          <td><?= htmlspecialchars($r['nama'] ?? '') ?></td>
          <td class="center"><?= htmlspecialchars($r['tgl_lahir'] ?? '') ?></td>
          <td><?= htmlspecialchars($r['alamat'] ?? '') ?></td>
          <td><?= htmlspecialchars($r['telp'] ?? '') ?></td>
          <td class="center"><?= htmlspecialchars($r['pic'] ?? '') ?></td>
          <td class="center"><?= htmlspecialchars($r['status'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="7" class="center">Tidak ada data</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<footer>Hal. <span class="pageNumber"></span> / <span class="totalPages"></span></footer>

<script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->get_font("DejaVu Sans", "normal");
    $size = 9;
    $pdf->page_text(520, 815, "Hal. {PAGE_NUM} / {PAGE_COUNT}", $font, $size, array(0.35,0.35,0.35));
}
</script>

</body>
</html>
<?php
$html = ob_get_clean();

// ---- Render PDF ----
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Nama file download
$filename = "list-bantuan-".date('Ymd-His').".pdf";
$dompdf->stream($filename, ['Attachment' => 1]); // 1 = download, 0 = preview
exit;