# task-force

## Фикстуры

Команда `php test_import.php` читает оба CSV из каталога `data/csv` и создаёт
`data/sql/cities.sql` и `data/sql/categories.sql`. В запущенном окружении Docker
ту же команду можно выполнить через `docker compose exec php php test_import.php`.

Для первой загрузки в пустую базу MySQL выполните `taskforce.sql`, затем оба
SQL-дампа. MySQL назначает идентификаторы при вставке. Выполняйте дампы один раз
на пустых таблицах, чтобы получить по одной записи на каждую строку CSV.
