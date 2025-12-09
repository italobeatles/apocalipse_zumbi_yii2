<?php

namespace app\controllers\api;

use app\models\Sobrevivente;
use app\models\SobreviventeRecurso;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SobreviventeController extends ApiController {
    /**
     * @OA\Get(
     *     path="/api/sobreviventes",
     *     tags={"Sobreviventes"},
     *     summary="Lista todos os sobreviventes"
     * )
     */
    public function actionIndex(): array {
        return Sobrevivente::find()->all();
    }

    /**
     * @OA\Get(
     *     path="/api/sobreviventes/{id}",
     *     tags={"Sobreviventes"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     summary="Mostra um sobrevivente"
     * )
     */
    public function actionView(int $id): Sobrevivente {
        return $this->findModel($id);
    }

    /**
     * @OA\Post(
     *     path="/api/sobreviventes",
     *     tags={"Sobreviventes"},
     *     summary="Cria sobrevivente e inventário"
     * )
     */
    public function actionCreate(): Response {
        $data = Yii::$app->request->bodyParams;
        $model = new Sobrevivente();
        $model->load(['Sobrevivente' => $data]);

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return Yii::$app->response->data = ['status' => 'ERROR', 'errors' => $model->errors];
        }

        $model->save(false);

        $idsRecursos = $data['id_recurso'] ?? [];
        $quantidades = $data['quantidade'] ?? [];
        foreach ($idsRecursos as $idx => $recId) {
            $sr = new SobreviventeRecurso();
            $sr->id_sobrevivente = $model->id;
            $sr->id_recurso = (int) $recId;
            $sr->quantidade = (int) ($quantidades[$idx] ?? 0);
            $sr->save(false);
        }

        Yii::$app->response->statusCode = 201;
        Yii::$app->response->data = ['status' => 'OK', 'id' => $model->id];
        return Yii::$app->response;
    }

    /**
     * @OA\Put(
     *     path="/api/sobreviventes/{id}",
     *     tags={"Sobreviventes"},
     *     summary="Atualiza sobrevivente"
     * )
     * @OA\Patch(
     *     path="/api/sobreviventes/{id}",
     *     tags={"Sobreviventes"},
     *     summary="Atualiza sobrevivente"
     * )
     */
    public function actionUpdate(int $id): Response {
        $model = $this->findModel($id);
        if ($model->informarSituacaoSobrevivente($model->id) === 1) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'Zumbi nao pode informar localizacao!'];
            return Yii::$app->response;
        }

        $data = Yii::$app->request->bodyParams;
        $model->load(['Sobrevivente' => $data], '');
        if (!$model->save()) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'ERROR', 'errors' => $model->errors];
            return Yii::$app->response;
        }

        Yii::$app->response->data = ['status' => 'OK'];
        return Yii::$app->response;
    }

    /**
     * @OA\Delete(
     *     path="/api/sobreviventes/{id}",
     *     tags={"Sobreviventes"},
     *     summary="Remove sobrevivente e inventário"
     * )
     */
    public function actionDelete(int $id): Response {
        $model = $this->findModel($id);
        $model->removerSobrevivente($model->id);
        Yii::$app->response->data = ['status' => 'OK'];
        return Yii::$app->response;
    }

    private function findModel(int $id): Sobrevivente {
        if (($model = Sobrevivente::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Sobrevivente não encontrado.');
    }
}

