<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%file}}`.
 */
class m260401_222828_create_file_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%file}}', [
            'id' => $this->primaryKey(),
            'srcfile' => $this->string(255)->notNull(),
            'checksum' => $this->string(63), // ->notNull(),
            'created_at' => $this->integer()->notNull(), // ->defaultExpression('now()'),
            'updated_at' => $this->integer(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%file}}');
    }
}
