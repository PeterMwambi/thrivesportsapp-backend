<?php

namespace App\Modules\Students;

use App\Models\Student;
use App\Support\Record;

class StudentService
{
    /**
     * Create a student.
     */
    public static function create(StudentDTO $dto): Student
    {
        return Record::transaction(function () use ($dto) {
            $student = Student::create($dto->toStudentTable());

            return $student->load([
                'school:id,name',
                'group:id,name',
            ]);
        });
    }

    /**
     * Update a student.
     */
    public static function update(Student $student, StudentDTO $dto): Student
    {
        return Record::transaction(function () use ($student, $dto) {
            $student->update($dto->toStudentTable());

            return $student->refresh()
                ->load([
                    'school:id,name',
                    'group:id,name',
                ]);
        });
    }

    /**
     * Soft-delete a student.
     */
    public static function delete(Student $student): bool
    {
        return $student->delete();
    }
}
