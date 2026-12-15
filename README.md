# ЖК «КОДРЫ» — сайт-визитка

Одностраничный сайт жилого комплекса на чистом HTML, CSS и JavaScript. Без сборки,
базы данных и PHP: достаточно скопировать папку на Apache2.

## Состав

```
index.html        разметка и тексты
css/styles.css    стили, палитра, адаптив
js/data.js        дома, свободные квартиры, цены, контакты
js/app.js         карточки домов, счётчики, фильтры, форма
background.png    фон первого экрана
favicon.svg       иконка сайта
.htaccess         кодировка и кэш изображений (для Apache)
```

## Как посмотреть локально

Из папки проекта:

```
python -m http.server 8080
```

Откройте `http://localhost:8080/`. Без сервера тоже работает: можно открыть
`index.html` двойным щелчком, но шрифты Google в офлайне не загрузятся
(сработает системный запасной шрифт).

## Что и где править

### Тексты, телефон, адрес
`index.html` — заголовки, описания секций, контакты, ссылки на WhatsApp/Telegram.
Телефон и почта продублированы в `js/data.js` (`COMPLEX.contacts`) — оттуда их
берёт форма заявки.

### Свободные квартиры
`js/data.js`. В каждом доме есть массив `freeFlats`:

```js
{ number: 12, rooms: 2, area: 58.1 }
```

- `number` — номер квартиры от 1 до 50;
- `rooms` — количество комнат;
- `area` — площадь в м²;
- этаж считается автоматически: `ceil(number / 5)`;
- цена — `area × pricePerM2` (цена за м² задаётся у дома).

Удалили строку — квартира перестала быть свободной, счётчики и фильтры
пересчитаются сами. Чтобы добавить квартиру, допишите объект в нужный массив.

### Цены и валюта
`pricePerM2` у каждого дома и `currency` в начале `js/data.js` (сейчас евро).

### Цвета и шрифты
`css/styles.css`, блок `:root` в начале файла: `--green-800`, `--cream`, `--mint`
и т. д. Шрифты — Prata и Manrope через Google Fonts; при отсутствии интернета
используются системные.

### Фоновое фото
Замените `background.png`. Лучше горизонтальный кадр от 1600 px по ширине.
Позиция и затемнение настраиваются в `.hero` и `.hero::before`.

## Публикация на Apache2 (Linux)

1. Скопируйте файлы в каталог сайта:

```
sudo mkdir -p /var/www/kodry
sudo cp -r ./ /var/www/kodry/
```

2. Выставьте права:

```
sudo chown -R www-data:www-data /var/www/kodry
sudo find /var/www/kodry -type d -exec chmod 755 {} \;
sudo find /var/www/kodry -type f -exec chmod 644 {} \;
```

3. Создайте виртуальный хост `/etc/apache2/sites-available/kodry.conf`:

```apache
<VirtualHost *:80>
    ServerName kodry.example
    DocumentRoot /var/www/kodry

    <Directory /var/www/kodry>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/kodry-error.log
    CustomLog ${APACHE_LOG_DIR}/kodry-access.log combined
</VirtualHost>
```

4. Включите сайт и нужные модули:

```
sudo a2ensite kodry
sudo a2enmod expires headers
sudo systemctl reload apache2
```

5. Откройте `http://kodry.example/` (или IP сервера).

Если виртуальный хост не нужен, достаточно положить файлы в `/var/www/html/` —
сайт откроется по адресу сервера.

`AllowOverride All` нужен, чтобы работал `.htaccess` (кодировка UTF-8 и кэш
изображений). Если на сервере `AllowOverride None`, удалите `.htaccess`: сайт
продолжит работать, кодировку можно задать в конфиге Apache директивой
`AddDefaultCharset UTF-8`.

### Apache на Windows (XAMPP)
Скопируйте папку в `C:\xampp\htdocs\kodry` и откройте
`http://localhost/kodry/`.

## Форма заявки

Серверная часть не требуется: форма проверяет имя и телефон и открывает почтовый
клиент с готовым письмом на `sales@kodry.md`. Если нужна отправка прямо с сайта
(без почтовой программы), подключите обработчик — PHP-скрипт, Formspree, Getform
или собственный API. Точка интеграции — функция `bindForm` в `js/app.js`.

## Проверка

- 4 дома, по 50 квартир, 51 свободная квартира — счётчики на первом экране,
  в карточках домов и в фильтре совпадают с данными;
- фильтры по дому, комнатности, поиск по номеру, сортировка по площади и цене;
- кнопка «Записаться на просмотр» подставляет квартиру в форму и прокручивает
  к ней;
- адаптивная вёрстка: мобильная раскладка проверена на ширинах 390 и 590 px,
  для широких экранов предусмотрены 4 колонки домов и две колонки контактов;
- ошибок JavaScript в консоли нет.
