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
            ['dealsFile', 'file', 'skipOnEmpty' => false, 'extensions' => ['html', 'zip']],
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
            // $this->imageFile->saveAs('uploads/' . $this->imageFile->baseName . '.' . $this->imageFile->extension);
            try {
                $this->dealsFile->saveAs(__DIR__.'uploads/' . $this->dealsFile->baseName . '33.' . $this->dealsFile->extension);
            } catch (\Exception $ex) {
                return $ex->getMessage();
            }
            return true;
        } else {
            return false;
        }
    }
}
