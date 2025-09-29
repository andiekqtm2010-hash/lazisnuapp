<?php
require_once "db.php";

// Ambil data dari form
$nama          = $_POST['nama'] ?? '';
$tanggal_lahir = $_POST['tgl_lahir'] ?? '';
$alamat        = $_POST['alamat'] ?? '';
$telp          = $_POST['telp'] ?? '';
$pic           = $_POST['pic'] ?? '';
$status        = $_POST['status'] ?? '';

if (!empty($nama) && !empty($tanggal_lahir)) {

    // Ambil bulan dan tahun sekarang
    $bulan = date('n');   // tanpa leading zero (1-12)
    $tahun = date('Y');

    // Cari nomor urut terakhir di tabel
    $sql_last = "SELECT id FROM anakyatim 
                 WHERE id LIKE CONCAT('IDB/', ?, '/', ?, '/%')
                 ORDER BY id DESC LIMIT 1";
    $stmt_last = $conn->prepare($sql_last);
    $stmt_last->bind_param("ss", $bulan, $tahun);
    $stmt_last->execute();
    $result_last = $stmt_last->get_result();

    $last_number = 0;
    if ($result_last && $row_last = $result_last->fetch_assoc()) {
        // Pecah ID terakhir: IDB/9/2025/00001
        $parts = explode('/', $row_last['id']);
        $last_number = (int) end($parts); // Ambil angka terakhir
    }

    $stmt_last->close();

    // Buat nomor urut baru
    $next_number = $last_number + 1;
    $nomor_urut  = str_pad($next_number, 5, "0", STR_PAD_LEFT);

    // Buat ID baru
    $id_bantuan = "IDB/$bulan/$tahun/$nomor_urut";

    // Simpan ke database
    $sql = "INSERT INTO anakyatim (id, nama, tgl_lahir, alamat, telp, pic, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss", $id_bantuan, $nama, $tanggal_lahir, $alamat, $telp, $pic, $status);

    if ($stmt->execute()) {
        header("Location: add_bantuan.php?msg=Data berhasil ditambahkan");
        exit();
    } else {
        echo "Gagal menyimpan data: " . $conn->error;
    }

    $stmt->close();

} else {
    echo "Nama dan Tanggal Lahir wajib diisi!";
}

$conn->close();
?>