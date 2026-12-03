<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log Masuk - MeritCraft</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="topbar"><a href="index.php">MeritCraft</a></header>
  <div class="login-box">
    <div class="card">
      <h1>Log Masuk</h1>

      <!-- Mesej ralat: Ziyad akan paparkan bila login salah -->
      <!-- <p class="error-msg">Emel atau kata laluan salah.</p> -->

      <!-- Buat masa ini terus ke dashboard (belum ada database) -->
      <form action="student/dashboard.php" method="post">
        <div class="field">
          <label for="email">Emel</label>
          <input type="email" id="email" name="email" required>
        </div>
        <div class="field">
          <label for="password">Kata laluan</label>
          <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log Masuk</button>
      </form>
    </div>
  </div>
</body>
</html>
