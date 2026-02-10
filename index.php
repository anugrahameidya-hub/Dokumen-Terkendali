<?php
/*********************************************************
 * INDEX.PHP – DASHBOARD BIRU MUDA + SIDEBAR HITAM
 * Revisi final: Sidebar seperti yang diinginkan, tulisan footer di bawah
 *********************************************************/

include "config.php";
include "config-path.php";

// FIX session double
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$nama = $_SESSION['user']['nama'];
$role = $_SESSION['user']['role'];

// Variabel pencarian global
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// Statistik lengkap – hitung semua jenis untuk total akurat
$stats = [
    'sop' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen WHERE jenis = 'SOP'"))[0] ?? 0,
    'panduan' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen WHERE jenis = 'PANDUAN'"))[0] ?? 0,
    'pelayanan' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen WHERE jenis = 'PEDOMAN-PELAYANAN'"))[0] ?? 0,
    'pengorganisasian' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen WHERE jenis = 'PEDOMAN-PENGORGANISASIAN'"))[0] ?? 0,
    'program' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen WHERE jenis = 'PROGRAM-KERJA'"))[0] ?? 0,
    'total' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM dokumen"))[0] ?? 0,
];

// Halaman aktif
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$folder = $DOCUMENT_FOLDERS[$page] ?? $DOCUMENT_FOLDERS['sop'];

$pesan = "";

