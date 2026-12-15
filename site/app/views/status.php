<?php
/** Страница статуса заказа. Ожидает $order. */

$isPaid = $order['status'] === 'paid';
?>

<div class="card">
  <div class="status-icon <?= $isPaid ? 'status-icon--ok' : 'status-icon--wait' ?>" aria-hidden="true">
    <?= $isPaid ? '✓' : '⏳' ?>
  </div>

  <h1 class="card__title card__title--center">
    <?= $isPaid ? 'Оплата прошла успешно' : e(status_label((string)$order['status'])) ?>
  </h1>

  <?php if ($isPaid): ?>
    <p class="muted center">Место забронировано. Сохраните номер заказа.</p>
  <?php endif; ?>

  <dl class="details">
    <div class="details__row"><dt>Номер заказа</dt><dd class="mono"><?= e($order['public_id']) ?></dd></div>
    <div class="details__row"><dt>Парковочное место</dt><dd>№ <?= e($order['spot_number']) ?> (зона <?= e($order['spot_zone']) ?>)</dd></div>
    <div class="details__row"><dt>Автомобиль</dt><dd class="plate"><?= e($order['plate_number']) ?></dd></div>
    <div class="details__row"><dt>Тариф</dt><dd><?= e($order['tariff_title']) ?></dd></div>
    <div class="details__row"><dt>Начало</dt><dd><?= e(dt((string)$order['start_at'])) ?></dd></div>
    <div class="details__row"><dt>Окончание</dt><dd><?= e(dt((string)$order['end_at'])) ?></dd></div>
    <div class="details__row details__row--total"><dt>Сумма</dt><dd><?= money($order['amount']) ?></dd></div>
    <div class="details__row"><dt>Статус</dt><dd><?= e(status_label((string)$order['status'])) ?></dd></div>
  </dl>

  <div class="actions">
    <a class="btn btn--ghost" href="index.php">Забронировать ещё</a>
  </div>
</div>

<?php if (!$isPaid): ?>
<script>
  // Неоплаченный заказ можно проверить повторно: статус обновляется колбэком.
  setTimeout(function () { location.reload(); }, 15000);
</script>
<?php endif; ?>
