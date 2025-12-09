<?php

namespace tests\_support;

use Yii;

trait DatabaseTrait {
    protected function resetDatabase(): void {
        $db = Yii::$app->db;

        foreach (['tbavisos_zumbificacao', 'tbsobreviventes_recursos', 'tbrecursos', 'tbsobreviventes'] as $table) {
            try {
                $db->createCommand()->dropTable($table)->execute();
            } catch (\Throwable $e) {
                // ignore if not exists
            }
        }

        $db->createCommand()->createTable('tbsobreviventes', [
            'id' => 'pk',
            'nome' => 'string NOT NULL',
            'sexo' => 'char(1) NOT NULL',
            'idade' => 'integer NOT NULL',
            'latitude' => 'double NOT NULL',
            'longitude' => 'double NOT NULL',
            'zumbi' => 'boolean DEFAULT 0',
        ])->execute();

        $db->createCommand()->createTable('tbrecursos', [
            'id' => 'pk',
            'descricao' => 'string NOT NULL',
            'pontos' => 'integer NOT NULL',
        ])->execute();

        $db->createCommand()->createTable('tbsobreviventes_recursos', [
            'id' => 'pk',
            'id_sobrevivente' => 'integer NOT NULL',
            'id_recurso' => 'integer NOT NULL',
            'quantidade' => 'integer DEFAULT 0',
        ])->execute();

        $db->createCommand()->createTable('tbavisos_zumbificacao', [
            'id' => 'pk',
            'id_sobrevivente' => 'integer NOT NULL',
            'id_informante' => 'integer NOT NULL',
            'created_at' => 'datetime',
        ])->execute();

        $this->seedBasicData();
    }

    protected function seedBasicData(): void {
        $db = Yii::$app->db;

        $db->createCommand()->batchInsert('tbrecursos', ['id', 'descricao', 'pontos'], [
            [1, 'Água', 4],
            [2, 'Comida', 3],
            [3, 'Remédio', 2],
            [4, 'Munição', 1],
        ])->execute();

        $db->createCommand()->batchInsert('tbsobreviventes', ['id', 'nome', 'sexo', 'idade', 'latitude', 'longitude', 'zumbi'], [
            [1, 'Ana', 'F', 28, -3.7, -38.5, 0],
            [2, 'Bruno', 'M', 31, -3.8, -38.6, 0],
            [3, 'Carlos', 'M', 40, -3.9, -38.7, 1],
        ])->execute();

        $db->createCommand()->batchInsert('tbsobreviventes_recursos', ['id_sobrevivente', 'id_recurso', 'quantidade'], [
            [1, 1, 5],
            [1, 2, 4],
            [1, 3, 2],
            [2, 1, 1],
            [2, 4, 10],
            [3, 2, 7],
        ])->execute();
    }
}
