<?php
/**
 * Страница оплаты: сводка заказа и кнопка перехода в шлюз.
 * Ожидает $order, $provider.
 */

$isDemo = $provider instanceof DemoGateway;
$paymentUrl = (string)($order['payment_url'] ?? '');
?>

<div class="card">
  <div class="card__head">
    <h1 class="card__title">Заказ создан</h1>
    <span class="badge badge--warn">Ожидает оплаты</span>
  </div>

  <dl class="details">
    <div class="details__row"><dt>Номер заказа</dt><dd class="mono"><?= e($order['public_id']) ?></dd></div>
    <div class="details__row"><dt>Парковочное место</dt><dd>№ <?= e($order['spot_number']) ?> (зона <?= e($order['spot_zone']) ?>)</dd></div>
    <div class="details__row"><dt>Тариф</dt><dd><?= e($order['tariff_title']) ?></dd></div>
    <div class="details__row"><dt>Автомобиль</dt><dd class="plate"><?= e($order['plate_number']) ?></dd></div>
    <div class="details__row"><dt>Начало</dt><dd><?= e(dt((string)$order['start_at'])) ?></dd></div>
    <div class="details__row"><dt>Окончание</dt><dd><?= e(dt((string)$order['end_at'])) ?></dd></div>
    <div class="details__row details__row--total"><dt>Сумма</dt><dd><?= money($order['amount']) ?></dd></div>
  </dl>

  <?php if ($paymentUrl !== ''): ?>
    <a class="btn" href="<?= e($paymentUrl) ?>">
      <?= $isDemo ? 'Оплатить (тестовый режим)' : 'Перейти к оплате через СБП' ?>
    </a>
  <?php else: ?>
    <p class="alert alert--error">Ссылка на оплату недоступна. Попробуйте создать заказ заново.</p>
  <?php endif; ?>

  <?php if ($isDemo): ?>
    <p class="legal">
      Включён тестовый режим: оплата не проходит по-настоящему. Для боевого режима
      укажите <code>payments.provider = sbp</code> и ключи банка в
      <code>app/config.php</code>.
    </p>
  <?php endif; ?>

  <a class="link" href="index.php">Вернуться к форме</a>
</div>
