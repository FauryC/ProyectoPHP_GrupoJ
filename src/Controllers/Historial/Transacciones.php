<?php

namespace Controllers\Historial;

use Controllers\PrivateController;
use Views\Renderer;
use Utilities\Html;
use Utilities\Security;

const HISTORIAL_VIEW = "historial/lista";

class Transacciones extends PrivateController
{
    public function run(): void
    {
        $usercod = Security::getUserId();

        // Siempre por el usuario de la sesión: nunca se acepta un
        // usercod por GET/POST para evitar ver histórico ajeno.
        $registros = \Dao\Pagos\Transacciones::getHistorialByUsuario($usercod);

        $detalleId = intval($_GET["ver"] ?? 0);
        $detalle = [];
        if ($detalleId > 0 && \Dao\Pagos\Transacciones::perteneceAUsuario($detalleId, $usercod)) {
            $rawDetalle = \Dao\Pagos\Transacciones::getDetalleByTransaccion($detalleId);
            foreach ($rawDetalle as $linea) {
                $detalle[] = [
                    "productName" => Html::e($linea["productName"]),
                    "productAuthor" => Html::e($linea["productAuthor"]),
                    "detctd" => $linea["detctd"],
                    "detprc" => number_format((float)$linea["detprc"], 2),
                    "detsub" => number_format((float)$linea["detsub"], 2),
                ];
            }
        }

        $transacciones = [];
        foreach ($registros as $row) {
            $transacciones[] = [
                "trxcod" => $row["trxcod"],
                "trxfecha" => $row["trxfecha"],
                "trxtotal" => number_format((float)$row["trxtotal"], 2),
                "trxestado" => Html::e($row["trxestado"]),
                "verDetalle" => intval($row["trxcod"]) === $detalleId,
            ];
        }

        $dataView = [];
        $dataView["transacciones"] = $transacciones;
        $dataView["hayTransacciones"] = count($transacciones) > 0;
        $dataView["detalle"] = $detalle;
        $dataView["hayDetalle"] = count($detalle) > 0;

        Renderer::render(HISTORIAL_VIEW, $dataView);
    }
}
