<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Yii charts ' . date('H:i');
$this->registerCss('
    #curve_chart { min-height: 400px }
    #curve_chart g g:last-child g:nth-child(odd) { display:none }
    form { text-align: center }
    form a { color: #900 }
    .help-block { color: #900; font-style: italic; }
    form:has(.has-error) #submit-button { pointer-events: none; opacity: 0.5; cursor: not-allowed; }
    form:has(.has-success) #submit-button { pointer-events: auto; opacity: 1; cursor: not-allowed; }
    .charts-list i { display:inline=bloc; float: right; margin: 0 4px 10px; }
');

$balances_chart = [];
foreach ($balances as $b => $balance) {
    $balances_chart[] = "['{$b}', {$balance}]";
}

if (empty($balances)) {
    $this->registerCss('#curve_chart { display:none }');
}
else {
    $this->registerJsFile('https://www.gstatic.com/charts/loader.js');
    $this->registerJs('
        google.charts.load("current", {"packages":["corechart"]});
        google.charts.setOnLoadCallback(drawChart);

        function drawChart() {
            var data = google.visualization.arrayToDataTable([["Day", "Баланс"], '
                . implode(', ', $balances_chart)
            . ']);

            var options = {
                title: "Баланс",
                curveType: "function",
                legend: { position: "bottom" },
                tooltip: { isHtml: true },
            };

            var chart = new google.visualization.LineChart(document.getElementById("curve_chart"));
            chart.draw(data, options);
        }
    ');
}
?>
<div class="site-index">
    <div class="body-content">
        <?= 'get: ', count($_GET), ' ** files ', count($_FILES),  ' ** post: ', (count($_POST) ? print_r($_POST,true) : 'nopost') ?>
        <h4>Загрузите новый файл или выберите из уже обработанных:</h4>
        <div class="row">
            <div class="col-lg-8 col-chart">
                <div id="curve_chart"></div>
                <?php
                    $form = ActiveForm::begin([
                        'action' => Url::to(['site/upload']),
                        // 'enableAjaxValidation' => true,
                        // 'enableClientValidation' => true,
                        'id' => 'upload-balance',
                        'method' => 'POST',
                        'options' => ['enctype' => 'multipart/form-data']
                    ]);

                    echo
                        Html::tag('p', $form->field($uploadForm, 'dealsFile')->fileInput(['class' => 'has-error'])),
                        Html::tag('p', Html::submitButton('Поехали', ['id' => 'submit-button', 'class' => 'btn btn-primary'])),
                        Html::tag('i',
                            'toDo: или .gz/zip - с xls-файлом<br>'.
                            Html::a(
                                'или сделать QR-код',
                                'https://github.com/As2kys/QR-links-test#user-content---------yii-2-qrcodest-shortlinks',
                                ['target' => '_blank']
                            )
                        );

                    ActiveForm::end()
                ?>
            </div>
            <div class="col-lg-4 charts-list">
                <p>Уже обработанные:</p>
                <?php
                    if (empty($charts)) {
                        echo '<p>здесь будет что-то. или нечто...</p>';
                    }
                    else {
                        foreach ($charts as $chart) {
                            echo
                                Html::tag('p',
                                    Html::tag('i', date('d.m H:i', $chart->created_at)).
                                    Html::a(
                                        $chart->srcfile ?: ('chart #'.$chart->id),
                                        Url::to(['charts']).'/'.$chart->id,
                                        ['data-chart-id' => $chart->id]
                                    )
                                );
                        }
                    }
                ?>
            </div>
        </div>
    </div>
</div>
