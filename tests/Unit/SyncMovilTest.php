<?php

namespace Tests\Unit;

use App\Support\SyncMovil;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncMovilTest extends TestCase
{
    public function test_sin_marca_filtra_solo_activos(): void
    {
        $query = SyncMovil::filtrar(DB::table('sub_area'), null, 'sub_area');

        $this->assertStringContainsString('"sub_area"."estado" = ?', $query->toSql());
        $this->assertSame([1], $query->getBindings());
    }

    public function test_con_marca_incluye_inactivos_y_usa_coalesce(): void
    {
        $query = SyncMovil::filtrar(DB::table('sub_area'), '2026-12-22 10:00:00', 'sub_area');
        $sql = $query->toSql();

        $this->assertStringContainsString('COALESCE(sub_area.fecha_actualizacion, sub_area.fecha_creacion) > ?', $sql);
        $this->assertStringNotContainsString('estado', $sql);
        $this->assertSame(['2026-12-22 10:00:00'], $query->getBindings());
    }

    public function test_respuesta_incluye_server_time(): void
    {
        $paginado = new LengthAwarePaginator([['id' => 1]], 1, 1000, 1);

        $respuesta = SyncMovil::respuesta($paginado, '2026-12-22 19:00:00');

        $this->assertSame('2026-12-22 19:00:00', $respuesta['server_time']);
        $this->assertSame(1, $respuesta['last_page']);
        $this->assertSame(1, $respuesta['total']);
        $this->assertSame([['id' => 1]], $respuesta['data']);
    }

    public function test_localidades_usan_su_propio_filtro(): void
    {
        $query = SyncMovil::filtrar(DB::table('cliente_localidad'), '2026-12-22 10:00:00', 'cliente_localidad');

        $this->assertStringContainsString('cliente_localidad.fecha_actualizacion', $query->toSql());
    }

    public function test_ahora_usa_formato_de_base_de_datos(): void
    {
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', SyncMovil::ahora());
    }

    public function test_ahora_resta_margen_para_no_perder_cambios_del_mismo_segundo(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-22 19:00:00');

        $this->assertSame('2026-12-22 18:58:00', SyncMovil::ahora());

        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_por_pagina_limita_a_mil(): void
    {
        $this->assertSame(1000, SyncMovil::porPagina(new \Illuminate\Http\Request(['perPage' => 1000000])));
        $this->assertSame(1000, SyncMovil::porPagina(new \Illuminate\Http\Request()));
        $this->assertSame(50, SyncMovil::porPagina(new \Illuminate\Http\Request(['perPage' => 50])));
        $this->assertSame(1, SyncMovil::porPagina(new \Illuminate\Http\Request(['perPage' => 0])));
    }
}
