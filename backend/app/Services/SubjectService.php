<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SubjectService
{
    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters, int $limit = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Subject::query()
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('khmer_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Subject
    {
        return Subject::query()->create([
            'code' => trim((string) $data['code']),
            'name' => trim((string) $data['name']),
            'khmer_name' => isset($data['khmer_name']) && trim((string) $data['khmer_name']) !== ''
                ? trim((string) $data['khmer_name'])
                : null,
            'credits' => $data['credits'] ?? 1.0,
            'max_score' => $data['max_score'] ?? 100.00,
            'pass_score' => $data['pass_score'] ?? 50.00,
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Subject $subject, array $data): Subject
    {
        $subject->update([
            'code' => isset($data['code']) ? trim((string) $data['code']) : $subject->code,
            'name' => isset($data['name']) ? trim((string) $data['name']) : $subject->name,
            'khmer_name' => array_key_exists('khmer_name', $data)
                ? (trim((string) ($data['khmer_name'] ?? '')) ?: null)
                : $subject->khmer_name,
            'credits' => $data['credits'] ?? $subject->credits,
            'max_score' => $data['max_score'] ?? $subject->max_score,
            'pass_score' => $data['pass_score'] ?? $subject->pass_score,
            'description' => array_key_exists('description', $data)
                ? (trim((string) ($data['description'] ?? '')) ?: null)
                : $subject->description,
        ]);

        return $subject->fresh();
    }

    public function delete(Subject $subject): void
    {
        if ($subject->schedules()->exists() || $subject->grades()->exists()) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                'មិនអាចលុបមុខវិជ្ជាដែលកំពុងប្រើក្នុងកាលវិភាគ ឬពិន្ទុបានទេ'
            );
        }

        $subject->delete();
    }
}
