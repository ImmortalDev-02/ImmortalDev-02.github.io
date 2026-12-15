<?php
/**
 * Проверка окружения: версия PHP, расширения, доступ к MySQL, состояние схемы.
 *
 * Открывается по адресу http://ваш-адрес/install.php
 * После проверки удалите этот файл.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$config = Config::get();
$db     = $config['db'];

$required = ['pdo_mysql', 'json', 'session'];
$optional = ['curl', 'mbstring'];

$dbError = null;
$counts  = null;

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']),
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $counts = [
        'spots'   => (int)$pdo->query('SELECT COUNT(*) FROM spots')->fetchColumn(),
        'tariffs' => (int)$pdo->query('SELECT COUNT(*) FROM tariffs')->fetchColumn(),
        'orders'  => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    ];
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$appWritable = is_writable(dirname(__DIR__));
$phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
$extOk = !in_array('pdo_mysql', $required, true) || extension_loaded('pdo_mysql');
$ok    = $dbError === null && $phpOk && $extOk;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Проверка установки</title>
<style>
  body { font-family: -apple-system, "Segoe UI", Roboto, sans-serif; background:#fff; color:#16191d;
         margin:0; padding:40px 20px; }
  .card { max-width:660px; margin:0 auto; border:1px solid #e4e6ea; border-radius:12px; padding:28px; }
  h1 { font-size:22px; margin:0 0 18px; font-weight:650; }
  table { width:100%; border-collapse:collapse; font-size:14px; }
  td { padding:10px 0; border-bottom:1px solid #f2f4f6; vertical-align:top; }
  td:first-child { color:#6b7280; width:44%; }
  .ok  { color:#0a7a3d; font-weight:600; }
  .bad { color:#c0392b; font-weight:600; }
  .warn{ color:#b26a00; font-weight:600; }
  code { background:#f4f6f8; padding:2px 6px; border-radius:4px; font-size:13px;
         font-family: ui-monospace, Consolas, monospace; word-break: break-all; }
  .note { margin-top:22px; font-size:13.5px; color:#6b7280; line-height:1.7; }
  .note b { color:#16191d; }
</style>
</head>
<body>
<div class="card">
  <h1>Проверка установки —
    <span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'готово' : 'нужна настройка' ?></span>
  </h1>

  <table>
    <tr>
      <td>Версия PHP</td>
      <td class="<?= $phpOk ? 'ok' : 'bad' ?>"><?= PHP_VERSION ?><?= $phpOk ? '' : ' (нужна 8.1+)' ?></td>
    </tr>
    <tr>
      <td>Обязательные расширения</td>
      <td>
        <?php foreach ($required as $i => $ext): ?>
          <span class="<?= extension_loaded($ext) ? 'ok' : 'bad' ?>"><?= htmlspecialchars($ext) ?></span><?= $i < count($required) - 1 ? ', ' : '' ?>
        <?php endforeach; ?>
      </td>
    </tr>
    <tr>
      <td>Желательные расширения</td>
      <td>
        <?php foreach ($optional as $i => $ext): ?>
          <span class="<?= extension_loaded($ext) ? 'ok' : 'warn' ?>"><?= htmlspecialchars($ext) ?></span><?= $i < count($optional) - 1 ? ', ' : '' ?>
        <?php endforeach; ?>
      </td>
    </tr>
    <tr>
      <td>Подключение к MySQL</td>
      <td>
        <?php if ($dbError === null): ?>
          <span class="ok">подключено</span> · <?= htmlspecialchars($db['host'] . ':' . $db['port'] . '/' . $db['name']) ?>
        <?php else: ?>
          <span class="bad">ошибка</span><br><code><?= htmlspecialchars($dbError) ?></code>
        <?php endif; ?>
      </td>
    </tr>
    <?php if ($counts !== null): ?>
      <tr><td>Мест в БД</td><td><?= $counts['spots'] ?></td></tr>
      <tr><td>Тарифов в БД</td><td><?= $counts['tariffs'] ?></td></tr>
      <tr><td>Заказов в БД</td><td><?= $counts['orders'] ?></td></tr>
      <tr><td>Свободно сейчас</td><td><?= Repository::freeSpotsNow() ?></td></tr>
    <?php endif; ?>
    <tr>
      <td>Каталог приложения на запись</td>
      <td class="<?= $appWritable ? 'ok' : 'warn' ?>"><?= $appWritable ? 'да' : 'нет (нужен для логов)' ?></td>
    </tr>
    <tr>
      <td>HTTPS</td>
      <td class="<?= is_https() ? 'ok' : 'warn' ?>"><?= is_https() ? 'да' : 'нет (для платёжного шлюза обязателен)' ?></td>
    </tr>
    <tr>
      <td>Платёжный провайдер</td>
      <td><?= htmlspecialchars((string)$config['payments']['provider']) ?></td>
    </tr>
    <tr>
      <td>Базовый адрес сайта</td>
      <td><code><?= htmlspecialchars((string)Config::value('app.base_url')) ?></code></td>
    </tr>
  </table>

  <div class="note">
    <?php if ($dbError !== null): ?>
      <b>Что сделать:</b><br>
      1. Импортируйте схему: <code>mysql -u root -p &lt; sql/schema.sql</code><br>
      2. Укажите доступы в <code>app/config.php</code> (ключи <code>db</code>).<br>
      3. Обновите эту страницу и удалите <code>public/install.php</code>.
    <?php else: ?>
      <b>Готово.</b> Удалите <code>public/install.php</code>.<br>
      Для боевой оплаты в <code>app/config.php</code> задайте
      <code>payments.provider = sbp</code> и заполните <code>payments.sbp</code>,
      а в кабинете банка укажите колбэк
      <code><?= htmlspecialchars(rtrim((string)Config::value('app.base_url', ''), '/') . '/webhook.php') ?></code>.
    <?php endif; ?>
  </div>
</div>
</body>
</html>
