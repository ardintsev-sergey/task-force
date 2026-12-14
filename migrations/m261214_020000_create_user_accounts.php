<?php

declare(strict_types=1);

use yii\db\Migration;
use yii\db\Query;

// phpcs:ignore Squiz.Classes.ValidClassName.NotPascalCase -- Yii uses the migration filename as the class name.
class m261214_020000_create_user_accounts extends Migration
{
    public function safeUp(): void
    {
        // Existing profile IDs are already used in task links and demo sessions.
        $lastProfileId = (int) (new Query())->from('user_profiles')->max('id', $this->db);
        $sqlite = $this->db->driverName === 'sqlite';
        $this->createTable('user_accounts', [
            'id' => $sqlite ? $this->primaryKey() : $this->primaryKey()->unsigned(),
            'email' => $this->string(254)->notNull()->unique(),
            'password_hash' => $this->string()->notNull(),
            'auth_key' => $this->string(32)->notNull(),
            'is_performer' => $this->boolean()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $sqlite ? null : 'AUTO_INCREMENT=' . ($lastProfileId + 1));

        if ($sqlite) {
            $this->insert('sqlite_sequence', ['name' => 'user_accounts', 'seq' => $lastProfileId]);
        }
    }

    public function safeDown(): void
    {
        $this->dropTable('user_accounts');
    }
}
