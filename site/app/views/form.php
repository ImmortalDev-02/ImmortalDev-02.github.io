<?php
/**
 * Форма: номер места, время стоянки, номер автомобиля.
 * Ожидает $spots, $tariffs, $freeNow, $dbError, $busyMap.
 * В БД не обращается — данные готовит контроллер.
 */

$pre = $_SESSION['form'] ?? [];
unset($_SESSION['form']);

$selectedSpotId = (int)($pre['spot_id'] ?? 0);
$selectedTariff = (string)($pre['tariff_code'] ?? 'day');
$plateValue     = (string)($pre['plate_number'] ?? '');

$selectedSpotNumber = '';
foreach ($spots as $s) {
    if ((int)$s['id'] === $selectedSpotId) {
        $selectedSpotNumber = (string)$s['number'];
        break;
    }
}

$spotsJs = array_map(static fn(array $s): array => [
    'id'     => (int)$s['id'],
    'number' => (string)$s['number'],
    'zone'   => (string)$s['zone'],
], $spots);

$tariffsJs = [];
foreach ($tariffs as $t) {
    $tariffsJs[(string)$t['code']] = [
        'title'   => (string)$t['title'],
        'price'   => (float)$t['price'],
        'minutes' => (int)$t['duration_minutes'],
    ];
}

$busyJs = [];
foreach ($busyMap ?? [] as $spotId => $ranges) {
    $busyJs[] = [
        'spot_id' => (int)$spotId,
        'ranges'  => array_map(static fn(array $r): array => [
            'start' => sql_to_iso((string)$r['start_at']),
            'end'   => sql_to_iso((string)$r['end_at']),
        ], $ranges),
    ];
}
?>

<?php if ($dbError !== null): ?>
  <div class="alert alert--error">
    База данных недоступна. <?= e($dbError) ?>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card__head">
    <h1 class="card__title">Оплата парковки</h1>
    <?php if (empty($dbError)): ?>
      <span class="badge">Свободно мест: <strong><?= (int)$freeNow ?></strong></span>
    <?php endif; ?>
  </div>

  <form class="form" method="post" action="checkout.php" id="payForm" novalidate>
    <?= csrf_field() ?>

    <div class="field">
      <label class="field__label" for="spotInput">Номер парковочного места</label>
      <input
        class="field__input"
        id="spotInput"
        type="text"
        inputmode="numeric"
        autocomplete="off"
        placeholder="Например: 7"
        value="<?= e($selectedSpotNumber) ?>"
      >
      <datalist id="spotList">
        <?php foreach ($spots as $s): ?>
          <option value="<?= e((string)$s['number']) ?>">Зона <?= e((string)$s['zone']) ?></option>
        <?php endforeach; ?>
      </datalist>
      <input type="hidden" name="spot_id" id="spot_id" value="<?= $selectedSpotId > 0 ? $selectedSpotId : '' ?>">
      <p class="field__hint" id="spotHint">Выберите место из списка или введите его номер.</p>
    </div>

    <div class="field">
      <label class="field__label" for="tariff_code">Время стоянки</label>
      <select class="field__input" id="tariff_code" name="tariff_code" required>
        <?php foreach ($tariffs as $t): ?>
          <option value="<?= e((string)$t['code']) ?>" <?= $selectedTariff === $t['code'] ? 'selected' : '' ?>>
            <?= e((string)$t['title']) ?> — <?= money($t['price']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label class="field__label" for="plate_number">Номер автомобиля</label>
      <input
        class="field__input field__input--plate"
        id="plate_number"
        name="plate_number"
        type="text"
        autocomplete="off"
        maxlength="12"
        placeholder="А123ВС777"
        value="<?= e($plateValue) ?>"
        required
      >
      <p class="field__hint">Буквы и цифры госномера, например А123ВС777.</p>
    </div>

    <div class="summary">
      <div class="summary__row"><span>Место</span><span id="sumService">—</span></div>
      <div class="summary__row"><span>Начало</span><span id="sumStart">—</span></div>
      <div class="summary__row"><span>Окончание</span><span id="sumEnd">—</span></div>
      <div class="summary__row summary__row--total"><span>К оплате</span><span id="sumTotal">0,00 ₽</span></div>
    </div>

    <button class="btn" type="submit" <?= $spots === [] ? 'disabled' : '' ?>>Перейти к оплате</button>

    <p class="legal">
      Место резервируется на 15 минут до оплаты. Оплата проходит через систему быстрых платежей.
    </p>
  </form>
</div>

<script>
  window.PARKING = {
    spots: <?= json_encode($spotsJs, JSON_UNESCAPED_UNICODE) ?>,
    tariffs: <?= json_encode($tariffsJs, JSON_UNESCAPED_UNICODE) ?>,
    busy: <?= json_encode($busyJs, JSON_UNESCAPED_UNICODE) ?>,
    // Время сервера: интервал считается от него, а не от часов пользователя.
    serverNow: <?= json_encode(sql_to_iso(date('Y-m-d H:i:s'))) ?>
  };
</script>
