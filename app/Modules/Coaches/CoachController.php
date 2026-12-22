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
     * Apply relationships and counts required by CoachResource.
     */
    private function coachQuery(): Builder
    {
        return Coach::query()
            ->with('user:id,name,email,image_url')
            ->withCount('groups');
    }
    /**
     * List coaches.
     */
    public function index(Request $request)
    {
        $coaches = QueryBuilder::for($this->coachQuery())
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
     * Show coach.
     */
    public function show(string|int $id)
    {
        $coach = $this->coachQuery()
            ->with('groups:id,school_id,name')
            ->with('groups.school:id,name')
            ->findOrFail($id);

        return new CoachResource($coach);
    }

    /**
     * Create coach.
     */
    public function store(CoachRequest $request)
    {
        return $this->saveRecord(
            $request->validated(),
            CoachDTO::class,
            fn($dto) => CoachService::create($dto),
            'Coach has been created successfully. A password setup email has been sent.',
            fn($coach) => new CoachResource(
                $this->coachQuery()->findOrFail($coach->id)
            )
        );
    }

    /**
     * Update coach.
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
            'Coach has been updated successfully.',
            fn($coach) => new CoachResource(
                $this->coachQuery()->findOrFail($coach->id)
            )
        );
    }

    /**
     * Delete coach.
     */
    /**
     * Delete coach.
     */
    /**
     * Delete coach.
     */
    public function destroy(string|int $id)
    {
        return $this->execute(function () use ($id) {
            $result = CoachService::delete(
                Coach::findOrFail($id)
            );

            if (!$result['success']) {
                return $this->error(
                    $result['message'],
                    422
                );
            }

            return $this->success($result['message']);
        });
    }
    /**
     * Coach options.
     */
    public function options()
    {
        return response()->json(
            Coach::forOptions()->get()
        );
    }
}