// ==================== PROSES UPLOAD DOKUMEN (ADMIN) ====================
if ($role === 'admin' && isset($_POST['upload'])) {
    $doc_type = $_POST['doc_type'] ?? '';
    $unit = $_POST['unit'] ?? '';
    $nomor = $_POST['nomor'] ?? '';
    $judul = $_POST['judul'] ?? '';

    if (!empty($doc_type) && isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        $file_name = $_FILES['file']['name'];
        $file_tmp = $_FILES['file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext === 'pdf') {
            $new_file_name = uniqid() . '.' . $file_ext;
            $upload_path = $UPLOAD_DIR . $new_file_name;

            if (move_uploaded_file($file_tmp, $upload_path)) {
                $stmt = $conn->prepare("INSERT INTO dokumen (jenis, unit, nomor, judul, nama_file, upload_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssssi", $doc_type, $unit, $nomor, $judul, $new_file_name, $_SESSION['user']['id']);
                $stmt->execute();

                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Upload berhasil! Dokumen tersimpan sebagai $doc_type.</div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal upload file ke server (cek permission folder $UPLOAD_DIR).</div>";
            }
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Hanya file PDF yang diizinkan.</div>";
        }
    } else {
        $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Pilih file PDF terlebih dahulu.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dokumen Terkendali</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    font-family: 'Inter', sans-serif;
    background: #e0f2fe; /* Biru muda lembut */
    color: #1e293b;
    min-height: 100vh;
    margin: 0;
}

/* Navbar */
.navbar-custom {
    background: #1e293b;
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(165,180,252,0.2);
    box-shadow: 0 4px 30px rgba(0,0,0,0.15);
    padding: 1rem 2rem;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1030;
}

/* Sidebar – hitam pekat, ikon biru cyan */
.sidebar {
    position: fixed;
    top: 70px;
    left: 0;
    bottom: 0;
    width: 260px;
    background: #0f172a;
    border-right: 1px solid rgba(255,255,255,0.05);
    overflow-y: auto;
    z-index: 1020;
    box-shadow: 2px 0 15px rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
}

.sidebar-content {
    flex: 1;
}

.sidebar .nav-link {
    color: #94a3b8; /* Abu-abu terang */
    padding: 0.85rem 1.25rem;
    display: flex;
    align-items: center;
    border-radius: 6px;
    margin: 0.2rem 0.8rem;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.sidebar .nav-link i {
    width: 22px;
    text-align: center;
    margin-right: 12px;
    font-size: 1.1rem;
    color: #60a5fa; /* Biru cyan ikon – seperti yang kamu suka */
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    color: white;
    background: rgba(59, 130, 246, 0.15);
}

.sidebar-footer {
    padding: 1.2rem 1rem;
    text-align: center;
    color: #94a3b8;
    font-size: 0.85rem;
    border-top: 1px solid rgba(255,255,255,0.08);
    margin-top: auto;
}

.sidebar-footer p {
    margin: 0;
    line-height: 1.4;
}

/* Main Content */
.main-content {
    margin-left: 260px;
    margin-top: 70px;
    padding: 2rem 2.5rem;
    min-height: calc(100vh - 70px);
    background: #f0f9ff;
    border-radius: 16px 0 0 0;
}

/* Dashboard Cards */
.dashboard-card {
    background: white;
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    padding: 1.5rem 1rem;
    text-align: center;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

.dashboard-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.stat-icon { font-size: 2.8rem; margin-bottom: 0.8rem; opacity: 0.9; }
.stat-title { font-size: 1.05rem; font-weight: 500; margin-bottom: 0.4rem; color: #1e293b; }
.stat-number { font-size: 2.6rem; font-weight: 700; line-height: 1; color: #1d4ed8; }

/* Chart */
.chart-wrapper {
    background: white;
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    padding: 1.5rem;
    height: 400px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
    .sidebar.show { transform: translateX(0); }
    .main-content { margin-left: 0 !important; padding: 1rem; }
}
</style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-custom">
    <div class="container-fluid px-0">
        <button class="btn btn-link text-white d-lg-none me-3" onclick="document.getElementById('sidebar').classList.toggle('show')">
            <i class="fas fa-bars fa-lg"></i>
        </button>
        <a class="navbar-brand d-flex align-items-center" href="?page=dashboard">
            <img src="assets/logo.png" alt="Logo" height="44" class="me-3">
            <span class="fs-4 fw-bold text-white">Dokumen Terkendali</span>
        </a>
        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="px-4 py-2 rounded-pill bg-primary bg-opacity-25 text-white">
                <i class="fas fa-user me-2"></i><?= htmlspecialchars($nama) ?> (<?= ucfirst($role) ?>)
            </div>
            <?php if ($role === 'admin'): ?>
            <a href="user.php" class="btn btn-success rounded-pill px-4">Kelola User</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-danger rounded-pill px-4">Logout</a>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="p-4 border-bottom border-light border-opacity-10">
        <h5 class="text-white mb-0">Menu Dokumen</h5>
    </div>
    <div class="nav flex-column p-2 sidebar-content">
        <a href="?page=dashboard" class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="?page=sop" class="nav-link <?= $page === 'sop' ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i> SOP
        </a>
        <a href="?page=panduan" class="nav-link <?= $page === 'panduan' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> PANDUAN
        </a>
        <a href="?page=pedoman-pelayanan" class="nav-link <?= $page === 'pedoman-pelayanan' ? 'active' : '' ?>">
            <i class="fas fa-hands-helping"></i> PEDOMAN PELAYANAN
        </a>
        <a href="?page=pedoman-pengorganisasian" class="nav-link <?= $page === 'pedoman-pengorganisasian' ? 'active' : '' ?>">
            <i class="fas fa-sitemap"></i> PEDOMAN PENGORGANISASIAN
        </a>
        <a href="?page=program-kerja" class="nav-link <?= $page === 'program-kerja' ? 'active' : '' ?>">
            <i class="fas fa-tasks"></i> PROGRAM KERJA
        </a>
    </div>

    <!-- Tulisan di paling bawah sidebar – muncul di semua halaman -->
    <div class="sidebar-footer">
        <p>IT Ibnu Sina Bukittinggi</p>
        <p>2026</p>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <?php if ($pesan): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4">
        <?= $pesan ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($page === 'dashboard'): ?>
        <h3 class="mb-4 text-gray-800 fw-bold">Dashboard</h3>

        <!-- 6 Card Statistik -->
        <div class="row g-4 mb-5">
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-file-alt stat-icon text-primary"></i>
                    <div class="stat-title">Total SOP</div>
                    <div class="stat-number"><?= number_format($stats['sop']) ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-book stat-icon text-info"></i>
                    <div class="stat-title">Total Panduan</div>
                    <div class="stat-number"><?= number_format($stats['panduan']) ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-hands-helping stat-icon text-success"></i>
                    <div class="stat-title">Total Pedoman Pelayanan</div>
                    <div class="stat-number"><?= number_format($stats['pelayanan']) ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-sitemap stat-icon text-purple"></i>
                    <div class="stat-title">Total Pedoman Pengorganisasian</div>
                    <div class="stat-number"><?= number_format($stats['pengorganisasian']) ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-tasks stat-icon text-warning"></i>
                    <div class="stat-title">Total Program Kerja</div>
                    <div class="stat-number"><?= number_format($stats['program']) ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-lg-6">
                <div class="dashboard-card">
                    <i class="fas fa-folder stat-icon text-secondary"></i>
                    <div class="stat-title">Total Dokumen</div>
                    <div class="stat-number"><?= number_format($stats['total']) ?></div>
                </div>
            </div>
        </div>

        <!-- Grafik -->
        <div class="chart-wrapper mb-5">
            <h5 class="mb-4 text-gray-800">Aktivitas Upload Bulanan</h5>
            <canvas id="uploadChart" height="300"></canvas>
        </div>

    <?php else: ?>
        <?php
        switch($page) {
            case 'sop':                 include 'pages/sop.php'; break;
            case 'panduan':             include 'pages/panduan.php'; break;
            case 'pedoman-pelayanan':   include 'pages/pedoman-pelayanan.php'; break;
            case 'pedoman-pengorganisasian': include 'pages/pedoman-pengorganisasian.php'; break;
            case 'program-kerja':       include 'pages/program-kerja.php'; break;
            default:                    include 'pages/sop.php'; break;
        }
        ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Grafik Chart.js
const ctx = document.getElementById('uploadChart');
if (ctx) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [{
                label: 'Jumlah Upload',
                data: [5, 8, 12, 15, 22, 28, 35, 30, 25, 40, 48, 55],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59,130,246,0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#1e293b' } } },
            scales: {
                y: { ticks: { color: '#475569' } },
                x: { ticks: { color: '#475569' } }
            }
        }
    });
}
</script>
</body>
</html>