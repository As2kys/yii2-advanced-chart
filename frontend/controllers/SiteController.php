<?php

namespace frontend\controllers;

use common\models\File;
use common\models\Chart;
use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;
use Yii;
use yii\base\InvalidArgumentException;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;
use frontend\models\UploadForm;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'signup'],
                'rules' => [
                    [
                        'actions' => ['signup'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],                    
                    'upload' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
            'captcha' => [
                'class' => \yii\captcha\CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Balances upload.
     *
     * @return mixed
     */
    public function actionUpload()
    {
        $uploadForm = new UploadForm();
        
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

            $uploadForm->dealsFile = UploadedFile::getInstance($uploadForm, 'dealsFile');
            return $uploadForm->validate() //  may be realized throw $.ajax(formdata) not with form enableAjaxValidation...
                ? ['result' => 'success', 'dealsFile' => $uploadForm->dealsFile ?: 'but no file?']
                : ['result' => 'error'];
        }
        else try {
            $uploadForm->dealsFile = UploadedFile::getInstance($uploadForm, 'dealsFile');
            @copy($uploadForm->dealsFile->tempName, __DIR__.'/../../uploads/'.date('mdHis'));

            $dom = new \DOMDocument();
            $dom->loadHTML(file_get_contents($uploadForm->dealsFile->tempName));

            $trs = $dom->getElementsByTagName('tr');
            if (($trs_count = count($trs)) < ($_need = 15)) {
                Yii::$app->session->addFlash('error', "В таблице из файла слишком мало строк ({$trs_count}, а нужно хотя бы {$_need})");
                return $this->redirect(Url::to(Yii::$app->request->referrer ?: Yii::$app->homeUrl), 301);
            }
                       
            $balance = 0;
            foreach ($trs as $c => $tr) {
                $value = floatval(str_replace(' ', '', $tr->lastChild->textContent));
                if ($c == 3) {
                    $balance = $value;
                    if ($balance == 0) {
                        Yii::$app->session->setFlash('warning', 'Начальное значение определено как нулевое');
                    }
                }
                elseif (($c > 3) && (count($tr->getElementsByTagName('td')) > 2)) {
                    $balance += $value;
                    $date = str_replace(' ', '_', $tr->getElementsByTagName('td')[1]->textContent);
                    $balances["{$date}"] = $balance;
                }
            }

            $file = new File([
                'srcfile' => $uploadForm->dealsFile->name,
                'checksum' => hash_file('md5', $uploadForm->dealsFile->tempName),
                'created_at' => time(),
            ]);
            $file->save(); exit('file id: ' . print_r($file->getErrors(),1));

            $chart = new Chart([
                'file_id' => $file->id,
                'balances' => Json::encode($balances),
                'srcfile' => $uploadForm->dealsFile->name,
            ]);
            if ($file->id) $chart->file_id = $file->id;
            $chart->save();

            Yii::$app->session->setFlash('success', 'Файл успешно обработан');
            return $this->redirect(Url::to(['charts']).'/'.$chart->id, 301);
        }
        catch (\Exception $ex) {
            Yii::$app->session->addFlash('error', "Ошибка: " . $ex->getMessage());
            return $this->redirect(Url::to([Yii::$app->request->referrer, 'e' => time()]), 301);
        }
    }

    /**
     * Displays homepage.
     *
     * @return mixed
     */
    public function actionIndex($chart_id = null)
    {
        $balances = [];
        $chart = null;
        $uploadForm = new UploadForm();
        if (is_numeric($chart_id))
        {
            if ($chart = Chart::findOne(['id' => $chart_id])) {
                try {
                    $balances = Json::decode($chart->balances);
                } catch (\Exception $ex) { }
            }
            else throw new NotFoundHttpException("Not found");
        }

        return $this->render('index', [
            'balances' => $balances,
            'chart' => $chart,
            'charts' => Chart::find()->with('file')
                ->orderBy(['created_at' => SORT_DESC])
                ->limit(10)
                ->all(),
            'uploadForm' => $uploadForm,
        ]);
    }

    /**
     * Last links
     *
     * @return string
     */
    public function actionRefresh()
    {
        $appPath = dirname(dirname(__DIR__));
        exec("cd {$appPath} && php yii migrate/redo --interactive=0");
        return $this->redirect(Url::home(), 301);
    }

    /**
     * Logs in a user.
     *
     * @return mixed
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logs out the current user.
     *
     * @return mixed
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return mixed
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail(Yii::$app->params['adminEmail'])) {
                Yii::$app->session->setFlash('success', 'Thank you for contacting us. We will respond to you as soon as possible.');
            } else {
                Yii::$app->session->setFlash('error', 'There was an error sending your message.');
            }

            return $this->refresh();
        }

        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionAbout()
    {
        return $this->render('about');
    }

    /**
     * Signs user up.
     *
     * @return mixed
     */
    public function actionSignup()
    {
        $model = new SignupForm();
        if ($model->load(Yii::$app->request->post()) && $model->signup()) {
            Yii::$app->session->setFlash('success', 'Thank you for registration. Please check your inbox for verification email.');
            return $this->goHome();
        }

        return $this->render('signup', [
            'model' => $model,
        ]);
    }

    /**
     * Requests password reset.
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');

                return $this->goHome();
            }

            Yii::$app->session->setFlash('error', 'Sorry, we are unable to reset password for the provided email address.');
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPasswordForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'New password saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @throws BadRequestHttpException
     * @return yii\web\Response
     */
    public function actionVerifyEmail($token)
    {
        try {
            $model = new VerifyEmailForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }
        if ($model->verifyEmail()) {
            Yii::$app->session->setFlash('success', 'Your email has been confirmed!');
            return $this->goHome();
        }

        Yii::$app->session->setFlash('error', 'Sorry, we are unable to verify your account with provided token.');
        return $this->goHome();
    }

    /**
     * Resend verification email
     *
     * @return mixed
     */
    public function actionResendVerificationEmail()
    {
        $model = new ResendVerificationEmailForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');
                return $this->goHome();
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to resend verification email for the provided email address.');
        }

        return $this->render('resendVerificationEmail', [
            'model' => $model
        ]);
    }
}
