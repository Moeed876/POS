<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\AbstractPaginator;

trait ApiResponses
{
    protected function ok(mixed $data = null, string $message = 'Operation successful', array $meta = []): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data, 'meta' => (object) $meta]);
    }

    protected function fail(string $message, int $status = 422, array $errors = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'errors' => (object) $errors], $status);
    }

    protected function paginated(AbstractPaginator $paginator, string $resourceClass, string $message = 'Operation successful'): JsonResponse
    {
        return $this->ok(
            $resourceClass::collection($paginator->getCollection())->resolve(request()),
            $message,
            [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => method_exists($paginator, 'total') ? $paginator->total() : null,
                    'last_page' => method_exists($paginator, 'lastPage') ? $paginator->lastPage() : null,
                ],
            ]
        );
    }
}
