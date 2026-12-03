<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log Masuk - MeritCraft (Wireframe)</title>
</head>
<body>
  <h2>MeritCraft</h2>
  <a href="index.php">Laman Utama</a>
  <hr>
  <h1>Log Masuk</h1>
  <!-- Ruang mesej ralat: dipaparkan bila login salah -->
  <form action="student/dashboard.php" method="post">
    <p>
      <label for="email">Emel</label><br>
      <input type="email" id="email" name="email" required>
    </p>
    <p>
      <label for="password">Kata laluan</label><br>
      <input type="password" id="password" name="password" required>
    </p>
    <button type="submit">Log Masuk</button>
  </form>
</body>
</html>
