<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelulusan - MeritCraft (Wireframe)</title>
</head>
<body>
  <h2>MeritCraft</h2>
  <nav>
    <a href="dashboard.php">Dashboard</a> | <a href="students.php">Pelajar</a> | <a href="submit.php">Hantar Merit</a> | <a href="approvals.php">Kelulusan</a> | <a href="../login.php">Log Keluar</a>
  </nav>
  <hr>
  <h1>Kelulusan</h1>
  <fieldset>
    <legend><b>Ali bin Abu: Kelab Debat</b></legend>
    <p>Nilai merit: 5 | Tarikh: 12 Nov</p>
    <form action="dashboard.php" method="post">
      <p><label for="reason1">Sebab (wajib jika ditolak)</label><br>
        <input type="text" id="reason1" name="reason"></p>
      <button type="submit" name="decision" value="approve">Lulus</button>
      <button type="submit" name="decision" value="reject">Tolak</button>
    </form>
  </fieldset>
  <fieldset>
    <legend><b>Siti Aminah: Bola Sepak</b></legend>
    <p>Nilai merit: 3 | Tarikh: 10 Nov</p>
    <form action="dashboard.php" method="post">
      <p><label for="reason2">Sebab (wajib jika ditolak)</label><br>
        <input type="text" id="reason2" name="reason"></p>
      <button type="submit" name="decision" value="approve">Lulus</button>
      <button type="submit" name="decision" value="reject">Tolak</button>
    </form>
  </fieldset>
</body>
</html>
