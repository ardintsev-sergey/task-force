<?php

declare(strict_types=1);

use yii\db\Migration;
use yii\db\Query;

// phpcs:ignore Squiz.Classes.ValidClassName.NotPascalCase -- Yii uses the migration filename as the class name.
class m261222_000000_add_task_workflow extends Migration
{
    public function safeUp(): void
    {
        $duplicates = (new Query())->select(['task_id', 'performer_id'])->from('task_responses')
            ->groupBy(['task_id', 'performer_id'])->having('COUNT(*) > 1')->exists($this->db);
        if ($duplicates) {
            throw new RuntimeException('Duplicate task responses exist. Resolve them before applying this migration.');
        }

        $this->addColumn('task_responses', 'status', $this->string(16)->notNull()->defaultValue('pending'));
        $this->createIndex('uq_task_responses_task_performer', 'task_responses', ['task_id', 'performer_id'], true);
        $this->addColumn('tasks', 'completion_comment', $this->text()->null());
        $this->addColumn('tasks', 'completion_rating', $this->smallInteger()->null());

        // Preserve the selected response for tasks assigned before this migration.
        $assignedTasks = (new Query())->select(['id', 'performer_id'])->from('tasks')
            ->where(['not', ['performer_id' => null]])->andWhere(['<>', 'status', 'new']);
        foreach ($assignedTasks->each(100, $this->db) as $task) {
            $this->update('task_responses', ['status' => 'accepted'], [
                'task_id' => $task['id'], 'performer_id' => $task['performer_id'],
            ]);
        }
    }

    public function safeDown(): void
    {
        $this->dropColumn('tasks', 'completion_rating');
        $this->dropColumn('tasks', 'completion_comment');
        $this->dropIndex('uq_task_responses_task_performer', 'task_responses');
        $this->dropColumn('task_responses', 'status');
    }
}
