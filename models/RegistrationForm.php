<?php

declare(strict_types=1);

namespace app\models;

use RuntimeException;
use Yii;
use yii\base\Model;
use yii\db\IntegrityException;

class RegistrationForm extends Model
{
    private const EMAIL_TAKEN = 'Этот email уже зарегистрирован.';
    private const CITY_NOT_FOUND = 'Выберите город из списка.';

    public mixed $name = '';
    public mixed $email = '';
    public mixed $cityId = '';
    public mixed $password = '';
    public mixed $passwordRepeat = '';
    public mixed $isPerformer = '1';

    public function rules(): array
    {
        return [
            [['name', 'email'], 'trim', 'skipOnArray' => true],
            [['name', 'email', 'cityId', 'password', 'passwordRepeat'], 'required'],
            ['name', 'string', 'max' => 255],
            ['email', 'string', 'max' => 254],
            ['email', 'email'],
            ['email', 'filter', 'filter' => 'strtolower', 'skipOnError' => true],
            ['email', 'unique', 'targetClass' => UserAccount::class, 'message' => self::EMAIL_TAKEN],
            ['cityId', 'integer', 'min' => 1],
            [
                'cityId',
                'exist',
                'targetClass' => City::class,
                'targetAttribute' => 'id',
                'message' => self::CITY_NOT_FOUND,
            ],
            [['password', 'passwordRepeat'], 'string'],
            [
                'password',
                'match',
                'pattern' => '/\A[^\x00]{1,72}\z/',
                'message' => 'Пароль должен занимать до 72 байт и не содержать нулевой байт.',
            ],
            [
                'passwordRepeat',
                'compare',
                'compareAttribute' => 'password',
                'operator' => '===',
                'message' => 'Пароли не совпадают.',
            ],
            ['isPerformer', 'boolean', 'strict' => true],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Ваше имя',
            'email' => 'Email',
            'cityId' => 'Город',
            'password' => 'Пароль',
            'passwordRepeat' => 'Повтор пароля',
            'isPerformer' => 'Я собираюсь откликаться на заказы',
        ];
    }

    public function register(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $security = Yii::$app->security;
        $account = new UserAccount();
        $account->email = $this->email;
        $account->password_hash = $security->generatePasswordHash($this->password);
        $account->auth_key = $security->generateRandomString(32);
        $account->is_performer = $this->isPerformer === '1';
        $account->created_at = gmdate('Y-m-d H:i:s');

        $db = UserAccount::getDb();
        try {
            $db->transaction(function () use ($account, $db): void {
                if (!$account->insert(false)) {
                    throw new RuntimeException('Could not insert the new account.');
                }

                $db->createCommand()->insert(UserProfile::tableName(), [
                    'id' => $account->id,
                    'name' => $this->name,
                    'city_id' => (int) $this->cityId,
                ])->execute();
            });
        } catch (IntegrityException $exception) {
            if (UserAccount::find()->where(['email' => $this->email])->exists()) {
                $this->addError('email', self::EMAIL_TAKEN);
                return false;
            }

            if (!City::find()->where(['id' => (int) $this->cityId])->exists()) {
                $this->addError('cityId', self::CITY_NOT_FOUND);
                return false;
            }

            throw $exception;
        }

        return true;
    }
}
