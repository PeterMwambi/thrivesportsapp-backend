<?php

namespace App\Modules\Groups;

use App\Models\Group;
use App\Support\Record;

class GroupService
{
    /**
     * Create a group and assign its coaches.
     */
    public static function create(GroupDTO $dto): Group
    {
        return Record::transaction(function () use ($dto) {
            $group = Group::create($dto->toGroupTable());

            // Assign coaches through the pivot table.
            $group->coaches()->sync($dto->coachIds());

            return $group->load([
                'school:id,name',
                'coaches.user:id,email',
            ])->loadCount('students');
        });
    }

    /**
     * Update a group and synchronize its coaches.
     */
    public static function update(Group $group, GroupDTO $dto): Group
    {
        return Record::transaction(function () use ($group, $dto) {
            $group->update($dto->toGroupTable());

            // Synchronize coach assignments.
            $group->coaches()->sync($dto->coachIds());

            return $group->refresh()
                ->load([
                    'school:id,name',
                    'coaches.user:id,email',
                ])
                ->loadCount('students');
        });
    }

    /**
     * Delete a group.
     */
    public static function delete(Group $group): bool
    {
        return $group->delete();
    }
}
