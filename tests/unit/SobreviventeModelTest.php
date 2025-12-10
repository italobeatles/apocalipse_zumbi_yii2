<?php

use app\models\Sobrevivente;
use tests\_support\DatabaseTrait;
use Yii;

class SobreviventeModelTest extends \Codeception\Test\Unit
{
    use DatabaseTrait;

    protected function _before(): void
    {
        $this->resetDatabase();
    }

    public function testCanPersistSobrevivente(): void
    {
        $model = new Sobrevivente([
            'nome' => 'Dora',
            'sexo' => 'F',
            'idade' => 25,
            'latitude' => -3.7,
            'longitude' => -38.5,
            'zumbi' => 0,
        ]);

        $this->assertTrue($model->save(), 'Should save survivor');
        $this->assertNotNull($model->id);

        $found = Sobrevivente::findOne($model->id);
        $this->assertEquals('Dora', $found->nome);
    }

    public function testValidationFailsForInvalidSexo(): void
    {
        $model = new Sobrevivente([
            'nome' => 'Teste',
            'sexo' => 'X',
            'idade' => 20,
            'latitude' => 0,
            'longitude' => 0,
            'zumbi' => 0,
        ]);

        $this->assertFalse($model->validate(), 'Validation should fail for sexo fora do range');
    }
}
