<?php

namespace App\Modules\RecycleBin;

use App\Http\Controllers\Controller;


class RecycleBinController extends Controller
{
    /**
     * List deleted records.
     */
    public function index(RecycleBinRequest $request)
    {
        $dto = RecycleBinDTO::fromArray(
            $request->validated()
        );

        $records = app(RecycleBinService::class)->index($dto);

        $records->through(
            fn($item) => new RecycleBinResource($item)
        );

        return response()->json($records);
    }

    /**
     * Restore a deleted record.
     */
    public function restore(
        RecycleBinRequest $request,
        string $type,
        string|int $id
    ) {
        return $this->execute(function () use ($type, $id) {
            app(RecycleBinService::class)->restore($type, $id);

            return $this->success(
                'Record has been restored successfully.'
            );
        });
    }

    /**
     * Permanently delete a record.
     */
    public function destroy(
        RecycleBinRequest $request,
        string $type,
        string|int $id
    ) {
        return $this->execute(function () use ($type, $id) {
            app(RecycleBinService::class)->forceDelete($type, $id);

            return $this->success(
                'Record has been permanently deleted.'
            );
        });
    }

    /**
     * Empty the recycle bin.
     */
    public function empty(RecycleBinRequest $request)
    {
        return $this->execute(function () {
            $deletedCount = app(RecycleBinService::class)->empty();

            return $this->success(
                "{$deletedCount} records have been permanently deleted."
            );
        });
    }
}
