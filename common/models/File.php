<?php

namespace common\models;

use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;
use yii\web\UploadedFile;

/**
 * File model
 *
 * @property int $id
 * @property string $srcfile
 * @property string $checksum
 * @property string $content
 * @property int $created_at
 * @property int $updated_at
 */
class File extends ActiveRecord
{
    public $srcfile;

    /**
     * @var UploadedFile загружаемый файл
     */
    protected $uploadedFile = null;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%file}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['srcfile', 'checksum' /*, 'content' */], 'required',],
            ['checksum', 'unique'],
            /* [
                ['uploadFile'],
                'required',
                'when' => function () {
                    return $this->isNewRecord;
                }
            ],
            // [['uploadFile'], 'validateUploadFile'], /* */
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id]);
    }

    /**
     * Finds file by source file name
     *
     * @param string $srcfile
     * @return static|null
     */
    public static function findBySrcfile($srcfile)
    {
        return static::findOne(['srcfile' => $srcfile]);
    }

    /**
     * Finds file by checksum
     *
     * @param string $srcfile
     * @return static|null
     */
    public static function findByChecksum($checksum)
    {
        return self::findOne(['checksum' => $checksum]);
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'srcfile' => 'Имя файла',
            'checksum' => 'Контрольная сумма',
            'user_ip' => 'IP-адрес',
            'created_at' => 'Создано',
            'updated_at' => 'Изменено',
        ];
    }

    /**
     * Gets query for [[Link]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFile()
    {
        return $this->hasOne(File::class, ['id' => 'link_id']);
    }

    /**
     * Возвращает путь до папки с оригинальным изображением
     *
     * @return string
     */
    public function getOriginalDir()
    {
        exit(getcwd() . ' * ' . Yii::getAlias('@uploads'));
        return Yii::getAlias('@uploads/'); // . ltrim($this->path . '/', '/'));
    }

    public function afterSave($insert, $changedAttributes)
    { print_r($changedAttributes); exit();
        parent::afterSave($insert, $changedAttributes);
        if (/*$insert && */$this->uploadFile) {
            FileHelper::createDirectory($this->getOriginalDir(), 0777);
            $this->uploadFile->saveAs($this->getOriginalPath());
        }
    }
}
