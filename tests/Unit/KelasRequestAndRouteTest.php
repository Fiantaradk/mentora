<?php

namespace Tests\Unit;

use App\Http\Controllers\Koordinator\KelasController;
use App\Http\Requests\Koordinator\KelasStoreRequest;
use App\Http\Requests\Koordinator\KelasUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KelasRequestAndRouteTest extends TestCase
{
    public function test_kelas_store_request_does_not_require_koordinator_id(): void
    {
        $request = new KelasStoreRequest;
        $rules = $request->rules();

        $this->assertArrayNotHasKey('koordinator_id', $rules);
        $this->assertArrayHasKey('matakuliah_id', $rules);
        $this->assertArrayHasKey('periode_id', $rules);
        $this->assertArrayHasKey('dosen_id', $rules);
        $this->assertArrayHasKey('tipe_kelas', $rules);
    }

    public function test_kelas_update_request_does_not_require_koordinator_id(): void
    {
        $request = new KelasUpdateRequest;
        $rules = $request->rules();

        $this->assertArrayNotHasKey('koordinator_id', $rules);
        $this->assertArrayHasKey('matakuliah_id', $rules);
        $this->assertArrayHasKey('periode_id', $rules);
        $this->assertArrayHasKey('dosen_id', $rules);
        $this->assertArrayHasKey('tipe_kelas', $rules);
    }

    public function test_kelas_import_and_template_routes_resolve_correctly(): void
    {
        $importRoute = Route::getRoutes()->match(Request::create('/kelas/import', 'POST'));
        $this->assertSame(KelasController::class.'@import', $importRoute->getActionName());
        $this->assertSame('kelas.import', $importRoute->getName());

        $templateRoute = Route::getRoutes()->match(Request::create('/kelas/template', 'GET'));
        $this->assertSame(KelasController::class.'@downloadTemplate', $templateRoute->getActionName());
        $this->assertSame('kelas.template', $templateRoute->getName());
    }
}

