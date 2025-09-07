<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Category;

class BlogController extends Controller
{
    public function index()
    {
        // Bài viết đã publish
        $posts = Post::where('is_published', 1)
            ->latest()
            ->paginate(9);

        // CHỈ lấy category cấp 1 để render menu, kèm children
        $categories = Category::with('childs')
            ->where(function ($q) {
                $q->whereNull('parent_id')->orWhere('parent_id', 0);
            })
            ->orderBy('categoryname')
            ->get();

        return view('customer.blog.index', compact('posts', 'categories'));
    }

    public function show(string $slug)
    {
        // Bài viết đã publish theo slug
        $post = Post::where('is_published', 1)
            ->where('slug', $slug)
            ->firstOrFail();

        // CHỈ category cấp 1 để giữ menu đúng như các trang khác
        $categories = Category::with('childs')
            ->where(function ($q) {
                $q->whereNull('parent_id')->orWhere('parent_id', 0);
            })
            ->orderBy('categoryname')
            ->get();

        return view('customer.blog.show', compact('post', 'categories'));
    }
}
