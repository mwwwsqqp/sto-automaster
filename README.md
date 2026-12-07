# АвтоМайстер — каталог послуг СТО на Vue 3

Навчальний проєкт (КП № 2): каталог послуг станції технічного обслуговування (СТО) з реактивним кошиком і записом на візит.

**Тема:** СТО «АвтоМайстер» (діагностика, двигун і ТО, ходова, гальма, шини, електрика та клімат).

![Каталог послуг СТО](docs/screenshot.png)

## Архітектура

```
┌──────────────┐   fetch /api/*   ┌──────────────────┐   PDO   ┌──────────────┐
│ Vue 3 + Vite │ ───────────────▶ │ PHP 8 REST API   │ ──────▶ │ SQLite       │
│ (src/)       │ ◀─────────────── │ (backend/public) │         │ sto.sqlite   │
└──────────────┘      JSON        └──────────────────┘         └──────────────┘
```

Каталог послуг і записи на візит тепер живуть на бекенді, а не в статичному JSON.

## Як запустити

Потрібні Node.js 20+ і PHP 8.1+ з розширеннями `pdo_sqlite`, `sqlite3` та `mbstring` (MySQL/Apache не потрібні: використовується вбудований сервер PHP).

> **Windows:** у `php.ini` розкоментуйте `extension=pdo_sqlite`, `extension=sqlite3`, `extension=mbstring`
> (і `extension_dir = "ext"`). Перевірка: `php -m | findstr /i "sqlite mbstring"`.

```bash
npm install
npm run db:seed   # створює backend/data/sto.sqlite і заповнює його послугами
npm run api       # термінал 1: PHP API на http://127.0.0.1:8000
npm run dev       # термінал 2: фронтенд (Vite проксіює /api на PHP)
```

Сайт відкриється за адресою, яку покаже Vite (зазвичай http://localhost:5173).

Збірка для публікації: `npm run build` (для окремого хостингу API: `VITE_API_URL=https://хост/api npm run build`).

## REST API

| Метод | Маршрут | Опис |
| --- | --- | --- |
| GET | `/api/products` | Каталог. Необов'язкові параметри: `category`, `search`, `sort=asc\|desc` |
| GET | `/api/products/{id}` | Одна послуга (404, якщо немає) |
| GET | `/api/categories` | Список категорій |
| POST | `/api/orders` | Запис на візит. Тіло: `name, phone, car, date, time, comment, promo, items[{id, qty}]`. Сервер валідує дані й сам рахує суму та знижку за цінами з БД (201 / 422) |
| GET | `/api/health` | Перевірка стану |

Відповіді — JSON: `{ "data": …, "meta": … }` або `{ "error": …, "errors": {поле: повідомлення} }`.

### База даних (SQLite)

`categories` → `services` (1:N), `promo_codes`, `orders` → `order_items`. Схема — `backend/database/schema.sql`,
початкові дані — `backend/database/seed-data.json`, заповнення — `backend/database/seed.php`
(повторний запуск перестворює базу). Запити виконуються через PDO з підготовленими виразами.

## Що реалізовано

| Вимога | Де в коді |
| --- | --- |
| Каталог із 14 послуг (назва, ціна, зображення, категорія), дані з PHP API (SQLite) через `fetch` | `backend/`, `loadProducts()` в `src/App.vue` |
| Фільтр за категорією і пошук за назвою через `computed` | `filteredProducts` в `src/App.vue` |
| Кошик: додати, змінити кількість (+ / −), видалити; лічильник у шапці і сума оновлюються одразу | `cart`, `cartItems`, `cartCount`, `cartTotal` в `src/App.vue` |
| Власні компоненти з props і emit | `ProductCard`, `CartItem`, `CheckoutForm`, `ProductImage` в `src/components/` |
| Кошик у `localStorage` (через `watch`) | `watch([cart, appliedPromo], …)` в `src/App.vue` |
| Окремі повідомлення для порожнього кошика і «нічого не знайдено» | блоки `.state` в `src/App.vue` |
| Адаптивна верстка | `src/style.css` (mobile-first, брейкпоінти 640 і 900 px) |

Додатково (за бажанням):

- запис на візит з перевіркою полів (ім'я, телефон, авто, дата не в минулому, час) — `CheckoutForm.vue`;
- сортування за ціною;
- промокоди `STO10` (−10%) і `NEW5` (−5%);
- плавні анімації списків (`TransitionGroup`), лічильники товарів у категоріях, бейджі «Хіт» / «Топ» / «Вигідно»; кількість можна змінювати (наприклад, балансування кількох коліс).

## Структура

```
backend/
  public/index.php     роутер REST API
  src/                 Database, ProductRepository, OrderService
  database/            schema.sql, seed.php, seed-data.json
  data/sto.sqlite      база (генерується, не в git)
public/
  images/              зображення послуг (по одному файлу на послугу)
src/
  App.vue              стан, computed, watch, розмітка сторінки
  utils.js             formatPrice, pluralize, MAX_QTY
  style.css            стилі
  components/
    ProductCard.vue    картка послуги (props: product, inCart; emit: add)
    CartItem.vue       рядок кошика (props: item; emit: increase, decrease, remove)
    CheckoutForm.vue   форма запису на візит (props: total; emit: submit)
    ProductImage.vue   зображення з можливістю запасного варіанта
```

## Зображення

Для кожної послуги в `public/images/` є своя SVG-ілюстрація, а ім'я файлу збігається з назвою послуги
(наприклад, `oil-change.svg`, `timing-belt.svg`). Шлях до зображення зберігається в полі `image`
у `public/products.json`.

Щоб замінити ілюстрацію на реальне фото, покладіть файл у `public/images/` і змініть поле `image`,
наприклад: `"image": "images/oil-change.jpg"`. Необов'язкове поле `fallback` задає запасне
зображення на випадок, якщо фото не завантажилось.

## Публікація

Фронтенд збирається в GitHub Pages через `.github/workflows/deploy.yml`, але Pages не виконує PHP.
Бекенд потрібно розгорнути окремо на PHP-хостингу (`backend/public` як корінь сайту, права на запис у `backend/data/`,
виконати `php backend/database/seed.php`), після чого в **Settings → Secrets and variables → Actions → Variables**
створити змінну `API_URL` з адресою API (наприклад, `https://example.com/api`). За потреби обмежте CORS змінною
середовища `STO_CORS_ORIGIN`.

## Технології

Фронтенд: Vue 3 (Composition API, `<script setup>`), Vite, чистий CSS. Бекенд: PHP 8 (без фреймворків), PDO, SQLite.
