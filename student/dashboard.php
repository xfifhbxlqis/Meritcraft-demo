<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - MeritCraft (Wireframe)</title>
</head>
<body>
  <h2>MeritCraft</h2>
  <nav>
    <a href="dashboard.php">Dashboard</a> | <a href="students.php">Pelajar</a> | <a href="submit.php">Hantar Merit</a> | <a href="approvals.php">Kelulusan</a> | <a href="../login.php">Log Keluar</a>
  </nav>
  <hr>
  <h1>Dashboard</h1>
  <table border="1" cellpadding="8">
    <tr><th>Jumlah pelajar</th><th>Menunggu kelulusan</th><th>Merit diluluskan</th></tr>
    <tr><td align="center"><b>120</b></td><td align="center"><b>8</b></td><td align="center"><b>45</b></td></tr>
  </table>
  <h3>Penghantaran terkini</h3>
  <table border="1" cellpadding="8">
    <tr><th>Pelajar</th><th>Aktiviti</th><th>Status</th><th>Tindakan</th></tr>
    <tr><td>Ali bin Abu</td><td>Kelab Debat</td><td>Menunggu</td><td><a href="approvals.php">Semak</a></td></tr>
    <tr><td>Siti Aminah</td><td>Bola Sepak</td><td>Diluluskan</td><td><a href="approvals.php">Lihat</a></td></tr>
    <tr><td>Daniel Lee</td><td>Pidato</td><td>Ditolak</td><td><a href="approvals.php">Lihat</a></td></tr>
  </table>
</body>
</html>
