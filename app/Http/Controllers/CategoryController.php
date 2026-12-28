<?php

namespace App\Http\Controllers;
use App\Traits\ApiResponseTrait;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class CategoryController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query =Category::query()->withCount('books');

        if($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('name', 'like', "%{$search}%");
        }
        $categories = $query->latest()->grt();
        return $this->successResponse($categories,'Categories retrieved successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated=$request->validate(['name'=>'required|string|max:255|unique:categories,name']);
        $category=Category::create($validated);
        return $this->successResponse($category, 'Category created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        $category->loadCount('books');
        return $this->successResponse($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $validated=$request->validate(['name'=>['required','string','max:255',Rule::unique('categories', 'name')->ignore($category->id),],]);
        $category->update($validated);
        return $this->successResponse($category->fresh(), 'Category updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        if($category->books()->exists()){
            return $this->errorResponse('Cannot delete category while it still has books.',422);
        }
        $category->delete();
        return $this->successResponse(null, 'Category deleted successfully');
    }
}
