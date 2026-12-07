<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AcademicYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AcademicYearService
{
    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return AcademicYear::query()
            ->withCount(['classes', 'enrollments'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * @param  array{name: string, start_date: string, end_date: string, is_current?: bool}  $data
     */
    public function create(array $data): AcademicYear
    {
        return DB::transaction(function () use ($data): AcademicYear {
            $isCurrent = (bool) ($data['is_current'] ?? false);

            if ($isCurrent) {
                AcademicYear::query()->where('is_current', true)->update(['is_current' => false]);
            }

            return AcademicYear::query()->create([
                'name' => trim($data['name']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_current' => $isCurrent,
            ]);
        });
    }

    /**
     * @param  array{name?: string, start_date?: string, end_date?: string, is_current?: bool}  $data
     */
    public function update(AcademicYear $academicYear, array $data): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data): AcademicYear {
            $isCurrent = array_key_exists('is_current', $data)
                ? (bool) $data['is_current']
                : $academicYear->is_current;

            if ($isCurrent) {
                AcademicYear::query()
                    ->where('id', '!=', $academicYear->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $academicYear->update([
                'name' => isset($data['name']) ? trim($data['name']) : $academicYear->name,
                'start_date' => $data['start_date'] ?? $academicYear->start_date,
                'end_date' => $data['end_date'] ?? $academicYear->end_date,
                'is_current' => $isCurrent,
            ]);

            return $academicYear->fresh();
        });
    }

    public function setCurrent(AcademicYear $academicYear): AcademicYear
    {
        return DB::transaction(function () use ($academicYear): AcademicYear {
            AcademicYear::query()
                ->where('id', '!=', $academicYear->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $academicYear->update(['is_current' => true]);

            return $academicYear->fresh();
        });
    }

    public function delete(AcademicYear $academicYear): void
    {
        if ($academicYear->classes()->exists()) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចលុបឆ្នាំសិក្សាដែលមានថ្នាក់រៀនភ្ជាប់បានទេ');
        }

        if ($academicYear->enrollments()->exists()) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចលុបឆ្នាំសិក្សាដែលមានការចុះឈ្មោះសិស្សបានទេ');
        }

        if ($academicYear->invoices()->exists()) {
            throw new BusinessRuleException(400, 'BUSINESS_RULE_VIOLATION', 'មិនអាចលុបឆ្នាំសិក្សាដែលមានវិក្កយបត្របានទេ');
        }

        DB::transaction(function () use ($academicYear): void {
            if ($academicYear->is_current) {
                $academicYear->update(['is_current' => false]);
            }
            $academicYear->delete();
        });
    }
}
