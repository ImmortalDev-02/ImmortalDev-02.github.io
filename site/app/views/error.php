<?php
/** Запасной экран ошибки. */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ошибка</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="page-error">
<main class="wrap">
  <div class="card">
    <h1 class="card__title">Что-то пошло не так</h1>
    <pre class="error-trace"><?= e($message) ?></pre>
    <a class="btn" href="index.php">На главную</a>
  </div>
</main>
</body>
</html>
