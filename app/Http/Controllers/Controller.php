<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;
    /**
     * Response success message
     * @param string $message
     * @param mixed $data
     * @param int $status
     * @return array
     */
    protected function success(string $message,  mixed $data = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $status);
    }

    /**
     * Response error message
     * @param string $message
     * @param int $status
     * @return array
     */
    protected function error(string $message, int $status = 422)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }

    /**
     * Execute Request
     * @param callable $callback
     * @return string|array|void
     */

    /**
     * Execute an action and handle unexpected exceptions.
     */
    protected function execute(callable $callback)
    {
        try {
            return $callback();
        } catch (
            ValidationException |
            AuthenticationException |
            AuthorizationException |
            ModelNotFoundException |
            HttpExceptionInterface $e
        ) {
            // Allow Laravel to handle expected HTTP exceptions.
            throw $e;
        } catch (QueryException $e) {
            Log::error('Database operation failed.', [
                'exception' => $e,
            ]);

            return $this->error(
                'A database error occurred. Please try again later.',
                500
            );
        } catch (Throwable $e) {
            Log::error('Unexpected application error.', [
                'exception' => $e,
            ]);

            return $this->error(
                'An unexpected error occurred. Please try again later.',
                500
            );
        }
    }

    /**
     * Create a new database record.
     *
     * @param array $validated
     * @param string $dtoClass
     * @param callable $action
     * @param callable|string $message
     * @param callable|null $responseData
     */
    protected function saveRecord(
        array $validated,
        string $dtoClass,
        callable $action,
        callable|string $message,
        ?callable $responseData = null,
    ) {
        return $this->execute(function () use (
            $validated,
            $dtoClass,
            $action,
            $message,
            $responseData,
        ) {
            $dto = $dtoClass::fromArray($validated);
            $record = $action($dto);

            $successMessage = is_callable($message)
                ? $message($record)
                : $message;

            $data = $responseData
                ? $responseData($record)
                : null;

            return $this->success($successMessage, $data);
        });
    }



    /**
     * Update an existing database record using validated partial data.
     */
    protected function updateRecord(
        array $validated,
        callable $action,
        callable|string $message
    ) {
        return $this->execute(function () use (
            $validated,
            $action,
            $message
        ) {
            $record = $action($validated);

            $successMessage = is_callable($message)
                ? $message($record)
                : $message;

            return $this->success($successMessage);
        });
    }



    protected function deleteRecord(Request $request, string|object $serviceClass, int|string $id, string $message)
    {
        return $this->execute(function () use ($request, $serviceClass, $message, $id) {
            $request->validated();
            $serviceClass::delete($id);
            return $this->success($message);
        });
    }
}
