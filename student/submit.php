<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hantar Merit - MeritCraft (Wireframe)</title>
</head>
<body>
  <h2>MeritCraft</h2>
  <nav>
    <a href="dashboard.php">Dashboard</a> | <a href="students.php">Pelajar</a> | <a href="submit.php">Hantar Merit</a> | <a href="approvals.php">Kelulusan</a> | <a href="../login.php">Log Keluar</a>
  </nav>
  <hr>
  <h1>Hantar Merit</h1>
  <form action="dashboard.php" method="post">
    <p><label for="student">Pelajar</label><br>
      <select id="student" name="student" required><option value="">Pilih pelajar</option><option>Ali bin Abu</option><option>Siti Aminah</option></select></p>
    <p><label for="activity">Aktiviti</label><br>
      <select id="activity" name="activity" required><option value="">Pilih aktiviti</option><option>Kelab Debat</option><option>Bola Sepak</option></select></p>
    <p><label for="value">Nilai merit</label><br>
      <input type="number" id="value" name="value" min="1" required></p>
    <p><label for="date">Tarikh</label><br>
      <input type="date" id="date" name="date" required></p>
    <p><label for="remarks">Catatan</label><br>
      <textarea id="remarks" name="remarks" rows="4" cols="40"></textarea></p>
    <button type="submit">Hantar</button>
    <a href="dashboard.php">Batal</a>
  </form>
</body>
</html>
