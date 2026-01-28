<?php

namespace Tests\Unit;

use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;
use Mockery;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_success_response_with_data_and_message(): void
    {
        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with([
                'success' => true,
                'data' => ['key' => 'value'],
                'message' => 'Success message',
            ], 200)
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('successResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, ['key' => 'value'], 'Success message');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_success_response_without_data(): void
    {
        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with([
                'success' => true,
                'message' => 'Success message',
            ], 200)
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('successResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, null, 'Success message');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_success_response_with_custom_status_code(): void
    {
        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with([
                'success' => true,
                'data' => ['id' => 1],
            ], 201)
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('successResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, ['id' => 1], null, 201);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_paginated_response_with_length_aware_paginator(): void
    {
        $items = Collection::make([['id' => 1], ['id' => 2]]);
        $paginator = new LengthAwarePaginator($items, 10, 2, 1);

        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with(Mockery::on(function ($response) {
                return $response['success'] === true
                    && isset($response['data'])
                    && isset($response['meta'])
                    && $response['meta']['page'] === 1
                    && $response['meta']['per_page'] === 2
                    && $response['meta']['total'] === 10;
            }))
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('paginatedResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, $paginator, 'Items retrieved');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_paginated_response_with_resource_collection(): void
    {
        $items = Collection::make([['id' => 1], ['id' => 2]]);
        $paginator = new LengthAwarePaginator($items, 10, 2, 1);
        $collection = new ResourceCollection($paginator);

        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with(Mockery::on(function ($response) {
                return $response['success'] === true
                    && isset($response['data'])
                    && isset($response['meta']);
            }))
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('paginatedResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, $collection);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_error_response(): void
    {
        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with([
                'success' => false,
                'error' => [
                    'code' => 'ERROR_CODE',
                    'message' => 'Error message',
                ],
            ], 400)
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('errorResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, 'ERROR_CODE', 'Error message', 400);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }

    public function test_error_response_with_custom_status_code(): void
    {
        $jsonResponse = Mockery::mock(\Illuminate\Http\JsonResponse::class);

        Response::shouldReceive('json')
            ->once()
            ->with([
                'success' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Resource not found',
                ],
            ], 404)
            ->andReturn($jsonResponse);

        $controller = new class {
            use \App\Http\Responses\ApiResponse;
        };

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('errorResponse');
        $method->setAccessible(true);

        $response = $method->invoke($controller, 'NOT_FOUND', 'Resource not found', 404);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
    }
}
