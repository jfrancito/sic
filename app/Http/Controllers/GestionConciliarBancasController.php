<?php

namespace App\Http\Controllers;

use App\Traits\ConciliarBancasTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Gestión de Conciliar Bancas (OSIRIS vs SIC).
 */
class GestionConciliarBancasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ConciliarBancasTraits;

    /**
     * Muestra la vista principal de Conciliación Bancaria.
     */
    public function actionGestionBancas($idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Gestión de Conciliar Bancas');

        $resultadoConciliar = $this->cb_obtener_conciliacion_bancas();

        return view('pages.conciliar_bancas.lista', [
            'idopcion'           => $idopcion,
            'reporte_conciliado' => $resultadoConciliar['data'],
            'cols_sic'           => $resultadoConciliar['cols_sic'],
            'cols_osiris'        => $resultadoConciliar['cols_osiris'],
        ]);
    }
}
