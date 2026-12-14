<?php

declare(strict_types=1);

use yii\db\Migration;

// phpcs:ignore Squiz.Classes.ValidClassName.NotPascalCase -- Yii uses the migration filename as the class name.
class m261214_000000_add_performer_id_to_tasks extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('tasks', 'performer_id', $this->integer()->unsigned()->null());
    }

    public function safeDown(): void
    {
        $this->dropColumn('tasks', 'performer_id');
    }
}
