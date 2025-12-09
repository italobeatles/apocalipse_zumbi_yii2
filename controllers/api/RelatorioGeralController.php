<?php

namespace app\controllers\api;

use app\models\Sobrevivente;
use app\models\SobreviventeRecurso;

class RelatorioGeralController extends ApiController {
    /**
     * @OA\Get(
     *     path="/api/relatorio-geral",
     *     tags={"Relatorios"},
     *     summary="Resumo de infectados e recursos"
     * )
     */
    public function actionIndex(): array {
        $sr = new SobreviventeRecurso();

        return [
            'disponibilidade_recursos' => $this->organizarRelatorioRecursos($sr->retornarRelatorioRecursos()),
            'balanco_infectados' => $this->organizarRelatorioInfectados(),
        ];
    }

    private function organizarRelatorioRecursos(array $rs): array {
        $porPessoa = [];
        $totaisPorRecurso = [];

        foreach ($rs as $row) {
            $data = (array) $row;
            $sobrevivente = $data['sobrevivente'] ?? '';
            $recurso = $data['recurso'] ?? '';
            $quantidade = (int) ($data['quantidade'] ?? 0);
            $porcentagem = (float) ($data['porcentagem'] ?? 0);

            $porPessoa[$sobrevivente][] = [
                'recurso' => $recurso,
                'quantidade' => $quantidade,
                'porcentagem' => $porcentagem,
            ];
            $totaisPorRecurso[$recurso] = ($totaisPorRecurso[$recurso] ?? 0) + $quantidade;
        }

        $qtdPessoas = max(1, count($porPessoa));
        $mediaPorRecurso = [];
        foreach ($totaisPorRecurso as $recurso => $totalQtd) {
            $mediaPorRecurso[$recurso] = $totalQtd / $qtdPessoas;
        }

        return [
            'disponibilidade_de_recursos_por_pessoa' => $porPessoa,
            'media_de_recursos_por_pessoa' => $mediaPorRecurso,
        ];
    }

    private function organizarRelatorioInfectados(): array {
        $m = new Sobrevivente();
        $row = $m->retornarRelatorioInfectados();

        $infectados = (int) ($row['infectados'] ?? 0);
        $naoInfectados = (int) ($row['nao_infectados'] ?? 0);
        $total = $infectados + $naoInfectados;

        if ($total === 0) {
            return [
                'total' => 0,
                'infectados_porcentagem' => 0.0,
                'nao_infectados_porcentagem' => 0.0,
            ];
        }

        $pctInf = round($infectados * 100 / $total, 2);
        $pctNao = round($naoInfectados * 100 / $total, 2);

        return [
            'total' => $total,
            'infectados_porcentagem' => $pctInf,
            'nao_infectados_porcentagem' => $pctNao,
        ];
    }
}

