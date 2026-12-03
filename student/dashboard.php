<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - MeritCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="topbar"><span>MeritCraft</span><span>Cikgu Aminah</span></header>
  <div class="layout">
    <nav class="sidebar" aria-label="Menu utama">
      <a href="dashboard.php" class="active" aria-current="page">Dashboard</a>
      <a href="students.php">Pelajar</a>
      <a href="submit.php">Hantar Merit</a>
      <a href="approvals.php">Kelulusan</a>
      <a href="../login.php">Log Keluar</a>
    </nav>
    <main>
      <h1>Dashboard</h1>
      <div class="stats">
        <div class="card"><div>Jumlah pelajar</div><div class="stat-number">120</div></div>
        <div class="card"><div>Menunggu kelulusan</div><div class="stat-number">8</div></div>
        <div class="card"><div>Merit diluluskan</div><div class="stat-number">45</div></div>
      </div>
      <h2>Penghantaran terkini</h2>
      <div class="table-wrap">
        <table>
          <tr><th>Pelajar</th><th>Aktiviti</th><th>Status</th><th>Tindakan</th></tr>
          <tr><td>Ali bin Abu</td><td>Kelab Debat</td><td><span class="badge wait">Menunggu</span></td><td><a class="btn" href="approvals.php">Semak</a></td></tr>
          <tr><td>Siti Aminah</td><td>Bola Sepak</td><td><span class="badge ok">Diluluskan</span></td><td><a class="btn" href="approvals.php">Lihat</a></td></tr>
          <tr><td>Daniel Lee</td><td>Pidato</td><td><span class="badge bad">Ditolak</span></td><td><a class="btn" href="approvals.php">Lihat</a></td></tr>
        </table>
      </div>
    </main>
  </div>
</body>
</html>
