<?php

namespace App\Modules\Schools;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SchoolController extends Controller
{
    /**
     * List schools.
     */
    public function index(Request $request)
    {
        $query = School::query()
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'created_at',
                'updated_at',
            ])
            ->withCount('groups')
            ->addSelect([
                'coaches_count' => DB::table('groups')
                    ->join(
                        'coach_group',
                        'groups.id',
                        '=',
                        'coach_group.group_id'
                    )
                    ->selectRaw('COUNT(DISTINCT coach_group.coach_id)')
                    ->whereColumn('groups.school_id', 'schools.id')
                    ->whereNull('groups.deleted_at'),
            ]);

        $this->applyCoachScope($query);

        $schools = QueryBuilder::for($query)
            ->allowedFilters(
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($query) use ($value) {
                        $query->where('name', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%");
                    });
                })
            )
            ->allowedSorts('name', 'created_at', 'updated_at')
            ->defaultSort('name')
            ->paginate($request->integer('per_page', 10));

        $schools->through(
            fn($item) => new SchoolResource($item)
        );

        return response()->json($schools);
    }
    /**
     * Show school.
     */

    /**
     * Show school.
     */
    public function show(string|int $id)
    {
        $school = School::query()
            ->with([
                'groups' => function ($query) {
                    $query
                        ->select(['id', 'school_id', 'name'])
                        ->withCount('students')
                        ->orderBy('name');

                    if (request()->user()?->isCoach()) {
                        $coachId = request()->user()->coach?->id;

                        $query->whereHas(
                            'coaches',
                            fn(Builder $query) => $query->whereKey($coachId ?? 0)
                        );
                    }
                },
            ])
            ->withCount([
                'groups' => function ($query) {
                    if (request()->user()?->isCoach()) {
                        $coachId = request()->user()->coach?->id;

                        $query->whereHas(
                            'coaches',
                            fn(Builder $query) => $query->whereKey($coachId ?? 0)
                        );
                    }
                },
                'students' => function ($query) {
                    if (request()->user()?->isCoach()) {
                        $coachId = request()->user()->coach?->id;

                        $query->whereHas(
                            'group.coaches',
                            fn(Builder $query) => $query->whereKey($coachId ?? 0)
                        );
                    }
                },
            ])
            ->addSelect([
                'coaches_count' => DB::table('groups')
                    ->join(
                        'coach_group',
                        'groups.id',
                        '=',
                        'coach_group.group_id'
                    )
                    ->selectRaw('COUNT(DISTINCT coach_group.coach_id)')
                    ->whereColumn('groups.school_id', 'schools.id')
                    ->whereNull('groups.deleted_at'),
            ])
            ->findOrFail($id);

        $this->authorize('view', $school);

        $coachesQuery = Coach::query()
            ->whereHas(
                'groups',
                function ($query) use ($school) {
                    $query->where('school_id', $school->id);

                    if (request()->user()?->isCoach()) {
                        $coachId = request()->user()->coach?->id;

                        $query->whereHas(
                            'coaches',
                            fn(Builder $query) => $query->whereKey($coachId ?? 0)
                        );
                    }
                }
            )
            ->select([
                'coaches.id',
                'firstname',
                'lastname',
                'phone_number',
                'gender',
            ])
            ->orderBy('firstname');

        $school->setRelation('coaches', $coachesQuery->get());

        return new SchoolResource($school);
    }


    /**
     * Apply coach school scope.
     */
    private function applyCoachScope(Builder $query): Builder
    {
        $user = request()->user();

        if ($user?->isCoach()) {
            $coachId = $user->coach?->id;

            $query->whereHas('groups.coaches', function (Builder $query) use ($coachId) {
                $query->whereKey($coachId ?? 0);
            });
        }

        return $query;
    }


    /**
     * Create school.
     */
    public function store(SchoolRequest $request)
    {
        return $this->saveRecord(
            $request->validated(),
            SchoolDTO::class,
            fn($dto) => SchoolService::create($dto),
            'School has been created successfully',
            fn($school) => new SchoolResource($school)
        );
    }

    /**
     * Update school.
     */
    public function update(SchoolRequest $request, string|int $id)
    {
        return $this->saveRecord(
            $request->validated(),
            SchoolDTO::class,
            fn($dto) => SchoolService::update($dto, $id),
            'School has been updated successfully',
            fn($school) => new SchoolResource($school)
        );
    }

    /**
     * Delete school.
     */
    public function destroy(string|int $id)
    {
        return $this->execute(function () use ($id) {
            SchoolService::delete($id);

            return $this->success(
                'School has been deleted successfully'
            );
        });
    }

    /**
     * School options.
     */
    public function options()
    {
        $query = School::forOptions();

        $this->applyCoachScope($query);

        return response()->json($query->get());
    }
}
