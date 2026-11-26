<?php

namespace App\Http\Modules\SitioPublico\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Modules\Categorias\Models\Categorias;
use App\Http\Modules\Marcas\Models\Marcas;
use App\Http\Modules\Imagenes\Models\Imagenes;
use App\Http\Modules\Productos\Models\Productos;
use Illuminate\Http\Request;

class CatalogoPublicoController extends Controller
{
    public function productos(Request $request)
    {
        // Only published fields: purchase costs and warehouse details stay private.
        $productos = Productos::select('id', 'nombre', 'descripcion', 'ruta_imagen',
            'estado', 'unidad_medida', 'precio', 'stock', 'categoria_id', 'marca_id')
            ->where('estado', true)
            ->with(['categoria:id,nombre', 'marca:id,nombre'])
            ->orderByDesc('id')->get();

        if ($request->boolean('uno_por_categoria')) {
            $productos = $productos->unique(fn ($producto) =>
                $producto->categoria_id ?: 'sin-categoria-' . $producto->id)->values();
        }

        return response()->json($productos);
    }

    public function categorias()
    {
        return response()->json(Categorias::where('estado', true)
            ->get(['id', 'nombre', 'descripcion', 'estado']));
    }

    public function marcas()
    {
        return response()->json(Marcas::where('estado', true)
            ->get(['id', 'nombre', 'descripcion', 'estado']));
    }

    public function imagenes()
    {
        return response()->json(Imagenes::select('id', 'nombre', 'ruta', 'tipo_imagen_id')
            ->with('tipoImagen:id,nombre')->orderByDesc('id')->get());
    }
}
