<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pelajar - MeritCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="topbar"><span>MeritCraft</span><span>Cikgu Aminah</span></header>
  <div class="layout">
    <nav class="sidebar" aria-label="Menu utama">
      <a href="dashboard.php">Dashboard</a>
      <a href="students.php" class="active" aria-current="page">Pelajar</a>
      <a href="submit.php">Hantar Merit</a>
      <a href="approvals.php">Kelulusan</a>
      <a href="../login.php">Log Keluar</a>
    </nav>
    <main>
      <h1>Pelajar</h1>
      <div class="search-row">
        <input type="search" aria-label="Cari pelajar" placeholder="Cari nama pelajar">
        <button class="btn btn-primary" type="button">Tambah Pelajar</button>
      </div>
      <div class="table-wrap">
        <table>
          <tr><th>Nama</th><th>Kelas</th><th>Tindakan</th></tr>
          <tr><td>Ali bin Abu</td><td>5 Bestari</td><td><button class="btn" type="button">Edit</button></td></tr>
          <tr><td>Siti Aminah</td><td>5 Cerdik</td><td><button class="btn" type="button">Edit</button></td></tr>
          <tr><td>Daniel Lee</td><td>4 Amanah</td><td><button class="btn" type="button">Edit</button></td></tr>
        </table>
      </div>
    </main>
  </div>
</body>
</html>
