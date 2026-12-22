<?php

namespace App\Modules\SessionPlans;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\Group;
use App\Models\SessionPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class SessionPlanController extends Controller
{
    public function __construct(
        private readonly SessionPlanService $service
    ) {}

    private function sessionPlanRelations(): array
    {
        return [
            'coach:id,user_id,firstname,lastname',
            'group:id,name,school_id',
            'group.school:id,name',
        ];
    }

    private function sessionPlanQuery(): Builder
    {
        $query = SessionPlan::query()
            ->with($this->sessionPlanRelations());

        $user = request()->user();

        if ($user?->isCoach()) {
            $query->where('coach_id', $user->coach?->id ?? 0);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', SessionPlan::class);

        $sessionPlans = QueryBuilder::for($this->sessionPlanQuery())
            ->allowedFilters(
                AllowedFilter::callback('search', function (
                    Builder $query,
                    $value
                ) {
                    $query->where(function (Builder $query) use ($value) {
                        $query
                            ->where('topic', 'like', "%{$value}%")
                            ->orWhere('objective', 'like', "%{$value}%")
                            ->orWhere('category', 'like', "%{$value}%")
                            ->orWhere('location', 'like', "%{$value}%")
                            ->orWhereHas('coach', function (Builder $query) use ($value) {
                                $query
                                    ->where('firstname', 'like', "%{$value}%")
                                    ->orWhere('lastname', 'like', "%{$value}%");
                            })
                            ->orWhereHas('group', function (Builder $query) use ($value) {
                                $query->where('name', 'like', "%{$value}%");
                            });
                    });
                }),

                AllowedFilter::exact('coach_id'),
                AllowedFilter::exact('group_id'),
                AllowedFilter::exact('category'),
                AllowedFilter::exact('session_date'),
            )
            ->allowedSorts(
                'topic',
                'category',
                'session_date',
                'created_at',
                'updated_at',
            )
            ->defaultSort('-created_at')
            ->paginate($request->integer('per_page', 10));

        return response()->json($sessionPlans);
    }

    public function show(int $id)
    {
        $sessionPlan = $this->sessionPlanQuery()->findOrFail($id);

        $this->authorize('view', $sessionPlan);

        return new SessionPlanResource($sessionPlan);
    }

    public function store(SessionPlanRequest $request)
    {
        $this->authorize('create', SessionPlan::class);

        $data = $request->validated();

        $group = Group::findOrFail($data['group_id']);

        $this->authorize('createForGroup', [
            SessionPlan::class,
            $group,
        ]);

        return $this->saveRecord(
            $data,
            SessionPlanDTO::class,
            fn(SessionPlanDTO $dto) => $this->service->create($dto),
            'Session plan created successfully.',
            fn(SessionPlan $sessionPlan) => new SessionPlanResource(
                $this->sessionPlanQuery()->findOrFail($sessionPlan->id)
            )
        );
    }

    public function update(SessionPlanRequest $request, int $id)
    {
        $sessionPlan = SessionPlan::findOrFail($id);

        $this->authorize('update', $sessionPlan);

        $data = array_merge(
            $sessionPlan->toArray(),
            $request->validated()
        );

        $group = Group::findOrFail($data['group_id']);

        $this->authorize('createForGroup', [
            SessionPlan::class,
            $group,
        ]);

        return $this->saveRecord(
            $data,
            SessionPlanDTO::class,
            fn(SessionPlanDTO $dto) => $this->service->update(
                $sessionPlan,
                $dto
            ),
            'Session plan updated successfully.',
            fn(SessionPlan $sessionPlan) => new SessionPlanResource(
                $this->sessionPlanQuery()->findOrFail($sessionPlan->id)
            )
        );
    }

    public function destroy(int $id)
    {
        return $this->execute(function () use ($id) {
            $sessionPlan = SessionPlan::findOrFail($id);

            $this->authorize('delete', $sessionPlan);

            $this->service->delete($sessionPlan);

            return $this->success(
                'Session plan deleted successfully.'
            );
        });
    }

    public function options(Request $request)
    {
        $user = $request->user();

        $groups = Group::query()
            ->when(
                $user->isCoach(),
                function ($query) use ($user) {
                    $coachId = $user->coach?->id;

                    $query->whereHas('coaches', function ($query) use ($coachId) {
                        $query->where('coaches.id', $coachId);
                    });
                }
            )
            ->when(
                $request->filled('school_id'),
                fn($query) => $query->where(
                    'school_id',
                    $request->integer('school_id')
                )
            )
            ->orderBy('name')
            ->get(['id', 'name', 'school_id']);

        $coaches = $user->isCoach()
            ? collect([$user->coach])->filter()
            : Coach::query()
            ->orderBy('firstname')
            ->orderBy('lastname')
            ->get(['id', 'firstname', 'lastname']);

        $coaches = $coaches->map(fn($coach) => [
            'id' => $coach->id,
            'fullname' => trim(
                $coach->firstname . ' ' . $coach->lastname
            ),
        ])->values();

        return response()->json([
            'groups' => $groups,
            'coaches' => $coaches,
        ]);
    }

    /**
     * Export session plan as PDF.
     */
    public function export(int $id): Response
    {
        $sessionPlan = $this->sessionPlanQuery()->findOrFail($id);

        $this->authorize('view', $sessionPlan);

        return $this->service->export($sessionPlan);
    }
}
