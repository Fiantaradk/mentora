<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\PeriodeAkademik;
use App\Services\KoordinatorPeriodeService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PeriodeSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/KoordinatorPeriode', [
            'koordinator_periode' => KoordinatorPeriodeService::getSharedContext(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode_id' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === 'all') {
                        return;
                    }

                    if (! is_numeric($value) || ! PeriodeAkademik::whereKey((int) $value)->exists()) {
                        $fail('Periode Akademik yang dipilih tidak valid.');
                    }
                },
            ],
        ], [
            'periode_id.required' => 'Periode Akademik wajib dipilih.',
        ]);

        $label = KoordinatorPeriodeService::setSelectedPeriode($validated['periode_id']);

        return redirect()->back()->with('success', "Periode kerja Koordinator diubah ke {$label}.");
    }
}

