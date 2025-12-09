<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class Recurso extends ActiveRecord {
    public static function tableName(): string {
        return 'tbrecursos';
    }

    public function rules(): array {
        return [
            [['descricao', 'pontos'], 'required'],
            [['pontos'], 'integer'],
            [['descricao'], 'string', 'max' => 255],
        ];
    }

    public function fields(): array {
        return ['id', 'descricao', 'pontos'];
    }

    public function retornarQuantidadePontos(int $id): int {
        return (int) static::find()->select('pontos')->where(['id' => $id])->scalar();
    }
}

