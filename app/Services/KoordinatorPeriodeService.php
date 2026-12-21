<?php

namespace App\Services;

use App\Models\PeriodeAkademik;
use Illuminate\Database\Eloquent\Builder;

class KoordinatorPeriodeService
{
    public const SESSION_KEY = 'koordinator_periode_id';

    /**
     * Get all academic periods ordered from newest to oldest.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAvailablePeriodes(): array
    {
        return PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'desc')
            ->get()
            ->map(function (PeriodeAkademik $periode) {
                return [
                    'id' => (int) $periode->id,
                    'tahun_ajaran' => $periode->tahun_ajaran,
                    'semester' => $periode->semester,
                    'is_active' => (bool) $periode->is_active,
                    'label' => "{$periode->tahun_ajaran} ({$periode->semester})",
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Get the system's active academic period (or newest fallback).
     */
    public static function getSystemActivePeriode(): ?PeriodeAkademik
    {
        return PeriodeAkademik::where('is_active', true)->first()
            ?? PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
                ->orderBy('semester', 'desc')
                ->first();
    }

    /**
     * Get selected working period for Koordinator: int period ID, 'all', or null if none exists.
     */
    public static function getSelectedPeriodeValue(): int|string|null
    {
        $sessionValue = session(self::SESSION_KEY);

        if ($sessionValue === 'all') {
            return 'all';
        }

        if (is_numeric($sessionValue) && PeriodeAkademik::whereKey((int) $sessionValue)->exists()) {
            return (int) $sessionValue;
        }

        return self::getSystemActivePeriode()?->id;
    }

    public static function isAllSelected(): bool
    {
        return self::getSelectedPeriodeValue() === 'all';
    }

    public static function getSelectedPeriodeId(): ?int
    {
        $selected = self::getSelectedPeriodeValue();

        return is_int($selected) ? $selected : null;
    }

    /**
     * Persist selected Koordinator working period in session and return its display label.
     */
    public static function setSelectedPeriode(int|string $value): string
    {
        if ($value === 'all') {
            session([self::SESSION_KEY => 'all']);

            return 'Semua Periode';
        }

        $periode = PeriodeAkademik::findOrFail((int) $value);
        session([self::SESSION_KEY => (int) $periode->id]);

        return "{$periode->tahun_ajaran} ({$periode->semester})";
    }

    /**
     * Filter an Eloquent query by the Koordinator's selected working period.
     * Passing an empty relation filters directly on the model's `periode_id` column.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function applyPeriodeFilter(Builder $query, string $relation = 'periode'): Builder
    {
        if (self::isAllSelected()) {
            return $query;
        }

        return self::applyPeriodeIdFilter($query, self::getSelectedPeriodeId(), $relation);
    }

    /**
     * Apply a specific period ID filter (no-op when null).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function applyPeriodeIdFilter(Builder $query, ?int $periodeId, string $relation = 'periode'): Builder
    {
        if (! $periodeId) {
            return $query;
        }

        if ($relation === '') {
            return $query->where('periode_id', $periodeId);
        }

        return $query->whereHas($relation, fn ($q) => $q->where('id', $periodeId));
    }

    /**
     * Build shared Inertia context payload for Koordinator period settings & header switcher.
     *
     * @return array<string, mixed>
     */
    public static function getSharedContext(): array
    {
        $options = self::getAvailablePeriodes();
        $selected = self::getSelectedPeriodeValue();
        $systemActive = self::getSystemActivePeriode();

        if ($selected === 'all') {
            $selectedLabel = 'Semua Periode';
            $isSystemActive = false;
        } else {
            $found = collect($options)->firstWhere('id', $selected);
            $selectedLabel = $found['label']
                ?? ($systemActive ? "{$systemActive->tahun_ajaran} ({$systemActive->semester})" : '-');
            $isSystemActive = $systemActive ? ((int) $selected === (int) $systemActive->id) : false;
        }

        return [
            'selected' => $selected,
            'selected_label' => $selectedLabel,
            'is_all' => $selected === 'all',
            'is_system_active' => $isSystemActive,
            'system_active_id' => $systemActive?->id,
            'options' => $options,
        ];
    }
}
