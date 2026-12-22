<?php

namespace App\Modules\AttendanceStudents;

use App\Models\AttendanceList;
use App\Models\AttendanceStudent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class AttendanceStudentController
{
    /**
     * Build the attendance student query.
     */
    private function attendanceStudentQuery(): QueryBuilder
    {
        $user = Auth::user();

        $query = AttendanceStudent::query()
            ->with([
                'attendanceList.term',
                'attendanceList.group.school',
                'recordedBy',
            ]);

        // Coaches can only access attendance for groups they are assigned to.
        if ($user instanceof User && $user->role === 'coach') {
            $coach = $user->coach;

            if ($coach) {
                $query->whereHas(
                    'attendanceList.group.coaches',
                    function ($query) use ($coach) {
                        $query->whereKey($coach->id);
                    }
                );
            }
        }

        return QueryBuilder::for($query)
            ->allowedFilters(
                AllowedFilter::exact('attendance_list_id'),
                AllowedFilter::exact('date'),
                AllowedFilter::callback('search', function (Builder $query, $value) {
                    $search = trim((string) $value);

                    if ($search === '') {
                        return;
                    }

                    $query->where(function (Builder $query) use ($search) {
                        $query
                            ->whereDate('date', 'like', "%{$search}%")
                            ->orWhereHas('attendanceList', function (Builder $query) use ($search) {
                                $query
                                    ->where('name', 'like', "%{$search}%")
                                    ->orWhereHas('group', function (Builder $query) use ($search) {
                                        $query->where('name', 'like', "%{$search}%");
                                    });
                            });
                    });
                }),
                // Find attendance records where the student was
                // either Present or Absent.
                AllowedFilter::callback(
                    'student_id',
                    function (Builder $query, $value) {
                        $studentId = (int) $value;

                        $query->where(function (Builder $query) use ($studentId) {
                            $query
                                ->whereJsonContains(
                                    'students->present',
                                    ['id' => $studentId]
                                )
                                ->orWhereJsonContains(
                                    'students->absent',
                                    ['id' => $studentId]
                                );
                        });
                    }
                ),
            )
            ->allowedSorts(
                'date',
                'created_at',
                'updated_at',
            )
            ->defaultSort('-date');
    }

    /**
     * Display attendance records.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', AttendanceStudent::class);

        $attendanceStudents = $this->attendanceStudentQuery()
            ->paginate($request->integer('per_page', 10))
            ->appends($request->query());

        return AttendanceStudentResource::collection($attendanceStudents);
    }

    /**
     * Store a new attendance record.
     */
    public function store(AttendanceStudentRequest $request)
    {
        Gate::authorize('create', AttendanceStudent::class);

        $validated = $request->validated();

        $attendanceList = AttendanceList::findOrFail(
            $validated['attendance_list_id']
        );

        Gate::authorize('createForList', [
            AttendanceStudent::class,
            $attendanceList,
        ]);

        $dto = AttendanceStudentDTO::fromArray($validated);

        $attendanceStudent = app(AttendanceStudentService::class)->create(
            $dto,
            Auth::id()
        );

        return new AttendanceStudentResource($attendanceStudent);
    }

    /**
     * Display a specific attendance record.
     */
    public function show(int $id)
    {
        $attendanceStudent = AttendanceStudent::findOrFail($id);

        Gate::authorize('view', $attendanceStudent);

        $attendanceStudent = app(AttendanceStudentService::class)
            ->load($attendanceStudent);

        return new AttendanceStudentResource($attendanceStudent);
    }

    /**
     * Update an attendance record.
     */
    public function update(AttendanceStudentRequest $request, int $id)
    {
        $attendanceStudent = AttendanceStudent::findOrFail($id);

        Gate::authorize('update', $attendanceStudent);

        $validated = $request->validated();

        $attendanceListId = (int) (
            $validated['attendance_list_id']
            ?? $attendanceStudent->attendance_list_id
        );

        // An existing attendance record cannot be moved to another list.
        if ($attendanceListId !== (int) $attendanceStudent->attendance_list_id) {
            return response()->json([
                'message' => 'An attendance record cannot be moved to another attendance list.',
                'errors' => [
                    'attendance_list_id' => [
                        'The attendance list cannot be changed.',
                    ],
                ],
            ], 422);
        }

        $validated['attendance_list_id'] = $attendanceStudent->attendance_list_id;

        $dto = AttendanceStudentDTO::fromArray($validated);

        $updatedAttendanceStudent = app(AttendanceStudentService::class)
            ->update($dto, $attendanceStudent);

        return new AttendanceStudentResource($updatedAttendanceStudent);
    }

    /**
     * Export an attendance session as PDF.
     */
    public function export(int $id): Response
    {
        $attendanceStudent = $this->attendanceStudentQuery()
            ->findOrFail($id);

        Gate::authorize('view', $attendanceStudent);

        return app(AttendanceStudentService::class)
            ->export($attendanceStudent);
    }

    /**
     * Delete an attendance record.
     */
    public function destroy(int $id)
    {
        $attendanceStudent = AttendanceStudent::findOrFail($id);

        Gate::authorize('delete', $attendanceStudent);

        app(AttendanceStudentService::class)->delete($attendanceStudent);

        return response()->json([
            'message' => 'Attendance record deleted successfully.',
        ]);
    }
}
