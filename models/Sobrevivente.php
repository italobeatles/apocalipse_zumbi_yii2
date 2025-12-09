<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\db\Transaction;

class Sobrevivente extends ActiveRecord {
    public static function tableName(): string {
        return 'tbsobreviventes';
    }

    public function rules(): array {
        return [
            [['nome', 'sexo', 'idade', 'latitude', 'longitude', 'zumbi'], 'required'],
            [['idade'], 'integer', 'min' => 0],
            [['latitude', 'longitude'], 'number'],
            [['zumbi'], 'boolean'],
            [['nome'], 'string', 'max' => 255],
            [['sexo'], 'in', 'range' => ['M', 'F', 'O']],
        ];
    }

    public function fields(): array {
        return [
            'id',
            'nome',
            'sexo',
            'idade',
            'latitude',
            'longitude',
            'zumbi' => fn() => (bool) $this->zumbi,
        ];
    }

    public function removerSobrevivente(int $id): bool {
        $db = static::getDb();
        return $db->transaction(function (Transaction $tx) use ($id, $db) {
            $db->createCommand()->delete('tbsobreviventes_recursos', ['id_sobrevivente' => $id])->execute();
            $deleted = $db->createCommand()->delete('tbsobreviventes', ['id' => $id])->execute();
            return $deleted > 0;
        });
    }

    public function informarContaminacao(int $idInformante, int $idSobrevivente): void {
        $db = static::getDb();
        $db->createCommand()->insert('tbavisos_zumbificacao', [
            'id_sobrevivente' => $idSobrevivente,
            'id_informante' => $idInformante,
            'created_at' => new Expression('CURRENT_TIMESTAMP'),
        ])->execute();

        $total = $this->verificarExisteNotificacaoContaminacaoTotal($idSobrevivente);
        if ($total >= 3) {
            $db->createCommand()->update('tbsobreviventes', ['zumbi' => 1], ['id' => $idSobrevivente])->execute();
        }
    }

    public function informarSituacaoSobrevivente(int $idSobrevivente): int {
        return (int) static::find()->select('zumbi')->where(['id' => $idSobrevivente])->scalar();
    }

    public function verificarExisteNotificacaoContaminacao(int $idInformante, int $idSobrevivente): int {
        return (int) static::getDb()->createCommand('SELECT COUNT(*) FROM tbavisos_zumbificacao WHERE id_sobrevivente=:s AND id_informante=:i', [
            ':s' => $idSobrevivente,
            ':i' => $idInformante,
        ])->queryScalar();
    }

    public function verificarExisteNotificacaoContaminacaoTotal(int $idSobrevivente): int {
        return (int) static::getDb()->createCommand('SELECT COUNT(*) FROM tbavisos_zumbificacao WHERE id_sobrevivente=:s', [
            ':s' => $idSobrevivente,
        ])->queryScalar();
    }

    public function retornarSobreviventes(?int $id = null) {
        $query = static::find()->where(['zumbi' => 0]);
        if ($id !== null) {
            $query->andWhere(['id' => $id]);
        }
        return $query->all();
    }

    public function retornarRelatorioInfectados(): array {
        $db = static::getDb();
        $infectados = (int) $db->createCommand('SELECT COUNT(*) FROM tbsobreviventes WHERE zumbi = 1')->queryScalar();
        $naoInfectados = (int) $db->createCommand('SELECT COUNT(*) FROM tbsobreviventes WHERE zumbi = 0')->queryScalar();

        return [
            'infectados' => $infectados,
            'nao_infectados' => $naoInfectados,
        ];
    }
}

