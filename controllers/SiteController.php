<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\ContactForm;
use app\models\LoginForm;
use yii\captcha\CaptchaAction;
use yii\filters\VerbFilter;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\ErrorAction;
use yii\web\Response;
use yii\helpers\Html;
use yii\helpers\Url;

class SiteController extends BaseController
{
    protected array $publicActions = ['index', 'login'];

    public function __construct(
        $id,
        $module,
        private readonly MailerInterface $mailer,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
                'transparent' => true,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return Response|string
     */
    public function actionIndex(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['/tasks/index']);
        }

        return $this->renderLanding(new LoginForm($this->security, ['scenario' => 'email']));
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->request->isAjax
                ? $this->asJson(['redirect' => Url::to(['/tasks/index'])])
                : $this->redirect(['/tasks/index']);
        }

        $model = new LoginForm($this->security, ['scenario' => 'email']);
        if ($this->request->isPost) {
            $model->load($this->request->post());
            if ($model->login()) {
                return $this->request->isAjax
                    ? $this->asJson(['redirect' => Url::to(['/tasks/index'])])
                    : $this->redirect(['/tasks/index']);
            }

            if ($this->request->isAjax) {
                $errors = [];
                foreach ($model->getErrors() as $attribute => $messages) {
                    $errors[Html::getInputId($model, $attribute)] = $messages;
                }
                return $this->asJson(['errors' => $errors]);
            }
        }

        $model->password = '';
        if (!is_string($model->username)) {
            $model->username = '';
        }
        return $this->renderLanding($model, true);
    }

    private function renderLanding(LoginForm $model, bool $openLogin = false): string
    {
        $this->layout = 'landing';
        return $this->render('landing', ['model' => $model, 'openLogin' => $openLogin]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact(): Response|string
    {
        $model = new ContactForm();

        $contact = $model->load($this->request->post()) && $model->contact(
            $this->mailer,
            Yii::$app->params['adminEmail'],
            Yii::$app->params['senderEmail'],
            Yii::$app->params['senderName'],
        );

        if ($contact) {
            Yii::$app->session->setFlash(
                'success',
                'Thank you for contacting us. We will respond to you as soon as possible.',
            );

            return $this->refresh();
        }

        return $this->render('contact', ['model' => $model]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }
}
