<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductListRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    use ApiResponse;

    /**
     * Get local product list with pagination.
     */
    public function index(ProductListRequest $request): JsonResponse
    {
        $perPage = (int) $request->validated('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $query = Product::query()->with('provider');

        if ($request->has('provider_id')) {
            $query->where('provider_id', $request->validated('provider_id'));
        }

        if ($request->has('search')) {
            $search = $request->validated('search');
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(description) LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }

        $sortBy = $request->validated('sort_by', 'created_at');
        $sortDirection = $request->validated('sort_direction', 'desc');

        $products = $query->orderBy($sortBy, $sortDirection)->paginate($perPage);

        return $this->paginatedResponse(
            ProductResource::collection($products),
            'Products retrieved successfully',
            $sortBy,
            $sortDirection
        );
    }
}
