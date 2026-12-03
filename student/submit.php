<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hantar Merit - MeritCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="topbar"><span>MeritCraft</span><span>Cikgu Aminah</span></header>
  <div class="layout">
    <nav class="sidebar" aria-label="Menu utama">
      <a href="dashboard.php">Dashboard</a>
      <a href="students.php">Pelajar</a>
      <a href="submit.php" class="active" aria-current="page">Hantar Merit</a>
      <a href="approvals.php">Kelulusan</a>
      <a href="../login.php">Log Keluar</a>
    </nav>
    <main>
      <h1>Hantar Merit</h1>
      <div class="card form-card">
        <form action="dashboard.php" method="post">
          <div class="field">
            <label for="student">Pelajar</label>
            <select id="student" name="student" required>
              <option value="">Pilih pelajar</option>
              <option>Ali bin Abu</option>
              <option>Siti Aminah</option>
            </select>
          </div>
          <div class="field">
            <label for="activity">Aktiviti</label>
            <select id="activity" name="activity" required>
              <option value="">Pilih aktiviti</option>
              <option>Kelab Debat</option>
              <option>Bola Sepak</option>
            </select>
          </div>
          <div class="field">
            <label for="value">Nilai merit</label>
            <input type="number" id="value" name="value" min="1" required>
          </div>
          <div class="field">
            <label for="date">Tarikh</label>
            <input type="date" id="date" name="date" required>
          </div>
          <div class="field">
            <label for="remarks">Catatan</label>
            <textarea id="remarks" name="remarks"></textarea>
          </div>
          <div class="actions">
            <button type="submit" class="btn btn-primary">Hantar</button>
            <a class="btn" href="dashboard.php">Batal</a>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>
