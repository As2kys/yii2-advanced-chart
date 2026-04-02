<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%chart}}`.
 */
class m260401_223051_create_chart_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%chart}}', [
            'id' => $this->primaryKey(),
            'file_id' => $this->integer(),
            'srcfile' => $this->string(127),
            'balances' => $this->text()->notNull(),
            'created_at' => $this->integer()->notNull(), // ->defaultExpression('now()'),
            'updated_at' => $this->integer(),
        ]);

        $this->addForeignKey(
            'fk-chart-file_id',
            '{{%chart}}',
            'file_id',
            'file',
            'id',
            'RESTRICT'
        );

        // insert
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%chart}}');
    }
}
