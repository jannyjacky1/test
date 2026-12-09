# cart_test

Базовый проект Symfony 8.2, запускаемый в Docker.

## Состав

- `php` — PHP 8.5 FPM (расширения `pdo_mysql`, `intl`, `zip`, `opcache`);
- `nginx` — веб-сервер, отдаёт приложение на `http://localhost:8080`;
- `mysql` — MySQL 8.0, база `cart` на `localhost:3306`;
- `doctrine/orm` — ORM для работы с базой;
- `doctrine/doctrine-migrations-bundle` — миграции;
- `doctrine/doctrine-fixtures-bundle` — моковые данные;
- `symfony/maker-bundle` — генерация сущностей, миграций и фикстур.

Docker-файлы каждого контейнера лежат в `docker/<имя_контейнера>/`.

## Запуск

```bash
docker compose up -d --build
```

После запуска приложение доступно по адресу `http://localhost:8080`.

Параметры базы данных:

| Параметр | Значение |
| --- | --- |
| Хост | `mysql` (внутри сети Docker), `127.0.0.1:3306` (с хоста) |
| База | `cart` |
| Пользователь | `cart` |
| Пароль | `cart` |
| Root-пароль | `root` |

Строка подключения задана в `.env`:

```
DATABASE_URL="mysql://cart:cart@mysql:3306/cart?serverVersion=8.0&charset=utf8mb4"
```

## Работа с приложением

Выполнить консольную команду Symfony:

```bash
docker compose exec php php bin/console <команда>
```

Установить зависимости Composer:

```bash
docker compose exec php composer require <пакет>
```

Создать базу, выполнить миграции и загрузить моковые данные:

```bash
docker compose exec php php bin/console doctrine:database:create
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
docker compose exec php php bin/console doctrine:fixtures:load --no-interaction
```

Сгенерировать сущность и фикстуру:

```bash
docker compose exec php php bin/console make:entity Product
docker compose exec php php bin/console make:fixtures
```

## Авторизация по Bearer-токену

Запросы к путям `/api/*` требуют заголовок `Authorization: Bearer <токен>`.
Токен задается переменной окружения `API_BEARER_TOKEN`. В `.env` значение
пустое, поэтому для локальной работы его нужно указать в `.env.local`:

```
API_BEARER_TOKEN=секретный-токен
```

После изменения `.env.local` перезапуск контейнеров не нужен.

Проверить авторизацию можно на тестовом эндпоинте `/api/me`:

```bash
curl -H "Authorization: Bearer секретный-токен" http://localhost:8080/api/me
```

Эндпоинт возвращает идентификатор пользователя и его роли:

```json
{"user":"api","roles":["ROLE_API"]}
```

Без заголовка или с неверным токеном сервер отвечает `401 Unauthorized`.
Логика проверки токена находится в `src/Security/BearerTokenHandler.php`.

## Остановка

```bash
docker compose down
```

Удалить контейнеры вместе с данными базы:

```bash
docker compose down -v
```
