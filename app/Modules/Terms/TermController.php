<?php

namespace App\Modules\Terms;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class TermController extends Controller
{
    public function __construct(
        private readonly TermService $service
    ) {}

    private function termRelations(): array
    {
        return [
            'attendanceLists.group:id,name',
        ];
    }

    private function termQuery(): Builder
    {
        return Term::query()
            ->with($this->termRelations());
    }

    public function index(Request $request)
    {
        $terms = QueryBuilder::for(Term::query())
            ->withCount('attendanceLists')
            ->allowedFilters(
                AllowedFilter::callback('search', function (
                    Builder $query,
                    $value
                ) {
                    $query->where(function (Builder $query) use ($value) {
                        $query
                            ->where('name', 'like', "%{$value}%")
                            ->orWhere('description', 'like', "%{$value}%");
                    });
                }),

                AllowedFilter::exact('year'),
                AllowedFilter::exact('status'),
            )
            ->allowedSorts(
                'name',
                'year',
                'start_date',
                'end_date',
                'status',
                'created_at',
                'updated_at',
            )
            ->defaultSort('-year', 'start_date')
            ->paginate($request->integer('per_page', 10));

        return response()->json($terms);
    }

    public function show(int $id)
    {
        $term = $this->termQuery()
            ->withCount('attendanceLists')
            ->findOrFail($id);

        return new TermResource($term);
    }

    public function store(TermRequest $request)
    {
        $data = $request->validated();

        return $this->saveRecord(
            $data,
            TermDTO::class,
            fn(TermDTO $dto) => $this->service->create($dto),
            'Term created successfully.',
            fn(Term $term) => new TermResource(
                $this->termQuery()
                    ->withCount('attendanceLists')
                    ->findOrFail($term->id)
            )
        );
    }

    public function update(TermRequest $request, int $id)
    {
        $term = Term::findOrFail($id);

        $data = array_merge(
            $term->toArray(),
            $request->validated()
        );

        return $this->saveRecord(
            $data,
            TermDTO::class,
            fn(TermDTO $dto) => $this->service->update(
                $term,
                $dto
            ),
            'Term updated successfully.',
            fn(Term $term) => new TermResource(
                $this->termQuery()
                    ->withCount('attendanceLists')
                    ->findOrFail($term->id)
            )
        );
    }

    public function destroy(int $id)
    {
        return $this->execute(function () use ($id) {
            $term = Term::findOrFail($id);

            $this->service->delete($term);

            return $this->success(
                'Term deleted successfully.'
            );
        });
    }
}
