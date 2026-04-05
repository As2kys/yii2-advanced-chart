<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Yii charts ' . date('H:i');
$this->registerCss('
    h4 { font-size: 1.4em; margin-bottom: 0; text-align: center; }
    #curve_chart { min-height: 480px; margin-top: -2em; }
    #curve_chart rect { fill:none!important }
    #curve_chart g g:last-child g:nth-child(odd) { display:none }
    form { text-align: center }
    form a { color: #900 }
    .help-block { color: #900; font-style: italic; }
    form:has(.has-error) #submit-button { pointer-events: none; opacity: 0.5; cursor: not-allowed; }
    form:has(.has-success) #submit-button { pointer-events: auto; opacity: 1; cursor: pointer; }
    .charts-list i { display:inline=bloc; float: right; margin: 0 4px 10px; }
    .charts-list p { margin-bottom: 0.4em; }
    .charts-list [data-redo] { color: #900; cursor: pointer; text-decoration: underline; }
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
            var data = google.visualization.arrayToDataTable([["Дата", "Баланс"], '
                . implode(', ', $balances_chart)
            . ']);

            var options = {
                title: "'.($chart ? $chart->srcfile.date(' (загружен d.m H:i)', $chart->created_at) : 'Баланс').'",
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
        <h4>Загрузите новый файл или выберите из уже обработанных:</h4>
        <div class="row">
            <div class="col-lg-9 col-chart">
                <div id="curve_chart"></div>
                <?php
                    $form = ActiveForm::begin([
                        'action' => Url::to(['site/upload']),
                        'enableAjaxValidation' => true,
                        'id' => 'upload-deals-file',
                        'method' => 'POST',
                        'options' => ['enctype' => 'multipart/form-data']
                    ]);

                    echo
                        Html::tag('p', $form->field($uploadForm, 'dealsFile')->fileInput(['class' => 'has-error'])),
                        Html::tag('p', Html::submitButton('Поехали', ['id' => 'submit-button', 'class' => 'btn btn-primary'])),
                        Html::a('или сделать QR-код?',
                            'https://github.com/As2kys/QR-links-test#user-content---------yii-2-qrcodest-shortlinks',
                            ['target' => '_blank']
                        );

                    ActiveForm::end()
                ?>
            </div>
            <div class="col-lg-3 charts-list">
                <p>Обработанные отчеты:</p>
                <?php
                    if (empty($charts)) {
                        echo '<p>здесь обязательно будет что-то. или нечто...</p>';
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
                    echo Html::tag('i', 'заново (migrate/redo)', ['data-redo' => Url::to(['site/refresh'])]);
                ?>
            </div>
        </div>
    </div>
</div>
<?php
    if (Yii::$app->session->hasFlash('success')):
        ?><div class="alert alert-success"><?= Yii::$app->session->getFlash('success') ?></div><?php
    endif;

    $this->registerJs('
        $(".charts-list [data-redo]").click(function(event) {
            if (confirm("Всё удалится, продолжить заново?")) {
                window.location.href = event.target.dataset.redo;
            }
        });
    ');
