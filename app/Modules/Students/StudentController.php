<?php

namespace App\Modules\Students;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class StudentController extends Controller
{
    /**
     * Relationships required by StudentResource.
     */
    private function studentRelations(): array
    {
        return [
            'school:id,name',
            'group:id,name',
        ];
    }

    /**
     * Apply coach visibility scope.
     *
     * Administrators can access all students.
     * Coaches can access students belonging to their assigned groups.
     */
    private function applyVisibilityScope(Builder $query): Builder
    {
        $user = request()->user();

        if ($user?->isCoach()) {
            $coachId = $user->coach?->id;

            $query->whereHas(
                'group.coaches',
                fn(Builder $query) => $query->whereKey($coachId ?? 0)
            );
        }

        return $query;
    }

    /**
     * Apply relationships and visibility scope to a student query.
     */
    private function studentQuery(): Builder
    {
        $query = Student::query()
            ->with($this->studentRelations());

        return $this->applyVisibilityScope($query);
    }

    /**
     * Display a paginated listing of students.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $students = QueryBuilder::for($this->studentQuery())
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, $value) {
                    $query->where(function (Builder $query) use ($value) {
                        $query->where('first_name', 'like', "%{$value}%")
                            ->orWhere('last_name', 'like', "%{$value}%")
                            ->orWhere('grade', 'like', "%{$value}%")
                            ->orWhereHas('school', function (Builder $query) use ($value) {
                                $query->where('name', 'like', "%{$value}%");
                            })
                            ->orWhereHas('group', function (Builder $query) use ($value) {
                                $query->where('name', 'like', "%{$value}%");
                            });
                    });
                }),
                AllowedFilter::exact('school_id'),
                AllowedFilter::exact('group_id'),
                AllowedFilter::exact('gender'),
                AllowedFilter::exact('grade'),
            )
            ->allowedSorts(
                'first_name',
                'last_name',
                'grade',
                'date_of_birth',
                'created_at',
                'updated_at',
            )
            ->defaultSort('first_name', 'last_name')
            ->paginate($request->integer('per_page', 10));

        $students->through(
            fn($student) => new StudentResource($student)
        );

        return response()->json($students);
    }

    /**
     * Display the specified student.
     */
    public function show(string|int $id)
    {
        $student = $this->studentQuery()->findOrFail($id);

        $this->authorize('view', $student);

        return new StudentResource($student);
    }

    /**
     * Store a newly created student.
     */
    public function store(StudentRequest $request)
    {
        $this->authorize('create', Student::class);

        return $this->saveRecord(
            $request->validated(),
            StudentDTO::class,
            fn($dto) => StudentService::create($dto),
            'Student created successfully.',
            fn($student) => new StudentResource($student)
        );
    }

    /**
     * Update the specified student.
     */
    public function update(StudentRequest $request, string|int $id)
    {
        $student = Student::findOrFail($id);

        $this->authorize('update', $student);

        return $this->saveRecord(
            $request->validated(),
            StudentDTO::class,
            fn($dto) => StudentService::update($student, $dto),
            'Student updated successfully.',
            fn($student) => new StudentResource($student)
        );
    }

    /**
     * Remove the specified student.
     */
    public function destroy(string|int $id)
    {
        $student = Student::findOrFail($id);

        $this->authorize('delete', $student);

        return $this->execute(function () use ($student) {
            StudentService::delete($student);

            return $this->success('Student deleted successfully.');
        });
    }

    /**
     * Student options.
     */
    public function options(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $query = Student::forOptions(
            $request->integer('group_id') ?: null
        );

        $this->applyVisibilityScope($query);

        return response()->json($query->get());
    }
}
