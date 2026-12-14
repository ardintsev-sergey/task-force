<?php

declare(strict_types=1);

use yii\db\Migration;

// phpcs:ignore Squiz.Classes.ValidClassName.NotPascalCase -- Yii uses the migration filename as the class name.
class m261214_010000_add_task_view_data extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('user_profiles', [
            'id' => $this->integer()->unsigned()->notNull(),
            'name' => $this->string()->notNull(),
            'about' => $this->text(),
            'avatar' => $this->string(),
            'city_id' => $this->integer()->unsigned(),
            'PRIMARY KEY (id)',
            'FOREIGN KEY (city_id) REFERENCES cities (id)',
        ]);
        // These profile IDs match the two demo identities in app\models\User.
        $this->batchInsert('user_profiles', ['id', 'name', 'about', 'avatar'], [
            [100, 'Астахов Павел', 'Помогаю с бытовым ремонтом и сборкой мебели.', 'man-glasses.png'],
            [101, 'Дмитриев Андрей', 'Выполняю поручения и доставляю документы по городу.', 'man-sweater.png'],
        ]);

        $this->addColumn('tasks', 'customer_id', $this->integer()->unsigned()->null());
        $this->addColumn('tasks', 'deadline_at', $this->dateTime()->null());
        $this->createIndex('idx_tasks_performer_status', 'tasks', ['performer_id', 'status']);

        $this->createTable('task_files', [
            'id' => $this->primaryKey(),
            'task_id' => $this->integer()->unsigned()->notNull(),
            'name' => $this->string()->notNull(),
            'path' => $this->string()->notNull(),
            'FOREIGN KEY (task_id) REFERENCES tasks (id) ON DELETE CASCADE',
        ]);
        $this->createIndex('idx_task_files_task', 'task_files', 'task_id');

        $this->createTable('task_responses', [
            'id' => $this->primaryKey(),
            'task_id' => $this->integer()->unsigned()->notNull(),
            'performer_id' => $this->integer()->unsigned()->notNull(),
            'message' => $this->text()->notNull(),
            'price' => $this->integer()->unsigned(),
            'created_at' => $this->dateTime()->notNull(),
            'FOREIGN KEY (task_id) REFERENCES tasks (id) ON DELETE CASCADE',
            'FOREIGN KEY (performer_id) REFERENCES user_profiles (id)',
        ]);
        $this->createIndex('idx_task_responses_task_created', 'task_responses', ['task_id', 'created_at', 'id']);
    }

    public function safeDown(): void
    {
        $this->dropTable('task_responses');
        $this->dropTable('task_files');
        $this->dropIndex('idx_tasks_performer_status', 'tasks');
        $this->dropColumn('tasks', 'deadline_at');
        $this->dropColumn('tasks', 'customer_id');
        $this->dropTable('user_profiles');
    }
}
