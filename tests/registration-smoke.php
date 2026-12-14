<?php

declare(strict_types=1);

use app\models\AccountIdentity;
use app\models\LoginForm;
use app\models\UserAccount;
use app\models\UserProfile;
use yii\db\Connection;
use yii\web\Application;
use yii\web\Response;

require __DIR__ . '/_bootstrap.php';

$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/registration';

$config = require __DIR__ . '/../config/web.php';
$config['components']['db'] = ['class' => Connection::class, 'dsn' => 'sqlite::memory:'];
$config['components']['user']['enableSession'] = false;
$app = new Application($config);
$db = $app->db;
$db->createCommand('CREATE TABLE cities (id INTEGER PRIMARY KEY, name TEXT)')->execute();
$db->createCommand()->insert('cities', ['id' => 1, 'name' => 'Абакан'])->execute();
$db->createCommand('CREATE TABLE user_profiles (id INTEGER PRIMARY KEY, name TEXT, city_id INTEGER)')->execute();
$db->createCommand()->insert('user_profiles', ['id' => 101, 'name' => 'Демонстрационный профиль'])->execute();

require __DIR__ . '/../migrations/m261214_020000_create_user_accounts.php';
$migration = new m261214_020000_create_user_accounts(['db' => $db]);
if ($migration->up() === false) {
    throw new RuntimeException('Could not create the accounts table.');
}

$requestRegistration = static function (?array $data = null) use ($app): Response {
    $_SERVER['REQUEST_METHOD'] = $data === null ? 'GET' : 'POST';
    $app->request->setBodyParams($data === null ? [] : ['RegistrationForm' => $data]);
    $app->response->clear();

    return $app->handleRequest($app->request);
};

$response = $requestRegistration();
if (
    $response->statusCode !== 200
    || !str_contains($response->data, 'id="registration-form"')
    || !str_contains($response->data, 'action="/registration"')
    || !str_contains($response->data, 'name="_csrf"')
    || !str_contains($response->data, 'Абакан')
    || !str_contains($response->data, 'class="header-logo"')
    || str_contains($response->data, 'class="nav-wrapper"')
    || str_contains($response->data, 'class="user-block"')
) {
    throw new RuntimeException('The registration page did not render the guest form.');
}

$app->request->enableCsrfValidation = false;
$valid = [
    'name' => ' Новый исполнитель ',
    'email' => ' Example@Sample.invalid ',
    'cityId' => '1',
    'password' => 'Registration-password',
    'passwordRepeat' => 'Registration-password',
    'isPerformer' => '1',
];
$response = $requestRegistration([]);
if ($response->statusCode !== 200 || substr_count($response->data, 'has-error') < 5) {
    throw new RuntimeException('Required field errors were not displayed.');
}

$response = $requestRegistration(array_replace($valid, [
    'email' => 'wrong-address',
    'cityId' => '999',
    'passwordRepeat' => 'Different-password',
]));
if (
    $response->statusCode !== 200
    || !str_contains($response->data, 'Выберите город из списка.')
    || !str_contains($response->data, 'Пароли не совпадают.')
    || str_contains($response->data, 'Registration-password')
    || UserAccount::find()->exists()
) {
    throw new RuntimeException('Invalid registration was not handled safely.');
}

$response = $requestRegistration($valid);
$account = UserAccount::findOne(['email' => 'example@sample.invalid']);
$profile = $account === null ? null : UserProfile::findOne($account->id);
if (
    $response->statusCode !== 302
    || !str_ends_with($response->headers->get('Location'), '/')
    || $account === null
    || $account->id <= 101
    || $account->password_hash === $valid['password']
    || !password_verify($valid['password'], $account->password_hash)
    || !$account->is_performer
    || $profile?->name !== 'Новый исполнитель'
    || (int) $profile->city_id !== 1
    || !$app->user->isGuest
) {
    throw new RuntimeException('The account and profile were not saved or the redirect was wrong.');
}

$response = $requestRegistration(array_replace($valid, ['email' => 'EXAMPLE@SAMPLE.INVALID']));
if ($response->statusCode !== 200 || !str_contains($response->data, 'Этот email уже зарегистрирован.')) {
    throw new RuntimeException('The form accepted an already registered email.');
}

$response = $requestRegistration(array_replace($valid, [
    'email' => 'customer@sample.invalid',
    'isPerformer' => '0',
]));
$customer = UserAccount::findOne(['email' => 'customer@sample.invalid']);
if ($response->statusCode !== 302 || $customer === null || (bool) $customer->is_performer) {
    throw new RuntimeException('The unchecked performer flag was not saved.');
}

$login = Yii::createObject(LoginForm::class);
$login->username = 'EXAMPLE@SAMPLE.INVALID';
$login->password = $valid['password'];
if (!$login->login() || (int) $app->user->id !== $account->id) {
    throw new RuntimeException('The registered user could not log in with the saved credentials.');
}

$response = $requestRegistration(array_replace($valid, ['email' => 'third@sample.invalid']));
if ($response->statusCode !== 302 || UserAccount::find()->count() != 2 || AccountIdentity::findIdentity(100) === null) {
    throw new RuntimeException('The guest-only restriction or the demo identity did not work.');
}

echo "Registration smoke test passed.\n";
