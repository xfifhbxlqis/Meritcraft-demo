<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin - MeritCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="topbar"><span>MeritCraft</span><span>Admin</span></header>
  <div class="layout">
    <nav class="sidebar" aria-label="Menu utama">
      <a href="dashboard.php" class="active" aria-current="page">Dashboard</a>
      <a href="#">Pengguna</a>
      <a href="../student/students.php">Pelajar</a>
      <a href="#">Laporan</a>
      <a href="../login.php">Log Keluar</a>
    </nav>
    <main>
      <h1>Dashboard</h1>
      <div class="stats">
        <div class="card"><div>Pengguna</div><div class="stat-number">14</div></div>
        <div class="card"><div>Pelajar</div><div class="stat-number">120</div></div>
        <div class="card"><div>Ringkasan merit</div><div class="stat-number">45</div></div>
      </div>
      <h2>Laporan</h2>
      <div class="table-wrap">
        <table>
          <tr><th>Laporan</th><th>Tindakan</th></tr>
          <tr><td>Merit mengikut aktiviti</td><td><button class="btn" type="button">Lihat</button></td></tr>
          <tr><td>Menunggu kelulusan mengikut kelas</td><td><button class="btn" type="button">Lihat</button></td></tr>
        </table>
      </div>
    </main>
  </div>
</body>
</html>
