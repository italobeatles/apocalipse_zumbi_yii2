<?php

use tests\_support\DatabaseTrait;
use Yii;

class ApiControllersTest extends \Codeception\Test\Unit
{
    use DatabaseTrait;

    protected function _before(): void
    {
        $this->resetDatabase();
    }

    public function testListSobreviventes(): void
    {
        $result = Yii::$app->runAction('api/sobrevivente/index');
        $this->assertCount(3, $result);
    }

    public function testInventarioIndex(): void
    {
        $result = Yii::$app->runAction('api/inventario/index');
        $this->assertNotEmpty($result);
    }

    public function testRelatorioGeral(): void
    {
        $result = Yii::$app->runAction('api/relatorio-geral/index');
        $this->assertArrayHasKey('balanco_infectados', $result);
        $this->assertArrayHasKey('disponibilidade_recursos', $result);
    }
}
