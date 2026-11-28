<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class Record
{

    public static function create(string $model, array $dto)
    {
        return DB::transaction(function () use ($dto, $model) {
            return $model::create($dto);
        });
    }


    public static function update(
        string $model,
        string|int $id,
        array $data,
        ?callable $beforeUpdate = null
    ) {
        $newImagePath = null;

        try {
            return DB::transaction(
                function () use (
                    $model,
                    $id,
                    $data,
                    $beforeUpdate,
                    &$newImagePath
                ) {
                    $record = $model::findOrFail($id);
                    $oldImagePath = $record->image_url ?? null;

                    if ($beforeUpdate) {
                        $data = $beforeUpdate($record, $data);
                    }

                    $candidateImagePath = $data['image_url'] ?? null;

                    if (
                        filled($candidateImagePath)
                        && $candidateImagePath !== $oldImagePath
                    ) {
                        $newImagePath = $candidateImagePath;
                    }

                    $record->update($data);

                    return $record->fresh();
                }
            );
        } catch (Throwable $exception) {
            // The database update failed; remove any new replacement
            // image so it does not remain orphaned on public storage.
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }
    }


    public static function delete(
        string $model,
        string|int $id,
    ): bool {
        return DB::transaction(function () use (
            $model,
            $id,
        ) {
            $record = $model::findOrFail($id);
            if ($record->image_url) {
                Storage::disk('public')->delete(
                    $record->image_url
                );
            }
            return $record->delete();
        });
    }



    public static function transaction(callable $callback)
    {
        return DB::transaction($callback);
    }
}
