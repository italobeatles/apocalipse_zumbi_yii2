<?php

namespace app\controllers\api;

use app\models\Sobrevivente;
use Yii;
use yii\web\Response;

class InformarZumbificacaoController extends ApiController {
    /**
     * @OA\Post(
     *     path="/api/informar-zumbificacao",
     *     tags={"Zumbificacao"},
     *     summary="Registra aviso de contaminacao"
     * )
     */
    public function actionCreate(): Response {
        $data = Yii::$app->request->bodyParams;
        $idInformante = (int) ($data['id_informante'] ?? 0);
        $idSobrevivente = (int) ($data['id_sobrevivente'] ?? 0);

        if (!$idInformante || !$idSobrevivente || $idInformante === $idSobrevivente) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'Dados invalidos'];
            return Yii::$app->response;
        }

        $repo = new Sobrevivente();

        if ($repo->informarSituacaoSobrevivente($idInformante) === 1) {
            Yii::$app->response->statusCode = 422;
            Yii::$app->response->data = ['status' => 'Informante contaminado! Como um zumbi poderia informar a contaminacao de um sobrevivente?', 'code' => 'INFORMANTE_ZUMBI'];
            return Yii::$app->response;
        }

        if ($repo->informarSituacaoSobrevivente($idSobrevivente) === 1) {
            Yii::$app->response->statusCode = 409;
            Yii::$app->response->data = ['status' => 'Este sobrevivente ja foi marcado como contaminado!', 'code' => 'SOBREVIVENTE_JA_CONTAMINADO'];
            return Yii::$app->response;
        }

        if ($repo->verificarExisteNotificacaoContaminacao($idInformante, $idSobrevivente) > 0) {
            Yii::$app->response->statusCode = 409;
            Yii::$app->response->data = ['status' => 'Este informante ja "deu o aviso" de contaminacao!', 'code' => 'AVISO_DUPLICADO'];
            return Yii::$app->response;
        }

        $repo->informarContaminacao($idInformante, $idSobrevivente);
        Yii::$app->response->statusCode = 201;
        Yii::$app->response->data = ['status' => 'Obrigado pela informacao de contaminacao! Tenha cuidado!', 'code' => 'AVISO_REGISTRADO'];
        return Yii::$app->response;
    }
}

