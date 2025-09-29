<?php
require_once "db.php";

// ====== Filter ======
$filter_nama   = trim($_GET['nama']   ?? '');
$filter_pic    = trim($_GET['pic']    ?? '');
$filter_alamat = trim($_GET['alamat'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

// ====== Paging ======
$limit = 5;
$page  = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// ====== Util: susun where dinamis ======
$where  = [];
$params = [];
$types  = "";

if ($filter_nama !== "")   { $where[] = "nama LIKE ?";   $params[] = "%{$filter_nama}%";   $types .= "s"; }
if ($filter_pic !== "")    { $where[] = "pic LIKE ?";    $params[] = "%{$filter_pic}%";    $types .= "s"; }
if ($filter_alamat !== "") { $where[] = "alamat LIKE ?"; $params[] = "%{$filter_alamat}%"; $types .= "s"; }
if ($filter_status !== "") { $where[] = "status LIKE ?"; $params[] = "%{$filter_status}%"; $types .= "s"; }

$where_sql = "";
if (!empty($where)) {
    $where_sql = " WHERE " . implode(" AND ", $where);
}

// ====== Hitung total baris untuk paging ======
$sql_count = "SELECT COUNT(*) AS total FROM anakyatim" . $where_sql;
$stmt_count = $conn->prepare($sql_count);
if ($stmt_count === false) {
    die("Prepare count gagal: " . $conn->error);
}

if (!empty($params)) {
    // bind_param butuh reference
    $bind_count = [$types];
    foreach ($params as $k => $v) { $bind_count[] = &$params[$k]; }
    call_user_func_array([$stmt_count, 'bind_param'], $bind_count);
}
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$total_rows = ($res_count && $rowc = $res_count->fetch_assoc()) ? (int)$rowc['total'] : 0;
$stmt_count->close();

$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

// ====== Ambil data halaman aktif ======
$sql_data = "SELECT * FROM anakyatim" . $where_sql . " ORDER BY id ASC LIMIT ? OFFSET ?";
$stmt_data = $conn->prepare($sql_data);
if ($stmt_data === false) {
    die("Prepare data gagal: " . $conn->error);
}

// siapkan parameter untuk data (filter + limit + offset)
$params_data = $params; // copy
$types_data  = $types . "ii";
$params_data[] = $limit;
$params_data[] = $offset;

$bind_data = [$types_data];
foreach ($params_data as $k => $v) { $bind_data[] = &$params_data[$k]; }
call_user_func_array([$stmt_data, 'bind_param'], $bind_data);

$stmt_data->execute();
$result = $stmt_data->get_result();

$rows = [];
if ($result && $result->num_rows > 0) {
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt_data->close();

// Helper untuk menjaga query string pagination + filter
function build_query_keep_filters($extra = []) {
    $qs = $_GET;
    foreach ($extra as $k => $v) {
        if ($v === null) { unset($qs[$k]); } else { $qs[$k] = $v; }
    }
    return http_build_query($qs);
}

$back=build_query_keep_filters();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>List Data Bantuan</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container my-5">

        <div class="d-flex justify-content-between align-items-center mb-3" style="border: 0px solid #ccc;">
            <h2 class="m-0">List Penerima Bantuan</h2>
            <div class="d-flex gap-2">
                <a class="btn btn-primary" href="bantuan.php">Refresh</a>
                    <!-- kirim filter aktif ke exporter, hapus page agar semua data diexport -->
                <a class="btn btn-dark"
                href="export_bantuan_pdf.php?<?= build_query_keep_filters(['page'=>null]) ?>">
                Export PDF
                </a>
                <a href="add_bantuan.php" class="btn btn-success">+ Tambah User</a>
            </div>
        </div>

        <!-- Filter -->
        <form class="card card-body mb-4 shadow-sm" method="get" action="bantuan.php">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Nama</label>
                    <input type="text" name="nama" class="form-control"
                           value="<?= htmlspecialchars($filter_nama) ?>" placeholder="Cari nama...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">PIC</label>
                    <input type="text" name="pic" class="form-control"
                           value="<?= htmlspecialchars($filter_pic) ?>" placeholder="Cari PIC...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alamat</label>
                    <input type="text" name="alamat" class="form-control"
                           value="<?= htmlspecialchars($filter_alamat) ?>" placeholder="Cari alamat...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <input type="text" name="status" class="form-control"
                           value="<?= htmlspecialchars($filter_status) ?>" placeholder="Aktif / Tidak aktif ...">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-success">Filter</button>
                <a href="bantuan.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <!-- Pesan sukses -->
        <?php if (!empty($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <!-- Info jumlah data -->
        <div class="mb-2 text-muted">
            <?php if ($total_rows > 0): ?>
               <h6> Menampilkan <?= count($rows) ?> dari <?= $total_rows ?> data (Halaman <?= $page ?> / <?= $total_pages ?>)</h6>
            <?php else: ?>
                Tidak ada data.
            <?php endif; ?>
        </div>

        <!-- Tabel -->
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered align-middle shadow-sm">
                <thead class="table-success text-center">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Tanggal Lahir</th>
                    <th>Alamat</th>
                    <th>Telp</th>
                    <th>PIC</th>
                    <th>Status</th>
                    <th style="width:120px">Action</th>
                </tr>
                </thead>
                
                <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['nama'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['tgl_lahir'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['alamat'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['telp'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['pic'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['status'] ?? '') ?></td>
                            <td class="text-center">
                                <a class="btn btn-sm btn-warning"
                                href="edit_bantuan.php?id=<?= urlencode($row['id'] ?? '') ?>&back=<?= urlencode($back) ?>">
                                Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">Tidak ada data</td>
                    </tr>
                <?php endif; ?>
                
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php
                    // Previous
                    $prev_disabled = ($page <= 1) ? " disabled" : "";
                    $prev_page = max(1, $page - 1);
                    ?>
                    <li class="page-item<?= $prev_disabled ?>">
                        <a class="page-link" href="bantuan.php?<?= build_query_keep_filters(['page' => $prev_page]) ?>">«</a>
                    </li>

                    <?php
                    // Window paging sederhana
                    $start = max(1, $page - 2);
                    $end   = min($total_pages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                        $active = ($p == $page) ? " active" : "";
                    ?>
                        <li class="page-item<?= $active ?>">
                            <a class="page-link" href="bantuan.php?<?= build_query_keep_filters(['page' => $p]) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php
                    // Next
                    $next_disabled = ($page >= $total_pages) ? " disabled" : "";
                    $next_page = min($total_pages, $page + 1);
                    ?>
                    <li class="page-item<?= $next_disabled ?>">
                        <a class="page-link" href="bantuan.php?<?= build_query_keep_filters(['page' => $next_page]) ?>">»</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
