<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Favorite;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\Auth;



class FavoriteController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request)
    {
        $favorites = Favorite::with('book.category')->where('user_id', $request->user()->id)->latest()->get();
        return $this->successResponse($favorites, 'Favorites retrieved successfully');
    }

    public function toggle(Request $request,Book $book)
    {
        $userId=$request->user()->id;
        $favorite=Favorite::query()->where('user_id',$userId)->where('book_id',$book->id)->first();
        if($favorite){
            $favorite->delete();
            return $this->successResponse(['favorited' => false], 'Book removed from favorites');
        }else{
            Favorite::create(['user_id'=>$userId,'book_id'=>$book->id]);
            return $this->successResponse(['favorited' => true], 'Book added to favorites',201);
        }
    }
}
