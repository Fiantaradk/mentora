<?php

namespace Tests\Unit;

use App\Http\Controllers\Koordinator\PeriodeSettingController;
use App\Http\Requests\Mahasiswa\MbkmPengajuanStoreRequest;
use App\Models\FormMBKM;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Services\KoordinatorPeriodeService;
use App\Services\MbkmPengajuanService;
use App\Services\MbkmVerifikasiKoordinatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MbkmAndKoordinatorPeriodeTest extends TestCase
{
    public function test_mbkm_store_request_requires_periode_id(): void
    {
        $request = new MbkmPengajuanStoreRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('periode_id', $rules);
        $this->assertContains('required', $rules['periode_id']);
        $this->assertContains('exists:periode_akademik,id', $rules['periode_id']);
    }

    public function test_koordinator_periode_routes_resolve_with_koordinator_middleware(): void
    {
        $switchRoute = Route::getRoutes()->match(Request::create('/koordinator/switch-periode', 'POST'));
        $this->assertSame(PeriodeSettingController::class.'@update', $switchRoute->getActionName());
        $this->assertSame('koordinator.switch-periode', $switchRoute->getName());
        $this->assertContains('role:Koordinator', $switchRoute->gatherMiddleware());

        $settingsRoute = Route::getRoutes()->match(Request::create('/settings/koordinator-periode', 'GET'));
        $this->assertSame(PeriodeSettingController::class.'@edit', $settingsRoute->getActionName());
        $this->assertSame('koordinator-periode.edit', $settingsRoute->getName());
        $this->assertContains('role:Koordinator', $settingsRoute->gatherMiddleware());
    }

    public function test_koordinator_periode_service_skips_filter_when_all_selected(): void
    {
        session([KoordinatorPeriodeService::SESSION_KEY => 'all']);

        $this->assertTrue(KoordinatorPeriodeService::isAllSelected());
        $this->assertNull(KoordinatorPeriodeService::getSelectedPeriodeId());

        $mbkmQuery = KoordinatorPeriodeService::applyPeriodeFilter(FormMBKM::query(), '');
        $this->assertStringNotContainsString('periode_id', $mbkmQuery->toSql());

        $kelasQuery = KoordinatorPeriodeService::applyPeriodeFilter(Kelas::query(), '');
        $this->assertStringNotContainsString('periode_id', $kelasQuery->toSql());

        $kelompokQuery = KoordinatorPeriodeService::applyPeriodeFilter(Kelompok::query(), 'kelas.periode');
        $this->assertStringNotContainsString('periode_akademik', $kelompokQuery->toSql());
    }

    public function test_koordinator_periode_service_applies_direct_and_relation_filters(): void
    {
        $targetId = 42;

        $mbkmQuery = KoordinatorPeriodeService::applyPeriodeIdFilter(FormMBKM::query(), $targetId, '');
        $this->assertStringContainsString('periode_id', $mbkmQuery->toSql());
        $this->assertContains($targetId, $mbkmQuery->getBindings());

        $kelompokQuery = KoordinatorPeriodeService::applyPeriodeIdFilter(Kelompok::query(), $targetId, 'kelas.periode');
        $this->assertStringContainsString('periode_akademik', $kelompokQuery->toSql());
        $this->assertContains($targetId, $kelompokQuery->getBindings());

        $unfilteredQuery = KoordinatorPeriodeService::applyPeriodeIdFilter(FormMBKM::query(), null, '');
        $this->assertStringNotContainsString('periode_id', $unfilteredQuery->toSql());
    }

    public function test_koordinator_mbkm_filter_excludes_pre_upload_statuses_while_keeping_legacy_verified_records(): void
    {
        $query = MbkmVerifikasiKoordinatorService::applyReadyForKoordinatorFilter(FormMBKM::query());
        $sql = strtolower($query->toSql());
        $bindings = $query->getBindings();

        $this->assertStringNotContainsString('link_berkas_gdrive', $sql);
        $this->assertStringContainsString('not in', $sql);
        $this->assertContains('MENUNGGU_DOSEN_WALI', $bindings);
        $this->assertContains('DISETUJUI_DOSEN_WALI', $bindings);

        $service = new MbkmVerifikasiKoordinatorService;
        $formMbkm = new FormMBKM([
            'status' => 'DISETUJUI_DOSEN_WALI',
            'link_berkas_gdrive' => null,
        ]);

        try {
            $service->verifyByKoordinator($formMbkm, ['status' => 'DISETUJUI', 'pembimbing_id' => 1], 1);
            $this->fail('Expected HttpException 422 when status is DISETUJUI_DOSEN_WALI.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
    }

    public function test_upload_link_drive_guards_pre_approval_and_locked_passed_steps(): void
    {
        $service = new MbkmPengajuanService;

        $preApproval = new FormMBKM(['status' => 'MENUNGGU_DOSEN_WALI', 'link_berkas_gdrive' => null]);
        try {
            $service->uploadLinkDrive($preApproval, 'https://drive.google.com/drive/folders/abc');
            $this->fail('Expected HttpException 422 before Dosen Wali approval.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $alreadyPassedWithLink = new FormMBKM([
            'status' => 'MENUNGGU_KOORDINATOR',
            'link_berkas_gdrive' => 'https://drive.google.com/drive/folders/existing',
        ]);
        try {
            $service->uploadLinkDrive($alreadyPassedWithLink, 'https://drive.google.com/drive/folders/new');
            $this->fail('Expected HttpException 422 when step is passed and link already exists.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
    }
}
