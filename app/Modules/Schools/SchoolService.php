<?php

namespace App\Modules\Schools;

use App\Models\School;
use App\Support\Record;

class SchoolService
{
    /**
     * ---------------------------------------------------------------------------------
     * CREATE SCHOOL
     * ---------------------------------------------------------------------------------
     */

    public static function create(SchoolDTO $dto)
    {
        return Record::transaction(function () use ($dto) {
            return School::create(
                $dto->toSchoolTable()
            );
        });
    }

    /**
     * ---------------------------------------------------------------------------------
     * UPDATE SCHOOL
     * ---------------------------------------------------------------------------------
     */

    public static function update(
        SchoolDTO $dto,
        string|int $id
    ) {
        return Record::transaction(function () use ($dto, $id) {
            return Record::update(
                School::class,
                $id,
                $dto->toSchoolTable()
            );
        });
    }

    /**
     * ---------------------------------------------------------------------------------
     * DELETE SCHOOL
     * ---------------------------------------------------------------------------------
     */

    public static function delete(string|int $id)
    {
        return Record::transaction(function () use ($id) {
            return School::findOrFail($id)->delete();
        });
    }
}
