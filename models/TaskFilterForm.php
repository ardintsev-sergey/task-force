<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;
use yii\db\ActiveQuery;

class TaskFilterForm extends Model
{
    public const PERIODS = [
        '' => 'За всё время',
        1 => '1 час',
        12 => '12 часов',
        24 => '24 часа',
    ];

    /** @var string[] */
    public array $categoryIds = [];
    public bool $withoutPerformer = false;
    public string $period = '';

    public function loadFilters(array $params): void
    {
        $filters = $params[$this->formName()] ?? [];
        $categoryIds = $filters['categoryIds'] ?? [];
        $period = $filters['period'] ?? '';

        $this->categoryIds = array_filter(
            (array) $categoryIds,
            static fn ($id): bool => is_string($id) && ctype_digit($id)
        );
        $this->withoutPerformer = ($filters['withoutPerformer'] ?? '') === '1';
        $this->period = is_string($period) && isset(self::PERIODS[$period]) ? $period : '';
    }

    public function applyTo(ActiveQuery $query): void
    {
        $query->andFilterWhere(['category_id' => $this->categoryIds]);

        if ($this->withoutPerformer) {
            $query->andWhere(['performer_id' => null]);
        }

        if ($this->period !== '') {
            $since = time() - (int) $this->period * 3600;
            $query->andWhere(['>=', 'created_at', gmdate('Y-m-d H:i:s', $since)]);
        }
    }
}
