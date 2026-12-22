<?php

declare(strict_types=1);

namespace app\models;

final class AccountIdentity extends User
{
    public static function findIdentity($id): ?static
    {
        return parent::findIdentity($id) ?? self::fromAccount(UserAccount::findOne(['id' => $id]));
    }

    public static function findByUsername(string $username): ?static
    {
        $username = trim($username);
        if (!str_contains($username, '@')) {
            return parent::findByUsername($username);
        }

        return self::fromAccount(UserAccount::findOne(['email' => strtolower($username)]));
    }

    private static function fromAccount(?UserAccount $account): ?static
    {
        if ($account === null) {
            return null;
        }

        return new static([
            'id' => $account->id,
            'username' => $account->email,
            'passwordHash' => $account->password_hash,
            'authKey' => $account->auth_key,
            'isPerformer' => (bool) $account->is_performer,
        ]);
    }
}
