<?php

namespace App\Modules\Groups;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class GroupController extends Controller
{
    /**
     * Relationships required by GroupResource.
     */
    private function groupRelations(): array
    {
        return [
            'school:id,name',
            'coaches:id,user_id,firstname,lastname,phone_number,gender',
            'coaches.user:id,email',
        ];
    }

    /**
     * Apply relationships and counts to a group query.
     */
    private function groupQuery(): Builder
    {
        return $this->applyCoachScope(Group::query())
            ->with($this->groupRelations())
            ->withCount('students');
    }

    /**
     * Display a paginated listing of groups.
     */
    public function index(Request $request)
    {
        $groups = QueryBuilder::for($this->groupQuery())
            ->allowedFilters(
                AllowedFilter::exact('school_id'),
                AllowedFilter::callback('search', function (Builder $query, $value) {
                    $query->where(function (Builder $query) use ($value) {
                        $query->where('name', 'like', "%{$value}%")
                            ->orWhere('description', 'like', "%{$value}%")
                            ->orWhereHas('school', function (Builder $query) use ($value) {
                                $query->where('name', 'like', "%{$value}%");
                            })
                            ->orWhereHas('coaches', function (Builder $query) use ($value) {
                                $query->where('firstname', 'like', "%{$value}%")
                                    ->orWhere('lastname', 'like', "%{$value}%");
                            });
                    });
                }),
            )
            ->allowedSorts(
                'name',
                'created_at',
                'updated_at',
            )
            ->defaultSort('name')
            ->paginate($request->integer('per_page', 10));

        return response()->json($groups);
    }

    /**
     * Display the specified group.
     */
    public function show(string|int $id)
    {
        $group = $this->groupQuery()
            ->with('students:id,group_id,first_name,last_name,gender,date_of_birth')
            ->findOrFail($id);

        return new GroupResource($group);
    }

    /**
     * Store a newly created group.
     */
    public function store(GroupRequest $request)
    {
        return $this->saveRecord(
            $request->validated(),
            GroupDTO::class,
            fn($dto) => GroupService::create($dto),
            'Group created successfully.',
            fn($group) => new GroupResource($group)
        );
    }

    /**
     * Update the specified group.
     */
    public function update(GroupRequest $request, string|int $id)
    {
        $group = Group::findOrFail($id);

        return $this->saveRecord(
            $request->validated(),
            GroupDTO::class,
            fn($dto) => GroupService::update($group, $dto),
            'Group updated successfully.',
            fn($group) => new GroupResource($group)
        );
    }

    /**
     * Remove the specified group.
     */
    public function destroy(string|int $id)
    {
        return $this->execute(function () use ($id) {
            GroupService::delete(Group::findOrFail($id));

            return $this->success('Group deleted successfully.');
        });
    }

    /**
     * Restrict groups to those assigned to the authenticated coach.
     */
    private function applyCoachScope(Builder $query): Builder
    {
        $user = request()->user();

        if ($user?->role === 'coach') {
            $coachId = $user->coach?->id;

            $query->whereHas('coaches', function (Builder $query) use ($coachId) {
                $query->whereKey($coachId ?? 0);
            });
        }

        return $query;
    }


    /**
     * Group options.
     */
    public function options()
    {
        $query = $this->applyCoachScope(Group::query());

        return response()->json(
            $query->forOptions()->get()
        );
    }
}
