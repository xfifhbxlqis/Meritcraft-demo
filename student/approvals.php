<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelulusan - MeritCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="topbar"><span>MeritCraft</span><span>Cikgu Aminah</span></header>
  <div class="layout">
    <nav class="sidebar" aria-label="Menu utama">
      <a href="dashboard.php">Dashboard</a>
      <a href="students.php">Pelajar</a>
      <a href="submit.php">Hantar Merit</a>
      <a href="approvals.php" class="active" aria-current="page">Kelulusan</a>
      <a href="../login.php">Log Keluar</a>
    </nav>
    <main>
      <h1>Kelulusan</h1>

      <div class="card">
        <h2>Ali bin Abu: Kelab Debat</h2>
        <p>Nilai merit: 5 &middot; Tarikh: 12 Nov</p>
        <form action="dashboard.php" method="post">
          <div class="field">
            <label for="reason1">Sebab (wajib jika ditolak)</label>
            <input type="text" id="reason1" name="reason">
          </div>
          <div class="actions">
            <button type="submit" name="decision" value="approve" class="btn btn-primary">Lulus</button>
            <button type="submit" name="decision" value="reject" class="btn btn-danger">Tolak</button>
          </div>
        </form>
      </div>

      <div class="card">
        <h2>Siti Aminah: Bola Sepak</h2>
        <p>Nilai merit: 3 &middot; Tarikh: 10 Nov</p>
        <form action="dashboard.php" method="post">
          <div class="field">
            <label for="reason2">Sebab (wajib jika ditolak)</label>
            <input type="text" id="reason2" name="reason">
          </div>
          <div class="actions">
            <button type="submit" name="decision" value="approve" class="btn btn-primary">Lulus</button>
            <button type="submit" name="decision" value="reject" class="btn btn-danger">Tolak</button>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>
