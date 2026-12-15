/* ============================================================
   Данные жилого комплекса «КОДРЫ»
   ------------------------------------------------------------
   Всё, что меняется на сайте, собрано здесь.

   Дома: 4 штуки, в каждом 50 квартир (10 этажей × 5 квартир).
   freeFlats — список СВОБОДНЫХ квартир дома:
     number — номер квартиры (1–50),
     rooms  — количество комнат,
     area   — площадь в м².
   Этаж считается автоматически: ceil(number / 5).
   Цена считается как площадь × pricePerM2 дома.

   Чтобы квартира перестала быть свободной — удалите её строку.
   Чтобы добавить — допишите объект в нужный freeFlats.
   ============================================================ */

'use strict';

const COMPLEX = {
  name: 'ЖК «КОДРЫ»',
  totalApartments: 200,
  currency: '€',
  contacts: {
    phone: '+373 60 123-456',
    phoneHref: '+37360123456',
    email: 'sales@kodry.md',
    address: 'г. Кишинёв, ул. Кодрянская, 1',
    hours: 'Ежедневно, 09:00–19:00',
    whatsapp: 'https://wa.me/37360123456',
    telegram: 'https://t.me/kodry_estate'
  },
  houses: [
    {
      id: 1,
      name: 'Липа',
      letter: 'Литер 1',
      floors: 10,
      apartmentsPerFloor: 5,
      apartments: 50,
      pricePerM2: 1150,
      freeFlats: [
        { number: 3, rooms: 1, area: 36.2 },
        { number: 7, rooms: 2, area: 54.8 },
        { number: 12, rooms: 2, area: 58.1 },
        { number: 18, rooms: 1, area: 39.4 },
        { number: 21, rooms: 3, area: 74.2 },
        { number: 25, rooms: 2, area: 56.3 },
        { number: 29, rooms: 1, area: 34.8 },
        { number: 32, rooms: 3, area: 81.6 },
        { number: 36, rooms: 2, area: 60.2 },
        { number: 38, rooms: 1, area: 41.2 },
        { number: 41, rooms: 3, area: 77.9 },
        { number: 44, rooms: 2, area: 55.1 },
        { number: 47, rooms: 3, area: 84.3 },
        { number: 50, rooms: 2, area: 62.7 }
      ]
    },
    {
      id: 2,
      name: 'Кедр',
      letter: 'Литер 2',
      floors: 10,
      apartmentsPerFloor: 5,
      apartments: 50,
      pricePerM2: 1120,
      freeFlats: [
        { number: 2, rooms: 1, area: 35.6 },
        { number: 6, rooms: 2, area: 53.2 },
        { number: 10, rooms: 2, area: 57.4 },
        { number: 14, rooms: 1, area: 38.9 },
        { number: 17, rooms: 3, area: 72.8 },
        { number: 23, rooms: 2, area: 55.9 },
        { number: 27, rooms: 1, area: 40.1 },
        { number: 31, rooms: 3, area: 79.4 },
        { number: 35, rooms: 2, area: 59.8 },
        { number: 42, rooms: 3, area: 83.1 },
        { number: 49, rooms: 2, area: 61.5 }
      ]
    },
    {
      id: 3,
      name: 'Сосна',
      letter: 'Литер 3',
      floors: 10,
      apartmentsPerFloor: 5,
      apartments: 50,
      pricePerM2: 1180,
      freeFlats: [
        { number: 1, rooms: 1, area: 34.2 },
        { number: 4, rooms: 2, area: 52.6 },
        { number: 8, rooms: 1, area: 37.4 },
        { number: 11, rooms: 2, area: 56.8 },
        { number: 13, rooms: 3, area: 73.5 },
        { number: 16, rooms: 1, area: 39.8 },
        { number: 19, rooms: 2, area: 54.4 },
        { number: 22, rooms: 3, area: 76.2 },
        { number: 24, rooms: 1, area: 36.9 },
        { number: 26, rooms: 2, area: 58.7 },
        { number: 28, rooms: 3, area: 80.9 },
        { number: 33, rooms: 2, area: 61.1 },
        { number: 37, rooms: 1, area: 41.6 },
        { number: 40, rooms: 3, area: 78.3 },
        { number: 43, rooms: 2, area: 57.2 },
        { number: 46, rooms: 3, area: 82.5 },
        { number: 48, rooms: 1, area: 38.3 }
      ]
    },
    {
      id: 4,
      name: 'Ясень',
      letter: 'Литер 4',
      floors: 10,
      apartmentsPerFloor: 5,
      apartments: 50,
      pricePerM2: 1250,
      freeFlats: [
        { number: 5, rooms: 2, area: 53.9 },
        { number: 9, rooms: 1, area: 35.1 },
        { number: 15, rooms: 2, area: 55.6 },
        { number: 20, rooms: 3, area: 71.4 },
        { number: 30, rooms: 2, area: 59.2 },
        { number: 34, rooms: 1, area: 40.7 },
        { number: 39, rooms: 3, area: 80.1 },
        { number: 45, rooms: 2, area: 62.3 },
        { number: 47, rooms: 3, area: 84.8 }
      ]
    }
  ]
};
