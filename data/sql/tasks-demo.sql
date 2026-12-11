INSERT INTO `tasks` (`title`, `description`, `status`, `created_at`, `budget`, `category_id`, `city_id`)
SELECT 'Доставить документы', 'Забрать документы из офиса и доставить по указанному адресу.', 'new', UTC_TIMESTAMP() - INTERVAL 1 HOUR, 900, `categories`.`id`, `cities`.`id`
FROM `categories` CROSS JOIN `cities` WHERE `categories`.`name` = 'Курьерские услуги' AND `cities`.`name` = 'Абакан'
UNION ALL
SELECT 'Убраться в квартире', 'Нужна уборка двухкомнатной квартиры после ремонта.', 'new', UTC_TIMESTAMP() - INTERVAL 4 HOUR, 4700, `categories`.`id`, `cities`.`id`
FROM `categories` CROSS JOIN `cities` WHERE `categories`.`name` = 'Уборка' AND `cities`.`name` = 'Ярославль'
UNION ALL
SELECT 'Перевезти груз на новое место', 'Помочь с перевозкой мебели и коробок.', 'new', UTC_TIMESTAMP() - INTERVAL 1 DAY, 18750, `categories`.`id`, `cities`.`id`
FROM `categories` CROSS JOIN `cities` WHERE `categories`.`name` = 'Переезды' AND `cities`.`name` = 'Абаза'
UNION ALL
SELECT 'Настроить компьютер', 'Установить необходимые программы.', 'complete', UTC_TIMESTAMP() - INTERVAL 30 MINUTE, 1500, `categories`.`id`, `cities`.`id`
FROM `categories` CROSS JOIN `cities` WHERE `categories`.`name` = 'Компьютерная помощь' AND `cities`.`name` = 'Абакан';
