<?php

declare(strict_types=1);

namespace app\models;

use RuntimeException;
use Throwable;
use Yii;
use taskforce\logic\Task as TaskLogic;
use yii\base\Model;
use yii\helpers\FileHelper;

class TaskCreateForm extends Model
{
    public mixed $title = '';
    public mixed $description = '';
    public mixed $categoryId = '';
    public mixed $budget = '';
    public mixed $deadline = '';
    public mixed $files = [];

    public function rules(): array
    {
        return [
            [['title', 'description'], 'trim', 'skipOnArray' => true],
            [['title', 'description', 'categoryId'], 'required'],
            ['title', 'string', 'min' => 10, 'max' => 255],
            ['description', 'string', 'min' => 30],
            ['description', 'validateDescriptionSize'],
            ['categoryId', 'integer', 'min' => 1],
            ['categoryId', 'exist', 'targetClass' => Category::class, 'targetAttribute' => 'id'],
            ['budget', 'integer', 'min' => 1, 'max' => 4294967295],
            ['deadline', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true, 'min' => date('Y-m-d', strtotime('tomorrow')),
                'tooSmall' => 'Укажите дату в будущем.'],
            ['files', 'file', 'maxFiles' => 0, 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title' => 'Опишите суть работы',
            'description' => 'Подробности задания',
            'categoryId' => 'Категория',
            'budget' => 'Бюджет',
            'deadline' => 'Срок исполнения',
            'files' => 'Файлы',
        ];
    }

    public function validateDescriptionSize(string $attribute): void
    {
        if (strlen($this->description) > 65535) {
            $this->addError($attribute, 'Описание задания слишком длинное.');
        }
    }

    public function publish(int $customerId): ?Task
    {
        if (!$this->validate()) {
            return null;
        }

        $task = new Task();
        $task->title = $this->title;
        $task->description = $this->description;
        $task->category_id = (int) $this->categoryId;
        $task->customer_id = $customerId;
        $task->status = TaskLogic::STATUS_NEW;
        $task->created_at = gmdate('Y-m-d H:i:s');
        $task->budget = $this->budget === '' || $this->budget === null ? null : (int) $this->budget;
        $task->deadline_at = $this->deadline === '' || $this->deadline === null ? null : $this->deadline . ' 00:00:00';

        $paths = [];
        try {
            Task::getDb()->transaction(function () use ($task, &$paths): void {
                if (!$task->insert(false)) {
                    throw new RuntimeException('Could not insert task.');
                }

                foreach ($this->files as $upload) {
                    $directory = Yii::getAlias(TaskFile::STORAGE_DIRECTORY);
                    FileHelper::createDirectory($directory);
                    $token = Yii::$app->security->generateRandomString(32);
                    $path = $directory . DIRECTORY_SEPARATOR . $token;
                    $paths[] = $path;
                    if (!$upload->saveAs($path)) {
                        throw new RuntimeException('Could not save uploaded file.');
                    }

                    $file = new TaskFile();
                    $file->task_id = $task->id;
                    $file->name = mb_substr($upload->name, 0, 255);
                    $file->path = $token;
                    if (!$file->insert(false)) {
                        throw new RuntimeException('Could not insert task file.');
                    }
                }
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            Yii::error($exception, __METHOD__);
            $this->addError('files', 'Не удалось сохранить задание. Попробуйте ещё раз.');
            return null;
        }

        return $task;
    }
}
