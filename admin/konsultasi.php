<?php
session_start();

// PROTEKSI HALAMAN ADMIN
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../includes/conn.php';


// ========================================================
// OTOMATISASI UPDATE ATRIBUT KETERANGAN DI DATABASE
// ========================================================
date_default_timezone_set('Asia/Jakarta');
$waktu_sekarang_db = date('Y-m-d H:i:s');

mysqli_query($conn, "
    UPDATE jadwal 
    SET keterangan = 'Selesai' 
    WHERE CONCAT(tanggal, ' ', jam_mulai) < '$waktu_sekarang_db' 
    AND (keterangan = 'Aktif' OR keterangan IS NULL)
");


// =======================
// UPDATE STATUS BOOKING
// =======================
if(isset($_GET['selesai'])){

    $id = $_GET['selesai'];

    mysqli_query($conn, "
        UPDATE booking
        SET status='Selesai'
        WHERE id_booking='$id'
    ");

    header("Location: konsultasi.php");
    exit;
}


// =======================
// SIMPAN JADWAL ADMIN
// =======================
if(isset($_POST['simpan_jadwal'])){

    $tanggal = $_POST['tanggal'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai']; 
    $konsultan = $_POST['konsultan'];

    mysqli_query($conn, "
        INSERT INTO jadwal (tanggal, jam_mulai, jam_selesai, konsultan, keterangan)
        VALUES ('$tanggal', '$jam_mulai', '$jam_selesai', '$konsultan', 'Aktif')
    ");

    header("Location: konsultasi.php");
    exit;
}


// =======================
// DATA BOOKING PELANGGAN (UPDATED: JOIN KE JADWAL)
// =======================
$booking = mysqli_query($conn, "
    SELECT b.*, p.nama as nama_pelanggan, j.tanggal, j.jam_mulai, j.jam_selesai
    FROM booking b
    JOIN pelanggan p ON b.id_pelanggan = p.id_pelanggan
    LEFT JOIN jadwal j ON b.id_jadwal = j.id_jadwal
    ORDER BY b.id_booking DESC
");


// =======================
// DATA JADWAL ADMIN
// =======================
$jadwal = mysqli_query($conn, "
    SELECT * FROM jadwal
    ORDER BY tanggal ASC, jam_mulai ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Konsultasi Admin</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/global.css">
<link rel="stylesheet" href="../assets/css/sidebar.css">

<style>
body{
    font-family:'DM Sans',sans-serif;
    background:#fbf6f8;
    display:flex;
    margin: 0;
}

.main{
    flex:1;
    padding:40px;
    height:100vh;
    overflow-y:auto;
    box-sizing: border-box;
}

.header-text h1{
    font-family:'Playfair Display',serif;
    font-size:30px;
    color:#1a0a12;
    margin: 0;
}

.header-text p{
    color:#8a6070;
    margin-top:5px;
}

.card-box{
    background:white;
    border-radius:20px;
    padding:30px;
    margin-top:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.03);
}

.section-title{
    font-size:20px;
    font-weight:700;
    margin-bottom:20px;
    color:#1a0a12;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    padding:15px 10px;
    text-align:left;
    font-size:12px;
    color:#999;
    border-bottom:2px solid #f0f0f0;
    text-transform:uppercase;
}

td{
    padding:18px 10px;
    border-bottom:1px solid #f5f5f5;
    font-size:14px;
}

.badge{
    padding:6px 12px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
}

.badge-menunggu{
    background:#fff4e5;
    color:#f39c12;
}

.badge-selesai{
    background:#eaffea;
    color:#2ecc71;
}

.btn-jadwal{
    background:#ff4f87;
    color:white;
    padding:12px 20px;
    border-radius:10px;
    text-decoration:none;
    font-size:14px;
    font-weight:600;
    border:none;
    cursor:pointer;
    width: 100%;
    transition: 0.2s;
}

.btn-jadwal:hover{
    background:#e63f75;
}

.form-box{
    background:#fff;
    border-radius:20px;
    padding:25px;
    margin-top:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.03);
}

.form-row {
    display: flex;
    gap: 20px;
}

.form-group {
    flex: 1;
}

.form-box input{
    width:100%;
    padding:12px;
    border:1px solid #eee;
    border-radius:12px;
    margin-top:8px;
    margin-bottom:18px;
    box-sizing: border-box;
}

.form-box label{
    font-size:14px;
    font-weight:600;
    color:#444;
}

.btn-selesai{
    background:#ff4f81;
    color:white;
    padding:8px 12px;
    border-radius:8px;
    text-decoration:none;
    font-size:12px;
    font-weight:600;
    display:inline-block;
    margin-top:8px;
}

.btn-selesai:hover{
    background:#e63f75;
}
</style>
</head>

<body>

<?php include '../includes/sidebar_admin.php'; ?>

<div class="main">

    <div class="header-text">
        <h1>Jadwal Konsultasi</h1>
        <p>Kelola jadwal konsultasi pelanggan 🧖‍♀️</p>
    </div>


    <!-- FORM JADWAL -->
    <div class="form-box">

        <div class="section-title">
            Atur Jadwal Konsultasi
        </div>

        <form method="POST">

            <label>Tanggal Konsultasi</label>
            <input type="date" name="tanggal" required>

            <div class="form-row">
                <div class="form-group">
                    <label>Jam Mulai</label>
                    <input type="time" name="jam_mulai" required>
                </div>
                <div class="form-group">
                    <label>Jam Selesai</label>
                    <input type="time" name="jam_selesai" required>
                </div>
            </div>

            <label>Nama Konsultan</label>
            <input type="text" name="konsultan" required>

            <button type="submit" name="simpan_jadwal" class="btn-jadwal">
                Simpan Jadwal
            </button>

        </form>

    </div>



    <!-- TABEL JADWAL -->
    <div class="card-box">

        <div class="section-title">
            Jadwal Konsultasi Tersedia
        </div>

        <table>

            <thead>
                <tr>
                    <th width="10%">No</th>
                    <th width="25%">Tanggal</th>
                    <th width="25%">Waktu / Jam</th>
                    <th width="25%">Konsultan</th>
                    <th width="15%">Keterangan</th>
                </tr>
            </thead>

            <tbody>

            <?php
            if(mysqli_num_rows($jadwal) > 0){

                $no = 1;

                while($j = mysqli_fetch_assoc($jadwal)){
                    $mulai = date('H:i', strtotime($j['jam_mulai']));
                    $selesai = !empty($j['jam_selesai']) ? date('H:i', strtotime($j['jam_selesai'])) : '--:--';
                    
                    // Bersihkan teks keterangan dari spasi liar luar dalam
                    $keterangan_db = trim($j['keterangan'] ?? ''); 
                    $keterangan_bersih = strtolower($keterangan_db);

                    // Pengecekan status untuk warna badge & kotak jam
                    if ($keterangan_bersih == 'aktif' || $keterangan_bersih == '') {
                        $text_tampil = 'Aktif';
                        $style_badge = 'background: #eaffea; color: #2ecc71;'; 
                        $style_jam = 'background: #fff0f5; color: #ff4f81;'; // Warna pink untuk jadwal aktif
                        $style_row = '';
                    } else {
                        $text_tampil = 'Terlewat / Selesai';
                        $style_badge = 'background: #f0f0f0; color: #777;'; 
                        $style_jam = 'background: #eee; color: #888;'; // Warna abu-abu untuk jadwal selesai
                        $style_row = 'color: #999;'; 
                    }
            ?>

                <tr style="<?= $style_row; ?>">

                    <td><?= $no++; ?></td>

                    <td>
                        <strong><?= date('d M Y', strtotime($j['tanggal'])); ?></strong>
                    </td>

                    <td>
                        <span style="<?= $style_jam; ?> padding: 4px 10px; border-radius: 6px; font-weight: 600;">
                            <?= $mulai; ?> - <?= $selesai; ?> WIB
                        </span>
                    </td>

                    <td><?= htmlspecialchars($j['konsultan'] ?? ''); ?></td>

                    <td>
                        <span class="badge" style="<?= $style_badge; ?>">
                            <?= $text_tampil; ?>
                        </span>
                    </td>

                </tr>

            <?php
                }

            } else {

                echo "
                <tr>
                    <td colspan='5' style='text-align:center; padding: 25px; color: #999;'>
                        Belum ada jadwal konsultasi.
                    </td>
                </tr>";
            }
            ?>

            </tbody>

        </table>

    </div>



    <!-- DATA BOOKING (UPDATED FOR IMAGE_DAF166.PNG) -->
    <div class="card-box">

        <div class="section-title">
            Data Booking Pelanggan
        </div>

        <table>

            <thead>
                <tr>
                    <th width="10%">No</th>
                    <th width="35%">Nama Pelanggan</th>
                    <th width="35%">Jadwal Booking</th> <!-- Kolom Baru -->
                    <th width="20%">Status</th>
                </tr>
            </thead>

            <tbody>

            <?php
            if(mysqli_num_rows($booking) > 0){

                $no = 1;

                while($b = mysqli_fetch_assoc($booking)){

                    $status = strtolower($b['status'] ?? '');

                    if($status == 'selesai'){
                        $badge = 'badge-selesai';
                        $style_jam_booking = 'background: #eee; color: #888;';
                    } else {
                        $badge = 'badge-menunggu';
                        $style_jam_booking = 'background: #fff0f5; color: #ff4f81;';
                    }
            ?>

                <tr>

                    <td><?= $no++; ?></td>

                    <td>
                        <strong>
                            <?= htmlspecialchars($b['nama_pelanggan'] ?? ''); ?>
                        </strong>
                    </td>

                    <!-- Kolom Baru: Tanggal & Waktu Jam Booking -->
                    <td>
                        <?php if(!empty($b['tanggal'])) { ?>
                            <strong><?= date('d M Y', strtotime($b['tanggal'])); ?></strong>
                            <br>
                            <span style="<?= $style_jam_booking; ?> padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 12px; display: inline-block; margin-top: 4px;">
                                <?= date('H:i', strtotime($b['jam_mulai'])); ?> - <?= !empty($b['jam_selesai']) ? date('H:i', strtotime($b['jam_selesai'])) : '--:--'; ?> WIB
                            </span>
                        <?php } else { ?>
                            <span style="color: #999; font-style: italic;">Jadwal tidak ditemukan</span>
                        <?php } ?>
                    </td>

                    <td>

                        <span class="badge <?= $badge; ?>">
                            <?= $b['status'] ?? 'Menunggu'; ?>
                        </span>

                        <?php if($status != 'selesai'){ ?>

                            <br>

                            <a href="?selesai=<?= $b['id_booking']; ?>"
                               class="btn-selesai"
                               onclick="return confirm('Tandai konsultasi ini telah selesai?')">
                                Tandai Selesai
                            </a>

                        <?php } ?>

                    </td>

                </tr>

            <?php
                }

            } else {

                echo "
                <tr>
                    <td colspan='4' style='text-align:center; padding: 25px; color: #999;'>
                        Belum ada booking pelanggan.
                    </td>
                </tr>";
            }
            ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>