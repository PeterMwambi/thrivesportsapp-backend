<?php

namespace App\Modules\Coaches;


use App\Http\Controllers\Controller;
use App\Models\Coach;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CoachController extends Controller
{
    /**
     * ---------------------------------------------------------------------------------
     * LIST COACHES
     * ---------------------------------------------------------------------------------
     */

    public function index(Request $request)
    {
        $coaches = QueryBuilder::for(
            Coach::query()
                ->with('user:id,name,email')
                ->withCount('groups')
        )
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, $value) {
                    $query->where(function (Builder $query) use ($value) {
                        $search = trim($value);

                        $query->where('firstname', 'like', "%{$search}%")
                            ->orWhere('lastname', 'like', "%{$search}%")
                            ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                                $userQuery->where('email', 'like', "%{$search}%");
                            })
                            ->orWhereRaw(
                                "CONCAT(firstname, ' ', lastname) LIKE ?",
                                ["%{$search}%"]
                            );
                    });
                })
            )
            ->allowedSorts(
                'firstname',
                'lastname',
                'created_at',
                'updated_at',
            )
            ->defaultSort('firstname')
            ->paginate(
                $request->integer('per_page', 10)
            );

        $coaches->through(
            fn($item) => new CoachResource($item)
        );

        return response()->json($coaches);
    }

    /**
     * ---------------------------------------------------------------------------------
     * SHOW COACH
     * ---------------------------------------------------------------------------------
     */

    public function show(string|int $id)
    {
        $coach = Coach::with('user:id,name,email')
            ->withCount('groups')
            ->findOrFail($id);

        return new CoachResource($coach);
    }

    /**
     * ---------------------------------------------------------------------------------
     * CREATE COACH
     * ---------------------------------------------------------------------------------
     */

    public function store(CoachRequest $request)
    {
        return $this->saveRecord(
            $request->validated(),
            CoachDTO::class,
            fn($dto) => CoachService::create($dto),
            'Coach has been created successfully. A password setup email has been sent.',
            fn($coach) => new CoachResource($coach)
        );
    }

    /**
     * ---------------------------------------------------------------------------------
     * UPDATE COACH
     * ---------------------------------------------------------------------------------
     */

    public function update(CoachRequest $request, string|int $id)
    {
        return $this->saveRecord(
            $request->validated(),
            CoachDTO::class,
            fn($dto) => CoachService::update(
                Coach::findOrFail($id),
                $dto
            ),
            'Coach has been updated successfully',
            fn($coach) => new CoachResource($coach)
        );
    }

    /**
     * ---------------------------------------------------------------------------------
     * DELETE COACH
     * ---------------------------------------------------------------------------------
     */

    public function destroy(string|int $id)
    {
        return $this->execute(function () use ($id) {
            CoachService::delete(
                Coach::findOrFail($id)
            );

            return $this->success(
                'Coach has been deleted successfully'
            );
        });
    }
}
