<?php

namespace App\Modules\RecycleBin;

use App\Models\AttendanceList;
use App\Models\AttendanceStudent;
use App\Models\Coach;
use App\Models\Group;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecycleBinService
{
    /**
     * Registered models available in the recycle bin.
     *
     * The name callback determines the display name for each record.
     */
    private function registry(): array
    {
        return [
            'schools' => [
                'model' => School::class,
                'label' => 'Schools',
                'name' => fn($record) => $record->name,
            ],

            'students' => [
                'model' => Student::class,
                'label' => 'Students',
                'name' => fn($record) => $record->fullname
                    ?? trim(($record->firstname ?? '') . ' ' . ($record->lastname ?? '')),
            ],

            'coaches' => [
                'model' => Coach::class,
                'label' => 'Coaches',
                'name' => fn($record) => $record->fullname
                    ?? trim(($record->firstname ?? '') . ' ' . ($record->lastname ?? '')),
            ],

            'groups' => [
                'model' => Group::class,
                'label' => 'Groups',
                'name' => fn($record) => $record->name,
            ],

            'session-plans' => [
                'model' => SessionPlan::class,
                'label' => 'Session Plans',
                'name' => fn($record) => $record->topic,
            ],

            'attendance-lists' => [
                'model' => AttendanceList::class,
                'label' => 'Attendance Lists',
                'name' => fn($record) => $record->name,
            ],

            'attendance-sessions' => [
                'model' => AttendanceStudent::class,
                'label' => 'Attendance Sessions',
                'name' => fn($record) => 'Attendance - '
                    . ($record->date?->format('d M Y') ?? 'Unknown date'),
            ],

            'terms' => [
                'model' => Term::class,
                'label' => 'Terms',
                'name' => fn($record) => $record->name
                    ?? 'Term ' . ($record->year ?? ''),
            ],
        ];
    }

    /**
     * Get a registered model configuration.
     */
    private function getConfiguration(string $type): array
    {
        $configuration = $this->registry()[$type] ?? null;

        if (!$configuration) {
            throw ValidationException::withMessages([
                'type' => 'The selected resource type is not supported.',
            ]);
        }

        return $configuration;
    }

    /**
     * Check whether a model supports soft deletes.
     */
    private function supportsSoftDeletes(string $modelClass): bool
    {
        return is_subclass_of($modelClass, Model::class)
            && in_array(
                SoftDeletes::class,
                class_uses_recursive($modelClass)
            );
    }

    /**
     * Get all registered soft-deleted records.
     */
    private function deletedRecords(): Collection
    {
        $records = collect();

        foreach ($this->registry() as $type => $configuration) {
            $modelClass = $configuration['model'];

            if (!$this->supportsSoftDeletes($modelClass)) {
                continue;
            }

            $items = $modelClass::onlyTrashed()->get();

            foreach ($items as $record) {
                $records->push([
                    'id' => $record->id,
                    'type' => $type,
                    'type_label' => $configuration['label'],
                    'name' => $configuration['name']($record)
                        ?: class_basename($modelClass) . ' #' . $record->id,
                    'deleted_at' => $record->deleted_at?->toIsoString(),
                    '_timestamp' => $record->deleted_at?->timestamp ?? 0,
                ]);
            }
        }

        return $records;
    }

    /**
     * List deleted records with filtering and pagination.
     */
    public function index(RecycleBinDTO $dto): LengthAwarePaginator
    {
        $records = $this->deletedRecords();

        if ($dto->type) {
            $records = $records->where('type', $dto->type);
        }

        if ($dto->search) {
            $search = mb_strtolower($dto->search);

            $records = $records->filter(
                fn($record) => str_contains(
                    mb_strtolower($record['name']),
                    $search
                )
            );
        }

        $records = $records
            ->sortByDesc('_timestamp')
            ->values()
            ->map(function ($record) {
                unset($record['_timestamp']);

                return $record;
            });

        $total = $records->count();

        $items = $records
            ->forPage($dto->page, $dto->perPage)
            ->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $dto->perPage,
            $dto->page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Restore a deleted record.
     */
    public function restore(string $type, string|int $id): Model
    {
        $configuration = $this->getConfiguration($type);
        $modelClass = $configuration['model'];

        abort_unless(
            $this->supportsSoftDeletes($modelClass),
            404,
            'This resource does not support soft deletes.'
        );

        return DB::transaction(function () use ($modelClass, $id) {
            $record = $modelClass::onlyTrashed()->findOrFail($id);

            $record->restore();

            return $record->refresh();
        });
    }

    /**
     * Permanently delete a record.
     */
    public function forceDelete(string $type, string|int $id): bool
    {
        $configuration = $this->getConfiguration($type);
        $modelClass = $configuration['model'];

        abort_unless(
            $this->supportsSoftDeletes($modelClass),
            404,
            'This resource does not support soft deletes.'
        );

        return DB::transaction(function () use ($modelClass, $id) {
            $record = $modelClass::onlyTrashed()->findOrFail($id);

            return (bool) $record->forceDelete();
        });
    }

    /**
     * Permanently delete all soft-deleted records.
     *
     * Child records are processed before parent records where possible.
     */
    public function empty(): int
    {
        $registry = $this->registry();

        $deletionOrder = [
            'attendance-sessions',
            'session-plans',
            'attendance-lists',
            'students',
            'groups',
            'coaches',
            'schools',
            'terms',
        ];

        return DB::transaction(function () use (
            $registry,
            $deletionOrder
        ) {
            $deletedCount = 0;

            foreach ($deletionOrder as $type) {
                $configuration = $registry[$type] ?? null;

                if (!$configuration) {
                    continue;
                }

                $modelClass = $configuration['model'];

                if (!$this->supportsSoftDeletes($modelClass)) {
                    continue;
                }

                $records = $modelClass::onlyTrashed()
                    ->orderBy('id')
                    ->get();

                foreach ($records as $record) {
                    $record->forceDelete();

                    $deletedCount++;
                }
            }

            return $deletedCount;
        });
    }
}
