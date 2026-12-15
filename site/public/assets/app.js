/**
 * Интерактив формы оплаты:
 *  - сопоставление введённого номера места с id из БД;
 *  - пересчёт сводки (место, интервал, сумма);
 *  - подсказка о занятости места на выбранный интервал;
 *  - очистка номера автомобиля от лишних символов.
 *
 * Окончательное решение о бронировании принимает сервер (checkout.php):
 * проверка здесь только подсказывает пользователю.
 */
(function () {
  'use strict';

  var cfg = window.PARKING;
  if (!cfg) return;

  var spotInput = document.getElementById('spotInput');
  var spotId = document.getElementById('spot_id');
  var spotHint = document.getElementById('spotHint');
  var tariff = document.getElementById('tariff_code');
  var plate = document.getElementById('plate_number');
  var form = document.getElementById('payForm');

  var sumService = document.getElementById('sumService');
  var sumStart = document.getElementById('sumStart');
  var sumEnd = document.getElementById('sumEnd');
  var sumTotal = document.getElementById('sumTotal');

  var DEFAULT_HINT = 'Выберите место из списка или введите его номер.';

  // Интервалы приходят в ISO-8601 со смещением, поэтому парсятся в любой зоне.
  var serverNow = cfg.serverNow ? new Date(cfg.serverNow) : new Date();
  var clockOffset = serverNow.getTime() - Date.now();

  function money(value) {
    return Number(value).toLocaleString('ru-RU', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }) + ' ₽';
  }

  function pad(n) { return n < 10 ? '0' + n : String(n); }

  function fmt(date) {
    return pad(date.getDate()) + '.' + pad(date.getMonth() + 1) + '.' + date.getFullYear() +
      ', ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  }

  function findSpot(number) {
    var clean = String(number).trim();
    for (var i = 0; i < cfg.spots.length; i++) {
      if (cfg.spots[i].number === clean) return cfg.spots[i];
    }
    return null;
  }

  function hint(text, kind) {
    spotHint.textContent = text;
    spotHint.className = 'field__hint' + (kind ? ' field__hint--' + kind : '');
  }

  /** Текущий интервал по серверным часам: начало — текущая минута. */
  function currentInterval(minutes) {
    var start = new Date(Date.now() + clockOffset);
    start.setSeconds(0, 0);
    return { start: start, end: new Date(start.getTime() + minutes * 60000) };
  }

  /** Конец занятого интервала при пересечении, иначе null. */
  function conflict(spotId, start, end) {
    for (var i = 0; i < cfg.busy.length; i++) {
      if (cfg.busy[i].spot_id !== spotId) continue;
      var ranges = cfg.busy[i].ranges;
      for (var j = 0; j < ranges.length; j++) {
        var from = new Date(ranges[j].start);
        var to = new Date(ranges[j].end);
        if (start < to && end > from) return to;
      }
    }
    return null;
  }

  function refresh() {
    var spot = findSpot(spotInput.value);
    var t = cfg.tariffs[tariff.value];

    if (!t) {
      sumService.textContent = 'Место не выбрано';
      sumStart.textContent = '—';
      sumEnd.textContent = '—';
      sumTotal.textContent = '0,00 ₽';
      return;
    }

    var interval = currentInterval(t.minutes);

    sumService.textContent = spot ? '№ ' + spot.number + ' · зона ' + spot.zone : 'Место не выбрано';
    sumStart.textContent = fmt(interval.start);
    sumEnd.textContent = fmt(interval.end);
    sumTotal.textContent = money(t.price);

    if (!spot) {
      spotId.value = '';
      var empty = spotInput.value.trim() === '';
      hint(empty ? DEFAULT_HINT : 'Место с таким номером не найдено в списке.', empty ? '' : 'error');
      return;
    }

    spotId.value = spot.id;

    var busyUntil = conflict(spot.id, interval.start, interval.end);
    if (busyUntil) {
      hint('Место № ' + spot.number + ' занято до ' + fmt(busyUntil) + '.', 'error');
    } else {
      hint('Место № ' + spot.number + ' свободно на выбранный период.', 'ok');
    }
  }

  if (plate) {
    plate.addEventListener('input', function () {
      var cleaned = plate.value.toUpperCase().replace(/[^A-ZА-Я0-9]/g, '');
      if (cleaned !== plate.value) plate.value = cleaned;
      plate.classList.remove('field__input--invalid');
    });
  }

  spotInput.addEventListener('input', refresh);
  tariff.addEventListener('change', refresh);

  form.addEventListener('submit', function (event) {
    var spot = findSpot(spotInput.value);

    if (!spot) {
      event.preventDefault();
      hint('Укажите номер парковочного места из списка.', 'error');
      spotInput.focus();
      return;
    }

    var t = cfg.tariffs[tariff.value];
    if (t) {
      var interval = currentInterval(t.minutes);
      if (conflict(spot.id, interval.start, interval.end)) {
        event.preventDefault();
        hint('Место № ' + spot.number + ' уже занято на это время.', 'error');
        return;
      }
    }

    if (!plate.value.trim()) {
      event.preventDefault();
      plate.classList.add('field__input--invalid');
      plate.focus();
      return;
    }
  });

  refresh();
})();
