<?php
session_start();      // mengaktifkan session

// pengecekan session login user 
// jika user belum login
if (empty($_SESSION['username']) && empty($_SESSION['password'])) {
  // alihkan ke halaman login dan tampilkan pesan peringatan login
  header('location: ../../login.php?pesan=2');
}
// jika user sudah login, maka jalankan perintah untuk insert
else {
  // panggil file "database.php" untuk koneksi ke database
  require_once "../../config/database.php";

  // mengecek data hasil submit dari form
  if (isset($_POST['simpan'])) {
    // ambil data hasil submit dari form
    $id_barang          = mysqli_real_escape_string($mysqli, $_POST['id_barang']);
    $nama_barang        = mysqli_real_escape_string($mysqli, trim($_POST['nama_barang']));
    $jenis              = mysqli_real_escape_string($mysqli, $_POST['jenis']);
    $stok_minimum       = mysqli_real_escape_string($mysqli, $_POST['stok_minimum']);
    $satuan             = mysqli_real_escape_string($mysqli, $_POST['satuan']);
    $serial_number      = isset($_POST['serial_number']) ? mysqli_real_escape_string($mysqli, trim($_POST['serial_number'])) : '';
    $id_rak             = isset($_POST['id_rak']) && !empty($_POST['id_rak']) ? mysqli_real_escape_string($mysqli, $_POST['id_rak']) : null;
    $id_keranjang       = isset($_POST['id_keranjang']) && !empty($_POST['id_keranjang']) ? mysqli_real_escape_string($mysqli, $_POST['id_keranjang']) : null;

    // ambil data file hasil submit dari form
    $nama_file          = isset($_FILES['foto']['name']) ? $_FILES['foto']['name'] : '';
    $tmp_file           = isset($_FILES['foto']['tmp_name']) ? $_FILES['foto']['tmp_name'] : '';
    $file_error         = isset($_FILES['foto']['error']) ? $_FILES['foto']['error'] : UPLOAD_ERR_NO_FILE;

    // direktori penyimpanan file foto
    $upload_dir         = dirname(__DIR__, 2) . '/images/'; // ../../images

    // pastikan direktori ada
    if (!is_dir($upload_dir)) {
      @mkdir($upload_dir, 0755, true);
    }

    // siapkan nama file terenkripsi bila ada file
    $nama_file_enkripsi = '';
    if (!empty($nama_file)) {
      $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
      $ext = strtolower($ext);
      $nama_file_enkripsi = sha1(md5(time() . $nama_file)) . '.' . $ext;
      $path = $upload_dir . $nama_file_enkripsi;
    }

    // file debug log untuk membantu troubleshooting upload
    $debug_log = dirname(__DIR__, 2) . '/upload_debug.log';

    // mengecek data foto dari form entri data
  // jika data foto tidak ada
  if (empty($nama_file) || $file_error === UPLOAD_ERR_NO_FILE) {
      // sql statement untuk insert data ke tabel "tbl_barang"
      if ($id_rak && $id_keranjang) {
        $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan, id_rak, id_keranjang) 
                                       VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan', '$id_rak', '$id_keranjang')")
                                       or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
      } elseif ($id_rak) {
        $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan, id_rak) 
                                       VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan', '$id_rak')")
                                       or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
      } else {
        $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan) 
                                       VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan')")
                                       or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
      }
      // cek query
      // jika proses insert berhasil
      if ($insert) {
        // alihkan ke halaman barang dan tampilkan pesan berhasil simpan data
        header('location: ../../main.php?module=barang&pesan=1');
      }
    }
    // jika data foto ada
    else {
      // log awal untuk debugging
      @file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Upload attempt: name={$nama_file} tmp={$tmp_file} error={$file_error} size=" . (isset($_FILES['foto']['size']) ? $_FILES['foto']['size'] : 'N/A') . "\n", FILE_APPEND);

      // cek error upload PHP
      if ($file_error !== UPLOAD_ERR_OK) {
        @file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Upload failed: PHP error code {$file_error}\n", FILE_APPEND);
        // arahkan kembali dengan pesan error (UI dapat ditambahkan untuk menampilkan pesan ini)
        header('location: ../../main.php?module=barang&pesan=7');
        exit;
      }

      // cek ekstensi file di server-side
      if (!in_array($ext, ['jpg','jpeg','png'])) {
        @file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Upload failed: invalid extension {$ext}\n", FILE_APPEND);
        header('location: ../../main.php?module=barang&pesan=6');
        exit;
      }

      // cek ukuran file
      if (isset($_FILES['foto']['size']) && $_FILES['foto']['size'] > 1000000) {
        @file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Upload failed: size too large " . $_FILES['foto']['size'] . "\n", FILE_APPEND);
        header('location: ../../main.php?module=barang&pesan=8');
        exit;
      }

      // lakukan proses unggah file
      // jika file berhasil diunggah
      if (is_uploaded_file($tmp_file) && move_uploaded_file($tmp_file, $path)) {
        @file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Upload success: file saved to {$path}\n", FILE_APPEND);
        @chmod($path, 0644);
        // sql statement untuk insert data ke tabel "tbl_barang"
        if ($id_rak && $id_keranjang) {
          $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan, foto, id_rak, id_keranjang) 
                                         VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan', '$nama_file_enkripsi', '$id_rak', '$id_keranjang')")
                                         or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
        } elseif ($id_rak) {
          $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan, foto, id_rak) 
                                         VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan', '$nama_file_enkripsi', '$id_rak')")
                                         or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
        } else {
          $insert = mysqli_query($mysqli, "INSERT INTO tbl_barang(id_barang, nama_barang, serial_number, jenis, stok_minimum, satuan, foto) 
                                         VALUES('$id_barang', '$nama_barang', '$serial_number', '$jenis', '$stok_minimum', '$satuan', '$nama_file_enkripsi')")
                                         or die('Ada kesalahan pada query insert : ' . mysqli_error($mysqli));
        }
        // cek query
        // jika proses insert berhasil
        if ($insert) {
          // alihkan ke halaman barang dan tampilkan pesan berhasil simpan data
          header('location: ../../main.php?module=barang&pesan=1');
        }
      }
    }
  }
}
