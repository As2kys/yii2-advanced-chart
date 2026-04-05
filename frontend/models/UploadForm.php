<?php

namespace frontend\models;

use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

/**
 * Upload deals form
 */
class UploadForm extends Model
{
    public $dealsFile = null;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['dealsFile', 'required', 'message' => 'Пожалуйста, выберите файл'],
            ['dealsFile', 'file', 'skipOnEmpty' => false, 'extensions' => ['html']],
            ['dealsFile', 'file', 'maxSize' => 1024 * 1024, 'tooBig' => 'Размер файла не более 1Мб'],
        ];
    }

    /**
     * @return array customized attribute labels
     */
    public function attributeLabels()
    {
        return [
            'dealsFile' => 'Файл с данными',
        ];
    }

    public function upload()
    {
        if ($this->validate()) {
            $uploadsDir = dirname(dirname(__DIR__)).'/uploads';
            if (!is_dir($uploadsDir)) mkdir($uploadsDir);
            $this->dealsFile->saveAs(
                $uploadsDir . '/' . $this->dealsFile->baseName
                . date('.mdHis.') . $this->dealsFile->extension
            );
            return true;
        }
        else {
            return false;
        }
    }
}
