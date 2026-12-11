# task-force

## Фикстуры

Команда `php test_import.php` читает оба CSV из каталога `data/csv` и создаёт
`data/sql/cities.sql` и `data/sql/categories.sql`. В запущенном окружении Docker
ту же команду можно выполнить через `docker compose exec php php test_import.php`.

Для первой загрузки в пустую базу MySQL выполните `taskforce.sql`, затем оба
SQL-дампа. MySQL назначает идентификаторы при вставке. Выполняйте дампы один раз
на пустых таблицах, чтобы получить по одной записи на каждую строку CSV.

## Веб-приложение

Yii 2 использует публичный каталог `web/`. Для запуска существующей связки
Nginx и PHP-FPM используйте `docker compose -f compose.yaml up -d`.
Виртуальный хост: `task-force.test`. После изменения автозагрузки выполните
`docker compose -f compose.yaml exec php composer dump-autoload`.

## Страница заданий

После создания таблиц `cities` и `categories` из `taskforce.sql` импортируйте
`data/sql/tasks.sql` в ту же базу MySQL. Для создания таблицы требуется
учётная запись с правом `CREATE`.

Для проверки на пустой базе импортируйте `data/sql/cities.sql` и
`data/sql/categories.sql`, если соответствующие таблицы ещё не заполнены.
Затем импортируйте `data/sql/tasks-demo.sql` один раз. В нём три новых задания
и одно выполненное, которое не должно отображаться в списке.

Страница доступна по адресу `http://task-force.test/index.php?r=tasks`.

Проверку маршрута, сортировки и статусов можно выполнить независимо от MySQL
на временной SQLite-базе (необходимо расширение `pdo_sqlite`):

```bash
php tests/tasks-page-smoke.php
```

