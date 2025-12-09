<?php

namespace app\controllers\api;

use app\models\Recurso;
use app\models\Sobrevivente;
use app\models\SobreviventeRecurso;
use Yii;
use yii\web\Response;

class InventarioController extends ApiController {
    /**
     * @OA\Get(
     *     path="/api/inventario",
     *     tags={"Inventario"},
     *     summary="Lista sobreviventes nao zumbis com recursos"
     * )
     */
    public function actionIndex(): array {
        $sobreviventesRepo = new Sobrevivente();
        $recursosRepo = new SobreviventeRecurso();

        $lista = $sobreviventesRepo->retornarSobreviventes();
        $out = [];
        foreach ($lista as $row) {
            $data = $row->toArray();
            $data['recursos'] = $recursosRepo->retornarRecursosSobrevivente((int) $row->id);
            $out[] = $data;
        }
        return $out;
    }

    /**
     * @OA\Get(
     *     path="/api/inventario/{id}",
     *     tags={"Inventario"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     summary="Inventario de um sobrevivente nao zumbi"
     * )
     */
    public function actionView(int $id): Response {
        $sobreviventesRepo = new Sobrevivente();
        $recursosRepo = new SobreviventeRecurso();

        $lista = $sobreviventesRepo->retornarSobreviventes($id);
        if (empty($lista)) {
            Yii::$app->response->statusCode = 404;
            Yii::$app->response->data = ['message' => 'Sobrevivente não encontrado ou é zumbi'];
            return Yii::$app->response;
        }

        $row = $lista[0];
        $data = $row->toArray();
        $data['recursos'] = $recursosRepo->retornarRecursosSobrevivente((int) $row->id);
        Yii::$app->response->data = $data;
        return Yii::$app->response;
    }

    /**
     * @OA\Post(
     *     path="/api/inventario/troca",
     *     tags={"Inventario"},
     *     summary="Troca recursos entre dois sobreviventes"
     * )
     */
    public function actionTroca(): Response {
        $req = Yii::$app->request->bodyParams;
        if (count($req['id_sobrevivente'] ?? []) !== 2 || count($req['recursos_troca'] ?? []) !== 2) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'falha', 'mensagem' => 'pra realizar uma troca, são necessários apenas 2 sobreviventes com duas cargas de recursos para a troca!'];
            return Yii::$app->response;
        }

        $sobreviventes = $req['id_sobrevivente'];
        $recursosTroca = $req['recursos_troca'];

        foreach ($sobreviventes as $key => $id) {
            if ($this->verificarZumbi($id)) {
                Yii::$app->response->statusCode = 422;
                Yii::$app->response->data = ['status' => 'falha', 'mensagem' => 'Pelo menos um dos dois envolvidos na troca está contaminado!'];
                return Yii::$app->response;
            }
            if (!$this->verificarQuantidadeRecursos($id, $recursosTroca[$key])) {
                Yii::$app->response->statusCode = 422;
                Yii::$app->response->data = ['status' => 'falha', 'mensagem' => 'Um dos sobreviventes não possui os recursos informados na troca!'];
                return Yii::$app->response;
            }
        }

        if (!$this->verificarPontuacaoRecursos($recursosTroca)) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'falha', 'mensagem' => 'A quantidade de pontos dos recursos oferecidos para a troca não são iguais!'];
            return Yii::$app->response;
        }

        $repo = new SobreviventeRecurso();
        $result = $repo->realizarTroca($sobreviventes, [
            $this->normalizarRecursos($recursosTroca[0]),
            $this->normalizarRecursos($recursosTroca[1]),
        ]);

        if (!$result) {
            Yii::$app->response->statusCode = 500;
            Yii::$app->response->data = ['status' => 'falha', 'mensagem' => 'Erro interno na requisição!'];
            return Yii::$app->response;
        }

        Yii::$app->response->data = ['status' => 'sucesso', 'mensagem' => 'Troca efetivada com sucesso!'];
        return Yii::$app->response;
    }

    private function verificarZumbi(int $id): bool {
        $obj = new Sobrevivente();
        return $obj->informarSituacaoSobrevivente($id) === 1;
    }

    private function verificarQuantidadeRecursos(int $id, $recursos): bool {
        $arr = $this->normalizarRecursos($recursos);
        $obj = new SobreviventeRecurso();
        foreach ($arr as $data) {
            if ($obj->retornarQuantidadeRecursos((int) $id, (int) $data['id_recurso']) < (int) $data['quantidade']) {
                return false;
            }
        }
        return true;
    }

    private function verificarPontuacaoRecursos(array $recursos): bool {
        $obj = new Recurso();
        $pontos = [0, 0];
        foreach ($recursos as $key => $r) {
            $arr = $this->normalizarRecursos($r);
            foreach ($arr as $data) {
                $pontos[$key] += (int) $data['quantidade'] * $obj->retornarQuantidadePontos((int) $data['id_recurso']);
            }
        }
        return $pontos[0] === $pontos[1];
    }

    private function normalizarRecursos($entrada): array {
        if (is_string($entrada)) {
            $entrada = json_decode($entrada, true);
        }
        if (!is_array($entrada)) {
            return [];
        }
        return array_map(function ($item) {
            return is_array($item) ? $item : (array) $item;
        }, $entrada);
    }
}

