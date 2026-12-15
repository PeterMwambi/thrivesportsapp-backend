<?php

namespace App\Modules\AttendanceLists;

use App\Http\Controllers\Controller;
use App\Models\AttendanceList;
use App\Models\User;
use App\Modules\AttendanceLists\AttendanceListDTO;
use App\Modules\AttendanceLists\AttendanceListRequest;
use App\Modules\AttendanceLists\AttendanceListResource;
use App\Modules\AttendanceLists\AttendanceListService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

class AttendanceListController extends Controller
{
    public function __construct(
        private readonly AttendanceListService $service
    ) {}

    private function attendanceListQuery(): QueryBuilder
    {
        $query = AttendanceList::query()
            ->with([
                'term',
                'group.school',
                'createdBy',
            ])
            ->withCount('attendanceStudents');

        // Restrict coaches to attendance lists for their assigned groups.
        $user = Auth::user();

        if ($user instanceof User && $user->role === 'coach') {
            $coach = $user->coach;

            if ($coach) {
                $query->whereHas('group.coaches', function ($query) use ($coach) {
                    $query->whereKey($coach->id);
                });
            }
        }

        return QueryBuilder::for($query)
            ->allowedFilters(
                AllowedFilter::partial('search', 'name'),
                AllowedFilter::exact('term_id'),
                AllowedFilter::exact('group_id'),
            )
            ->allowedSorts(
                'name',
                'created_at',
                'updated_at',
                AllowedSort::field('term_id'),
                AllowedSort::field('group_id'),
            )
            ->defaultSort('-created_at');
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', AttendanceList::class);

        $attendanceLists = $this->attendanceListQuery()
            ->paginate($request->integer('per_page', 10))
            ->appends($request->query());

        return AttendanceListResource::collection($attendanceLists);
    }

    public function store(AttendanceListRequest $request)
    {
        Gate::authorize('create', AttendanceList::class);

        $dto = AttendanceListDTO::fromArray(
            $request->validated()
        );

        $attendanceList = $this->service->create(
            $dto,
            (int) $request->user()->id
        );

        return (new AttendanceListResource($attendanceList))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id)
    {
        $attendanceList = AttendanceList::query()
            ->findOrFail($id);

        Gate::authorize('view', $attendanceList);

        $attendanceList = $this->service->load($attendanceList);

        return new AttendanceListResource($attendanceList);
    }

    public function update(
        AttendanceListRequest $request,
        int $id
    ) {
        $attendanceList = AttendanceList::query()
            ->findOrFail($id);

        Gate::authorize('update', $attendanceList);

        $validated = $request->validated();

        $dto = AttendanceListDTO::fromArray([
            'term_id' => $validated['term_id'] ?? $attendanceList->term_id,
            'group_id' => $validated['group_id'] ?? $attendanceList->group_id,
            'name' => $validated['name'] ?? $attendanceList->name,
            'description' => array_key_exists('description', $validated)
                ? $validated['description']
                : $attendanceList->description,
        ]);

        $attendanceList = $this->service->update(
            $attendanceList,
            $dto
        );

        return new AttendanceListResource($attendanceList);
    }

    public function destroy(int $id)
    {
        $attendanceList = AttendanceList::query()
            ->findOrFail($id);

        Gate::authorize('delete', $attendanceList);

        $this->service->delete($attendanceList);

        return response()->json([
            'message' => 'Attendance list deleted successfully.',
        ]);
    }
}
