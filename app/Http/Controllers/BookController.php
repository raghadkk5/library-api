<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponseTrait;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Book;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query=Book::query()->with('category');
        if($request->filled('category-id')){
            $query->where('category-id',$request->integer('category-id'));
        }
        if($request->filled('search')){
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search){
                $q->where('title','like',"%{$search}%")
                ->orWhere('author','like',"%{$search}%")
                ->orWhereHas('category',function ($cat) use ($search){
                    $cat->where('name','like',"%{$search}%");
                });
            });
        }
        if($request->boolean('available')){
            $query->where('quantity','>',0);
        }
        $books = $query->latest()->paginate(15);
        return $this->successResponse($books,'Books retrieved successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated=$request->validate([
            'title'=>'required|string|max:255',
            'author'=>'required|string|max:255',
            'category_id'=>'required|exists:categories,id',
            'quantity'=>'required|integer|min:0',
            'price'=>'required|numeric|min:0',
            'description'=>'nullable|string',
            'image'=>'nullable|image|max:2048',
        ]);

        if($request->hasFile('image')){
            $validated['image']=$request->file('image')->store('books','public');
        }

        $book=Book::create($validated)->load('category');
        return $this->successResponse($book, 'Book created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        $book->load('category');
        return $this->successResponse($book,'Book retrieved successfully');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Book $book)
    {
        $validated=$request->validate([
            'title'=>'required|string|max:255',
            'author'=>'required|string|max:255',
            'category_id'=>'required|exists:categories,id',
            'quantity'=>'required|integer|min:0',
            'price'=>'required|numeric|min:0',
            'description'=>'nullable|string',
            'image'=>'nullable|image|max:2048',
        ]);

        if($request->hasFile('image')){
            if($book->image){
                Storage::disk('public')->delete($book->image);
            }
            $validated['image']=$request->file('image')->store('books','public');
        }
        $book->update($validated);
        return $this->successResponse($book->fresh(), 'Book updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        if($book->image){
            Storage::disk('public')->delete($book->image);
        }
        $book->delete();
        return $this->successResponse(null, 'Book deleted successfully');
    }
}
