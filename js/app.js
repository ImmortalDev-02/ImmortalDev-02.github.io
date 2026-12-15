/* ============================================================
   Логика лендинга ЖК «КОДРЫ»: дома, счётчики, фильтры, форма
   ============================================================ */

'use strict';

(function () {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

  const numberFmt = new Intl.NumberFormat('ru-RU');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  const state = { house: 'all', rooms: 0, query: '', sort: 'number' };
  const els = {};

  const ROOM_OPTIONS = [
    { value: 0, label: 'Все' },
    { value: 1, label: '1-комнатные' },
    { value: 2, label: '2-комнатные' },
    { value: 3, label: '3-комнатные' }
  ];

  /* Все свободные квартиры одним списком, с этажом и ценой */
  const ALL_FLATS = COMPLEX.houses.flatMap((house) =>
    house.freeFlats.map((flat) => ({
      number: flat.number,
      rooms: flat.rooms,
      area: flat.area,
      floor: Math.ceil(flat.number / house.apartmentsPerFloor),
      houseId: house.id,
      houseName: house.name,
      houseLetter: house.letter,
      price: flat.area * house.pricePerM2,
      pricePerM2: house.pricePerM2
    }))
  );

  /* ---------- Утилиты ---------- */

  function plural(n, forms) {
    const abs = Math.abs(n);
    const n10 = abs % 10;
    const n100 = abs % 100;
    if (n10 === 1 && n100 !== 11) return forms[0];
    if (n10 >= 2 && n10 <= 4 && (n100 < 10 || n100 >= 20)) return forms[1];
    return forms[2];
  }

  function formatArea(value) {
    return value.toFixed(1).replace('.', ',') + ' м²';
  }

  function money(value) {
    return numberFmt.format(Math.round(value / 100) * 100) + ' ' + COMPLEX.currency;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (ch) => {
      const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
      return map[ch];
    });
  }

  function scrollMode() {
    return reducedMotion.matches ? 'auto' : 'smooth';
  }

  function getHouse(id) {
    return COMPLEX.houses.find((house) => house.id === id);
  }

  /* ---------- Инициализация ---------- */

  function init() {
    cacheElements();
    buildHouseCards();
    buildTabs();
    buildRoomChips();
    bindEvents();
    bindHeader();
    bindActiveNav();
    revealOnScroll();

    els.totalFree.textContent = String(ALL_FLATS.length);
    render();
  }

  function cacheElements() {
    els.header = $('#siteHeader');
    els.nav = $('#primaryNav');
    els.burger = $('#burger');
    els.housesGrid = $('#housesGrid');
    els.houseTabs = $('#houseTabs');
    els.roomsFilter = $('#roomsFilter');
    els.search = $('#flatSearch');
    els.sort = $('#sortSelect');
    els.flatsGrid = $('#flatsGrid');
    els.flatsCount = $('#flatsCount');
    els.flatsEmpty = $('#flatsEmpty');
    els.reset = $('#resetFilters');
    els.totalFree = $('[data-total-free]');
    els.leadForm = $('#leadForm');
    els.leadName = $('#leadName');
    els.leadPhone = $('#leadPhone');
    els.leadFlat = $('#leadFlat');
    els.leadMessage = $('#leadMessage');
    els.formStatus = $('#formStatus');
  }

  /* ---------- Дома ---------- */

  function buildHouseCards() {
    const arrow =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16"/><path d="m14 6 6 6-6 6"/></svg>';

    els.housesGrid.innerHTML = COMPLEX.houses
      .map((house) => {
        const free = house.freeFlats.length;
        const percent = Math.round((free / house.apartments) * 100);
        const freeWord = plural(free, ['свободная', 'свободные', 'свободных']);
        const flatWord = plural(free, ['квартира', 'квартиры', 'квартир']);

        return `
          <button class="house-card" type="button" data-house="${house.id}"
            aria-label="Дом «${escapeHtml(house.name)}», ${free} ${freeWord} ${flatWord} из ${house.apartments}. Показать квартиры">
            <span class="house-top">
              <span>Дом ${String(house.id).padStart(2, '0')}</span>
              <span class="house-letter">${escapeHtml(house.letter)}</span>
            </span>
            <span class="house-name">«${escapeHtml(house.name)}»</span>
            <span class="house-meta">${house.floors} ${plural(house.floors, ['этаж', 'этажа', 'этажей'])} · ${house.apartments} квартир</span>
            <span class="house-free">
              <strong>${free}</strong>
              <span>${freeWord}<br>${flatWord}</span>
            </span>
            <span class="house-progress" aria-hidden="true"><i style="width:${percent}%"></i></span>
            <span class="house-foot">
              <span>Всего ${house.apartments} ${plural(house.apartments, ['квартира', 'квартиры', 'квартир'])}</span>
              <span class="house-cta">Квартиры ${arrow}</span>
            </span>
          </button>`;
      })
      .join('');
  }

  function updateHouseSelection() {
    $$('.house-card', els.housesGrid).forEach((card) => {
      card.classList.toggle('is-active', card.dataset.house === String(state.house));
    });
  }

  /* ---------- Вкладки домов ---------- */

  function buildTabs() {
    const items = [{ id: 'all', name: 'Все дома', count: ALL_FLATS.length }].concat(
      COMPLEX.houses.map((house) => ({
        id: house.id,
        name: `«${house.name}»`,
        count: house.freeFlats.length
      }))
    );

    els.houseTabs.innerHTML = items
      .map(
        (item) => `
          <button class="tab" type="button" role="tab" id="tab-${item.id}" data-house="${item.id}"
            aria-selected="false" aria-controls="flatsPanel" tabindex="-1">
            ${escapeHtml(item.name)} <span class="tab-count">${item.count}</span>
          </button>`
      )
      .join('');
  }

  function updateTabs() {
    $$('.tab', els.houseTabs).forEach((tab) => {
      const active = tab.dataset.house === String(state.house);
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
  }

  function selectHouse(id) {
    state.house = id;
    render();
  }

  /* ---------- Фильтр по комнатам ---------- */

  function buildRoomChips() {
    els.roomsFilter.innerHTML = ROOM_OPTIONS.map(
      (option) =>
        `<button class="chip" type="button" data-rooms="${option.value}" aria-pressed="false">${option.label}</button>`
    ).join('');
  }

  function updateRoomChips() {
    $$('.chip', els.roomsFilter).forEach((chip) => {
      chip.setAttribute('aria-pressed', String(Number(chip.dataset.rooms) === state.rooms));
    });
  }

  /* ---------- Список квартир ---------- */

  function applyFilters(base) {
    let list = base;

    if (state.rooms) {
      list = list.filter((flat) => flat.rooms === state.rooms);
    }

    const query = state.query.trim();
    if (query) {
      list = list.filter((flat) => String(flat.number).includes(query));
    }

    const sorters = {
      number: (a, b) => a.houseId - b.houseId || a.number - b.number,
      'area-asc': (a, b) => a.area - b.area,
      'area-desc': (a, b) => b.area - a.area,
      'price-asc': (a, b) => a.price - b.price,
      'price-desc': (a, b) => b.price - a.price
    };

    return list.slice().sort(sorters[state.sort] || sorters.number);
  }

  function render() {
    const base =
      state.house === 'all'
        ? ALL_FLATS
        : ALL_FLATS.filter((flat) => flat.houseId === state.house);

    const list = applyFilters(base);

    renderCards(list);
    renderCount(base, list);
    updateTabs();
    updateRoomChips();
    updateHouseSelection();
    updateReset();
  }

  function renderCards(list) {
    els.flatsGrid.innerHTML = list.map(flatCard).join('');
    els.flatsGrid.hidden = list.length === 0;
    els.flatsEmpty.hidden = list.length !== 0;
  }

  function flatCard(flat) {
    return `
      <article class="flat-card">
        <div class="flat-top">
          <span class="flat-house">Дом «${escapeHtml(flat.houseName)}» · ${escapeHtml(flat.houseLetter)}</span>
          <span class="flat-badge">свободна</span>
        </div>
        <span class="flat-label">Квартира</span>
        <span class="flat-number">№ ${flat.number}</span>
        <dl class="flat-specs">
          <div><dt>Комнаты</dt><dd>${flat.rooms}</dd></div>
          <div><dt>Этаж</dt><dd>${flat.floor}</dd></div>
          <div><dt>Площадь</dt><dd>${formatArea(flat.area)}</dd></div>
        </dl>
        <div class="flat-price">
          <strong>${money(flat.price)}</strong>
          <span>${numberFmt.format(flat.pricePerM2)} ${COMPLEX.currency} / м²</span>
        </div>
        <button class="flat-btn" type="button" data-book="${flat.houseId}:${flat.number}"
          aria-label="Записаться на просмотр: дом «${escapeHtml(flat.houseName)}», квартира № ${flat.number}">
          Записаться на просмотр
        </button>
      </article>`;
  }

  function renderCount(base, list) {
    const filtered = state.rooms !== 0 || state.query.trim() !== '';
    const total = base.length;
    const housePart =
      state.house === 'all'
        ? 'во всех домах'
        : `в доме «${escapeHtml(getHouse(state.house).name)}»`;

    if (!filtered) {
      els.flatsCount.innerHTML = `<strong>${total}</strong> ${plural(total, [
        'квартира свободна',
        'квартиры свободно',
        'квартир свободно'
      ])} ${housePart}`;
    } else {
      els.flatsCount.innerHTML = `Найдено <strong>${list.length}</strong> из ${total} ${plural(total, [
        'свободной квартиры',
        'свободных квартир',
        'свободных квартир'
      ])} ${housePart}`;
    }
  }

  function updateReset() {
    const isDefault =
      state.house === 'all' &&
      state.rooms === 0 &&
      state.query.trim() === '' &&
      state.sort === 'number';
    els.reset.hidden = isDefault;
  }

  function resetFilters() {
    state.house = 'all';
    state.rooms = 0;
    state.query = '';
    state.sort = 'number';
    els.search.value = '';
    els.sort.value = 'number';
    render();
  }

  /* ---------- События ---------- */

  function bindEvents() {
    els.housesGrid.addEventListener('click', (event) => {
      const card = event.target.closest('.house-card');
      if (!card) return;

      state.house = Number(card.dataset.house);
      render();
      $('#flats').scrollIntoView({ behavior: scrollMode(), block: 'start' });

      window.setTimeout(() => {
        const activeTab = $(`.tab[data-house="${state.house}"]`, els.houseTabs);
        if (activeTab) activeTab.focus({ preventScroll: true });
      }, 450);
    });

    els.houseTabs.addEventListener('click', (event) => {
      const tab = event.target.closest('.tab');
      if (!tab) return;
      selectHouse(tab.dataset.house === 'all' ? 'all' : Number(tab.dataset.house));
    });

    els.houseTabs.addEventListener('keydown', (event) => {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;

      const tabs = $$('.tab', els.houseTabs);
      const current = tabs.indexOf(document.activeElement);
      if (current === -1) return;

      event.preventDefault();

      let next = current;
      if (event.key === 'ArrowRight') next = (current + 1) % tabs.length;
      if (event.key === 'ArrowLeft') next = (current - 1 + tabs.length) % tabs.length;
      if (event.key === 'Home') next = 0;
      if (event.key === 'End') next = tabs.length - 1;

      const tab = tabs[next];
      selectHouse(tab.dataset.house === 'all' ? 'all' : Number(tab.dataset.house));
      tab.focus();
    });

    els.roomsFilter.addEventListener('click', (event) => {
      const chip = event.target.closest('.chip');
      if (!chip) return;
      state.rooms = Number(chip.dataset.rooms);
      render();
    });

    els.search.addEventListener('input', () => {
      state.query = els.search.value;
      render();
    });

    els.sort.addEventListener('change', () => {
      state.sort = els.sort.value;
      render();
    });

    els.reset.addEventListener('click', resetFilters);
    $$('[data-reset]').forEach((button) => button.addEventListener('click', resetFilters));

    els.flatsGrid.addEventListener('click', (event) => {
      const button = event.target.closest('[data-book]');
      if (!button) return;

      const [houseId, number] = button.dataset.book.split(':').map(Number);
      const flat = ALL_FLATS.find((item) => item.houseId === houseId && item.number === number);
      if (flat) fillForm(flat);
    });

    bindForm();
  }

  /* ---------- Форма заявки ---------- */

  function bindForm() {
    els.leadForm.addEventListener('submit', (event) => {
      event.preventDefault();
      clearFieldErrors();

      const name = els.leadName.value.trim();
      const phone = els.leadPhone.value.trim();
      const digits = phone.replace(/\D/g, '');
      let firstInvalid = null;

      if (name.length < 2) {
        markInvalid(els.leadName);
        firstInvalid = firstInvalid || els.leadName;
      }

      if (digits.length < 7 || digits.length > 15) {
        markInvalid(els.leadPhone);
        firstInvalid = firstInvalid || els.leadPhone;
      }

      if (firstInvalid) {
        els.formStatus.textContent = 'Заполните имя и телефон — и мы свяжемся с вами.';
        els.formStatus.classList.add('is-error');
        firstInvalid.focus();
        return;
      }

      const flat = els.leadFlat.value.trim();
      const message = els.leadMessage.value.trim();

      const lines = ['Заявка с сайта ЖК «КОДРЫ»', '', `Имя: ${name}`, `Телефон: ${phone}`];
      if (flat) lines.push(`Квартира: ${flat}`);
      if (message) lines.push(`Комментарий: ${message}`);
      lines.push('', `Отправлено: ${new Date().toLocaleString('ru-RU')}`);

      const subject = `Заявка с сайта — ${name}`;
      const href =
        `mailto:${COMPLEX.contacts.email}` +
        `?subject=${encodeURIComponent(subject)}` +
        `&body=${encodeURIComponent(lines.join('\n'))}`;

      window.location.href = href;

      els.formStatus.classList.remove('is-error');
      els.formStatus.textContent = `Открываем почтовый клиент. Если письмо не появилось — позвоните: ${COMPLEX.contacts.phone}.`;
    });

    [els.leadName, els.leadPhone].forEach((field) => {
      field.addEventListener('input', () => {
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
        els.formStatus.textContent = '';
        els.formStatus.classList.remove('is-error');
      });
    });
  }

  function fillForm(flat) {
    els.leadFlat.value = `Дом «${flat.houseName}», квартира № ${flat.number} (${flat.rooms} комн., ${formatArea(
      flat.area
    )})`;

    const field = els.leadFlat.closest('.field');
    if (field) {
      field.classList.remove('field-flash');
      void field.offsetWidth;
      field.classList.add('field-flash');
      window.setTimeout(() => field.classList.remove('field-flash'), 1400);
    }

    $('#contacts').scrollIntoView({ behavior: scrollMode(), block: 'start' });

    window.setTimeout(() => {
      const target = els.leadName.value.trim() ? els.leadPhone : els.leadName;
      target.focus({ preventScroll: true });
    }, 500);
  }

  function markInvalid(field) {
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
  }

  function clearFieldErrors() {
    $$('.is-invalid', els.leadForm).forEach((field) => {
      field.classList.remove('is-invalid');
      field.removeAttribute('aria-invalid');
    });
    els.formStatus.classList.remove('is-error');
  }

  /* ---------- Шапка и меню ---------- */

  function bindHeader() {
    const onScroll = () => {
      els.header.classList.toggle('is-scrolled', window.scrollY > 24);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    const closeMenu = () => {
      els.nav.classList.remove('is-open');
      els.burger.setAttribute('aria-expanded', 'false');
      els.burger.setAttribute('aria-label', 'Открыть меню');
    };

    els.burger.addEventListener('click', () => {
      const opened = els.nav.classList.toggle('is-open');
      els.burger.setAttribute('aria-expanded', String(opened));
      els.burger.setAttribute('aria-label', opened ? 'Закрыть меню' : 'Открыть меню');
    });

    els.nav.addEventListener('click', (event) => {
      if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('click', (event) => {
      if (!els.nav.classList.contains('is-open')) return;
      if (els.nav.contains(event.target) || els.burger.contains(event.target)) return;
      closeMenu();
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 960) closeMenu();
    });
  }

  function bindActiveNav() {
    if (!('IntersectionObserver' in window)) return;

    const links = new Map(
      $$('.nav-link').map((link) => [link.getAttribute('href').slice(1), link])
    );
    const sections = $$('main section[id]').filter((section) => links.has(section.id));
    if (!sections.length) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          links.forEach((link) => link.classList.remove('is-current'));
          const link = links.get(entry.target.id);
          if (link) link.classList.add('is-current');
        });
      },
      { rootMargin: '-42% 0px -52% 0px', threshold: 0 }
    );

    sections.forEach((section) => observer.observe(section));
  }

  /* ---------- Появление блоков ---------- */

  function revealOnScroll() {
    const items = $$('.reveal');

    if (!('IntersectionObserver' in window) || reducedMotion.matches) {
      items.forEach((item) => item.classList.add('is-visible'));
      return;
    }

    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
    );

    items.forEach((item) => observer.observe(item));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
