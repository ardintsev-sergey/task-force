UPDATE `tasks`
SET `customer_id` = COALESCE(`customer_id`, 100),
    `deadline_at` = COALESCE(`deadline_at`, `created_at` + INTERVAL 2 DAY)
WHERE `title` = 'Доставить документы'
    AND `description` = 'Забрать документы из офиса и доставить по указанному адресу.';

INSERT INTO `task_responses` (`task_id`, `performer_id`, `message`, `price`, `created_at`)
SELECT `tasks`.`id`, 101, 'Могу забрать документы и доставить их сегодня.', 900, UTC_TIMESTAMP()
FROM `tasks`
WHERE `tasks`.`title` = 'Доставить документы'
    AND `tasks`.`description` = 'Забрать документы из офиса и доставить по указанному адресу.'
    AND NOT EXISTS (
        SELECT 1
        FROM `task_responses`
        WHERE `task_responses`.`task_id` = `tasks`.`id` AND `task_responses`.`performer_id` = 101
    );
