<?php

namespace App\Modules\Schools;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SchoolController extends Controller
{
    /**
     * ---------------------------------------------------------------------------------
     * LIST SCHOOLS
     * ---------------------------------------------------------------------------------
     */

    public function index(Request $request)
    {
        $schools = QueryBuilder::for(
            School::query()
                ->withCount('groups')
                ->withCount([
                    'groups as coaches_count' => function ($query) {
                        $query->join(
                            'coach_group',
                            'groups.id',
                            '=',
                            'coach_group.group_id'
                        )->selectRaw('COUNT(DISTINCT coach_group.coach_id)');
                    },
                ])
        )
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'created_at',
                'updated_at',
            ])
            ->allowedFilters(
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($query) use ($value) {
                        $query->where('name', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%");
                    });
                })
            )
            ->allowedSorts(
                'name',
                'created_at',
                'updated_at',
            )
            ->defaultSort('name')
            ->paginate(
                $request->integer('per_page', 10)
            );

        $schools->through(
            fn($item) => new SchoolResource($item)
        );

        return response()->json($schools);
    }

    /**
     * ---------------------------------------------------------------------------------
     * SHOW SCHOOL
     * ---------------------------------------------------------------------------------
     */

    public function show(string|int $id)
    {
        $school = School::findOrFail($id);

        return new SchoolResource($school);
    }

    /**
     * ---------------------------------------------------------------------------------
     * CREATE SCHOOL
     * ---------------------------------------------------------------------------------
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
     * ---------------------------------------------------------------------------------
     * UPDATE SCHOOL
     * ---------------------------------------------------------------------------------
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
     * ---------------------------------------------------------------------------------
     * DELETE SCHOOL
     * ---------------------------------------------------------------------------------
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
}
