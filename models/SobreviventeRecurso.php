<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\db\Transaction;

class SobreviventeRecurso extends ActiveRecord {
    public static function tableName(): string {
        return 'tbsobreviventes_recursos';
    }

    public function rules(): array {
        return [
            [['id_recurso', 'id_sobrevivente', 'quantidade'], 'required'],
            [['id_recurso', 'id_sobrevivente', 'quantidade'], 'integer', 'min' => 0],
        ];
    }

    public function retornarRecursosSobrevivente(int $idSobrevivente): array {
        return Yii::$app->db->createCommand(
            'SELECT r.descricao as recurso, sr.quantidade 
             FROM tbsobreviventes_recursos sr 
             JOIN tbrecursos r ON r.id = sr.id_recurso 
             WHERE sr.id_sobrevivente = :id 
             ORDER BY r.descricao',
            [':id' => $idSobrevivente]
        )->queryAll();
    }

    public function retornarQuantidadeRecursos(int $idSobrevivente, int $idRecurso): int {
        return (int) Yii::$app->db->createCommand(
            'SELECT quantidade FROM tbsobreviventes_recursos WHERE id_sobrevivente=:s AND id_recurso=:r',
            [':s' => $idSobrevivente, ':r' => $idRecurso]
        )->queryScalar();
    }

    public function realizarTroca(array $idSobrevivente, array $recursosTroca): bool {
        [$ida, $idb] = $idSobrevivente;
        return Yii::$app->db->transaction(function () use ($ida, $idb, $recursosTroca) {
            $this->assertEstoqueSuficiente($ida, $recursosTroca[0]);
            $this->assertEstoqueSuficiente($idb, $recursosTroca[1]);

            $this->alterarInventario($ida, $recursosTroca[0], '-');
            $this->alterarInventario($idb, $recursosTroca[1], '-');

            $this->alterarInventario($ida, $recursosTroca[1], '+', true);
            $this->alterarInventario($idb, $recursosTroca[0], '+', true);

            return true;
        });
    }

    private function assertEstoqueSuficiente(int $idSobrevivente, array $itens): void {
        foreach ($itens as $item) {
            $recursoId = (int) $item['id_recurso'];
            $qtd = (int) $item['quantidade'];
            if ($qtd <= 0) {
                throw new \RuntimeException("Quantidade invalida para recurso {$recursoId}");
            }
            $atual = $this->retornarQuantidadeRecursos($idSobrevivente, $recursoId);
            if ($atual < $qtd) {
                throw new \RuntimeException("Estoque insuficiente do recurso {$recursoId} para o sobrevivente {$idSobrevivente}");
            }
        }
    }

    private function alterarInventario(int $idSobrevivente, array $itens, string $op = '+', bool $upsert = false): void {
        $db = Yii::$app->db;
        foreach ($itens as $item) {
            $recursoId = (int) $item['id_recurso'];
            $qtd = (int) $item['quantidade'];

            if ($upsert) {
                $exists = $db->createCommand('SELECT COUNT(*) FROM tbsobreviventes_recursos WHERE id_sobrevivente=:s AND id_recurso=:r', [
                    ':s' => $idSobrevivente, ':r' => $recursoId,
                ])->queryScalar();
                if (!$exists) {
                    $db->createCommand()->insert('tbsobreviventes_recursos', [
                        'id_sobrevivente' => $idSobrevivente,
                        'id_recurso' => $recursoId,
                        'quantidade' => 0,
                    ])->execute();
                }
            }

            $delta = $op === '+' ? $qtd : -$qtd;
            $updated = $db->createCommand(
                'UPDATE tbsobreviventes_recursos 
                 SET quantidade = CASE WHEN quantidade + :delta < 0 THEN 0 ELSE quantidade + :delta END
                 WHERE id_sobrevivente=:s AND id_recurso=:r',
                [':delta' => $delta, ':s' => $idSobrevivente, ':r' => $recursoId]
            )->execute();

            if ($updated === 0 && !$upsert) {
                throw new \RuntimeException("Par (sobrevivente, recurso) inexistente: ({$idSobrevivente}, {$recursoId})");
            }
        }
    }

    public function retornarRelatorioRecursos(): array {
        $rows = Yii::$app->db->createCommand(
            'SELECT s.nome as sobrevivente, r.descricao as recurso, sr.quantidade,
                sr.quantidade * 100.0 / NULLIF((SELECT SUM(x.quantidade) FROM tbsobreviventes_recursos x WHERE x.id_recurso = r.id),0) as porcentagem
             FROM tbsobreviventes_recursos sr
             JOIN tbsobreviventes s ON s.id = sr.id_sobrevivente
             JOIN tbrecursos r ON r.id = sr.id_recurso
             WHERE s.zumbi = 0
             ORDER BY s.nome, r.id'
        )->queryAll();

        return array_map(function ($row) {
            return (object) [
                'sobrevivente' => $row['sobrevivente'],
                'recurso' => $row['recurso'],
                'quantidade' => (int) $row['quantidade'],
                'porcentagem' => (float) $row['porcentagem'],
            ];
        }, $rows);
    }
}

