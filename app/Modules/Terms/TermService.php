<?php

namespace App\Modules\Terms;

use App\Models\Term;
use Illuminate\Support\Facades\DB;

class TermService
{
    private function relations(): array
    {
        return [
            'attendanceLists.group',
        ];
    }

    public function create(TermDTO $dto): Term
    {
        return DB::transaction(function () use ($dto) {
            $term = Term::create(
                $dto->toTermTable()
            );

            return $term->load($this->relations());
        });
    }

    public function update(
        Term $term,
        TermDTO $dto
    ): Term {
        return DB::transaction(function () use ($term, $dto) {
            $term->update(
                $dto->toTermTable()
            );

            return $term->load($this->relations());
        });
    }

    public function delete(Term $term): bool
    {
        return DB::transaction(function () use ($term) {
            return (bool) $term->delete();
        });
    }

    public function load(Term $term): Term
    {
        return $term->load($this->relations());
    }
}
