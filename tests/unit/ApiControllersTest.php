<?php

namespace tests\unit;

require_once __DIR__ . '/BaseDbTest.php';

use app\controllers\api\InformarZumbificacaoController;
use app\controllers\api\InventarioController;
use app\controllers\api\RelatorioGeralController;
use app\controllers\api\SobreviventeController;
use Yii;

class ApiControllersTest extends BaseDbTest {
    public function testCreateSobrevivente(): void {
        Yii::$app->request->setBodyParams([
            'nome' => 'Diana',
            'idade' => 22,
            'sexo' => 'F',
            'latitude' => -3.75,
            'longitude' => -38.55,
            'zumbi' => 0,
            'id_recurso' => [1, 2],
            'quantidade' => [3, 7],
        ]);

        $controller = new SobreviventeController('sobrevivente', Yii::$app);
        $controller->actionCreate();

        $this->assertEquals(201, Yii::$app->response->statusCode);
        $this->assertNotNull((new \yii\db\Query())->from('tbsobreviventes')->where(['nome' => 'Diana'])->scalar());
    }

    public function testUpdateBloqueiaZumbi(): void {
        $controller = new SobreviventeController('sobrevivente', Yii::$app);
        Yii::$app->request->setBodyParams(['latitude' => -3.1, 'longitude' => -38.1]);
        $controller->actionUpdate(3);

        $this->assertEquals(422, Yii::$app->response->statusCode);
        $this->assertStringContainsString('Zumbi', Yii::$app->response->data['status']);
    }

    public function testTrocaRecursos(): void {
        $controller = new InventarioController('inventario', Yii::$app);
        Yii::$app->request->setBodyParams([
            'id_sobrevivente' => [1, 2],
            'recursos_troca' => [
                [['id_recurso' => 1, 'quantidade' => 1]],
                [['id_recurso' => 4, 'quantidade' => 4]],
            ],
        ]);

        $controller->actionTroca();

        $this->assertEquals(200, Yii::$app->response->statusCode);
        $aguaAna = (int) (new \yii\db\Query())->select('quantidade')->from('tbsobreviventes_recursos')->where(['id_sobrevivente' => 1, 'id_recurso' => 1])->scalar();
        $this->assertEquals(4, $aguaAna);
    }

    public function testInformarZumbificacao(): void {
        $controller = new InformarZumbificacaoController('informar-zumbificacao', Yii::$app);
        Yii::$app->request->setBodyParams(['id_informante' => 1, 'id_sobrevivente' => 2]);
        $controller->actionCreate();
        $this->assertEquals(201, Yii::$app->response->statusCode);
    }

    public function testRelatorio(): void {
        $controller = new RelatorioGeralController('relatorio-geral', Yii::$app);
        $res = $controller->actionIndex();

        $this->assertArrayHasKey('disponibilidade_recursos', $res);
        $this->assertArrayHasKey('balanco_infectados', $res);
    }
}
