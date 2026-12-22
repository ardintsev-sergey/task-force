<?php

declare(strict_types=1);

namespace app\models;

use RuntimeException;
use taskforce\logic\Task as TaskLogic;
use yii\db\Expression;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class TaskWorkflow
{
    public function respond(int $taskId, User $user, TaskResponseForm $form): bool
    {
        return Task::getDb()->transaction(function () use ($taskId, $user, $form): bool {
            $task = $this->lockTask($taskId);
            $this->requireAction($task, $user, 'act_response');
            if (!$form->validate()) {
                return false;
            }

            $response = new TaskResponse();
            $response->task_id = $task->id;
            $response->performer_id = (int) $user->id;
            $response->message = $form->message ?? '';
            $response->price = (int) $form->price;
            $response->created_at = gmdate('Y-m-d H:i:s');
            $response->status = TaskResponse::STATUS_PENDING;
            if (!$response->insert(false)) {
                throw new RuntimeException('Could not save task response.');
            }
            return true;
        });
    }

    public function decide(int $taskId, int $responseId, User $user, bool $accept): void
    {
        Task::getDb()->transaction(function () use ($taskId, $responseId, $user, $accept): void {
            $task = $this->lockTask($taskId);
            $response = TaskResponse::findOne(['id' => $responseId, 'task_id' => $taskId]);
            if ($response === null) {
                throw new NotFoundHttpException('Отклик не найден.');
            }
            if (!$task->canDecideResponse($user, $response)) {
                throw new ForbiddenHttpException('Это действие с откликом недоступно.');
            }

            $response->status = $accept ? TaskResponse::STATUS_ACCEPTED : TaskResponse::STATUS_REJECTED;
            if (!$response->save(false)) {
                throw new RuntimeException('Could not update task response.');
            }
            if ($accept) {
                $task->performer_id = $response->performer_id;
                $task->status = TaskLogic::STATUS_IN_PROGRESS;
                if (!$task->save(false)) {
                    throw new RuntimeException('Could not assign task performer.');
                }
            }
        });
    }

    public function complete(int $taskId, User $user, TaskCompletionForm $form): bool
    {
        return Task::getDb()->transaction(function () use ($taskId, $user, $form): bool {
            $task = $this->lockTask($taskId);
            $this->requireAction($task, $user, 'act_complete');
            if (!$form->validate()) {
                return false;
            }
            $task->completion_comment = $form->comment;
            $task->completion_rating = (int) $form->rating;
            $this->transition($task, 'act_complete');
            return true;
        });
    }

    public function cancel(int $taskId, User $user): void
    {
        $this->finish($taskId, $user, 'act_cancel');
    }

    public function deny(int $taskId, User $user): void
    {
        $this->finish($taskId, $user, 'act_deny');
    }

    private function finish(int $taskId, User $user, string $action): void
    {
        Task::getDb()->transaction(function () use ($taskId, $user, $action): void {
            $task = $this->lockTask($taskId);
            $this->requireAction($task, $user, $action);
            $this->transition($task, $action);
        });
    }

    private function transition(Task $task, string $action): void
    {
        $task->status = $task->getLogic()->getNextStatus($action);
        if (!$task->save(false)) {
            throw new RuntimeException('Could not update task status.');
        }
    }

    private function requireAction(Task $task, User $user, string $action): void
    {
        if (!isset($task->availableActions($user)[$action])) {
            throw new ForbiddenHttpException('Действие недоступно для этого задания.');
        }
    }

    private function lockTask(int $id): Task
    {
        // Serialize decisions and status changes for the same task before reading its state.
        Task::updateAll(['status' => new Expression('[[status]]')], ['id' => $id]);
        $task = Task::findOne($id);
        if ($task === null) {
            throw new NotFoundHttpException('Задание не найдено.');
        }
        return $task;
    }
}
