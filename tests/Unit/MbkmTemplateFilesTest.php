<?php

namespace Tests\Unit;

use App\Services\MbkmPengajuanService;
use Tests\TestCase;

class MbkmTemplateFilesTest extends TestCase
{
    public function test_mbkm_template_files_include_form_01_rekognisi_and_form_11_without_kp_templates(): void
    {
        $service = new MbkmPengajuanService;
        $templates = $service->getTemplateFiles();

        $this->assertCount(2, $templates);

        $byCode = collect($templates)->keyBy('code');

        $this->assertTrue($byCode->has('Form MBKM 01'));
        $this->assertSame('Formulir_Rekognisi_Magang_Berdampak.pdf', $byCode['Form MBKM 01']['filename']);
        $this->assertSame('/template/Formulir_Rekognisi_Magang_Berdampak.pdf', $byCode['Form MBKM 01']['url']);

        $this->assertTrue($byCode->has('Form MBKM 11'));
        $this->assertSame('Formulir_Magang_Berdampak_UDINUS.pdf', $byCode['Form MBKM 11']['filename']);
        $this->assertSame('/template/Formulir_Magang_Berdampak_UDINUS.pdf', $byCode['Form MBKM 11']['url']);

        foreach ($templates as $template) {
            $this->assertStringStartsNotWith('KP-', $template['filename']);
            $this->assertStringNotContainsString('Laporan KP', $template['filename']);
        }
    }
}

