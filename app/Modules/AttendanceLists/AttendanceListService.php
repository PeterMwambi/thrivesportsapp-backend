<?php

namespace App\Modules\AttendanceLists;

use App\Models\AttendanceList;
use Illuminate\Support\Facades\DB;

class AttendanceListService
{
    private function relations(): array
    {
        return [
            'term',
            'group.school',
            'createdBy',
            'attendanceStudents',
        ];
    }

    public function create(
        AttendanceListDTO $dto,
        int $createdBy
    ): AttendanceList {
        return DB::transaction(function () use ($dto, $createdBy) {
            $attendanceList = AttendanceList::create([
                ...$dto->toAttendanceListTable(),
                'created_by' => $createdBy,
            ]);

            return $attendanceList->load($this->relations());
        });
    }

    public function update(
        AttendanceList $attendanceList,
        AttendanceListDTO $dto
    ): AttendanceList {
        return DB::transaction(function () use ($attendanceList, $dto) {
            $attendanceList->update(
                $dto->toAttendanceListTable()
            );

            return $attendanceList->load($this->relations());
        });
    }

    public function delete(AttendanceList $attendanceList): bool
    {
        return DB::transaction(function () use ($attendanceList) {
            return (bool) $attendanceList->delete();
        });
    }

    public function load(AttendanceList $attendanceList): AttendanceList
    {
        return $attendanceList->load($this->relations());
    }
}
