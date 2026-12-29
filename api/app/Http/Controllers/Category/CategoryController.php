<?php

namespace App\Http\Controllers\Category;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    public function index(): array
    {
        return $this->service->list();
    }

    public function store(CategoryRequest $request)
    {
        return response()->json($this->service->create($request->validated()), 201);
    }
}
