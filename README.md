# WB API Sync (этап 2)

Laravel-приложение загружает данные из тестового WB API и сохраняет их в MySQL.

Источник API: [cy322666/wb-api](https://github.com/cy322666/wb-api/blob/master/README.md)  
Postman: [app-api-test](https://www.postman.com/cy322666/workspace/app-api-test/overview)

## Быстрый старт

```bash
docker compose up -d
copy .env.example .env   # или используйте готовый .env
php artisan key:generate
php artisan migrate
php artisan wb:sync
```

Синхронизация одной сущности:

```bash
php artisan wb:sync sales
php artisan wb:sync orders --from=2024-01-01 --to=2025-12-31
```

## Доступ к MySQL

БД поднимается в Docker (`docker-compose.yml`).

| Параметр | Значение |
|----------|----------|
| Хост | `127.0.0.1` (локально) / IP сервера с Docker |
| Порт | `3307` |
| База | `wb_sync` |
| Пользователь | `wb_user` |
| Пароль | `wb_pass_2026` |
| Root-пароль | `wb_root_secret` |

Подключение:

```bash
mysql -h 127.0.0.1 -P 3307 -u wb_user -pwb_pass_2026 wb_sync
```

## Таблицы

| Таблица | Сущность API | Описание |
|---------|--------------|----------|
| `wb_sales` | GET `/api/sales` | Продажи |
| `wb_orders` | GET `/api/orders` | Заказы |
| `wb_incomes` | GET `/api/incomes` | Доходы |
| `wb_stocks` | GET `/api/stocks` | Склады (только текущий день) |
| `wb_sync_logs` | — | Журнал синхронизаций |

## Настройка API (.env)

| Переменная | Значение по умолчанию |
|------------|----------------------|
| `WB_API_BASE_URL` | `http://109.73.206.144:6969` |
| `WB_API_KEY` | ключ из задания |
| `WB_API_LIMIT` | `500` |
| `WB_SYNC_DATE_FROM` | `2020-01-01` |
| `WB_SYNC_DATE_TO` | сегодня (если пусто) |

## Git

```bash
git init
git add .
git commit -m "WB API sync to MySQL"
git remote add origin <your-repo-url>
git push -u origin main
```

## Примечания

- Склады: в API передаётся только `dateFrom` за текущий день — команда `wb:sync stocks` использует сегодняшнюю дату.
- Пагинация: параметры `page` и `limit` (до 500 записей на страницу).
- Повторный запуск безопасен: записи обновляются через `upsert` по уникальным ключам.
