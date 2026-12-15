<?php
/** Общая шапка страниц. Ожидает $pageTitle, $bodyClass. */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Парковка') ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<header class="topbar">
  <div class="wrap topbar__inner">
    <a class="brand" href="index.php">
      <span class="brand__mark" aria-hidden="true">P</span>
      <span class="brand__text">Парковка</span>
    </a>
  </div>
</header>

<main class="wrap">
<?php if (!empty($flash)): foreach ($flash as $f): ?>
  <div class="alert alert--<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
<?php endforeach; endif; ?>
