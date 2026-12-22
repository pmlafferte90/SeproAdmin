<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SyncMovil
{
    public static function filtrar($query, ?string $updatedAfter, string $tabla)
    {
        if (empty($updatedAfter)) {
            return $query->where("{$tabla}.estado", 1);
        }

        return $query->whereRaw(
            "COALESCE({$tabla}.fecha_actualizacion, {$tabla}.fecha_creacion) > ?",
            [$updatedAfter]
        );
    }

    public const MARGEN_SEGUNDOS = 120;
    public const MAX_POR_PAGINA = 1000;

    public static function ahora(): string
    {
        return now()->subSeconds(self::MARGEN_SEGUNDOS)->format('Y-m-d H:i:s');
    }

    public static function porPagina(Request $request, int $default = self::MAX_POR_PAGINA): int
    {
        return max(1, min(self::MAX_POR_PAGINA, (int) $request->input('perPage', $default)));
    }

    public static function respuesta(LengthAwarePaginator $paginado, string $serverTime): array
    {
        return [
            'data' => $paginado->items(),
            'current_page' => $paginado->currentPage(),
            'last_page' => $paginado->lastPage(),
            'total' => $paginado->total(),
            'server_time' => $serverTime,
        ];
    }
}
