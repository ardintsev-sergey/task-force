<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property bool $is_performer
 * @property string $created_at
 */
class UserAccount extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'user_accounts';
    }
}
