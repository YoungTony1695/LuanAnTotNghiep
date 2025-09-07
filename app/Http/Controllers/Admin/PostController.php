<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index()
    {
         $posts = Post::orderBy('id', 'asc')->paginate(12);

        return view('admin.post.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.post.create');
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'title'        => ['required', 'max:255'],
            'slug'         => ['nullable', 'max:255', 'unique:posts,slug'],
            'excerpt'      => ['nullable', 'max:300'],
            'content'      => ['nullable'],
            'thumbnail'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        // Slug (auto và unique)
        $slug = $data['slug'] ?: Str::slug($data['title']);
        $base = $slug; $i = 1;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;

        // Tác giả (admin hiện tại)
        $data['user_id'] = Auth::guard('admin')->id();

        // Ảnh đại diện: LƯU DƯỚI DẠNG TƯƠNG ĐỐI "posts/xxx.jpg"
        if ($r->hasFile('thumbnail')) {
            $path = $r->file('thumbnail')->store('posts', 'public'); // storage/app/public/posts
            $data['thumbnail'] = $path; // ví dụ: "posts/abc.jpg"
        }

        // Publish flag
        $data['is_published'] = $r->boolean('is_published');

        Post::create($data);

        return redirect()->route('admin.post.index')->with('success', 'Created');
    }

    public function edit(Post $post)
    {
        return view('admin.post.edit', compact('post'));
    }

    public function update(Request $r, Post $post)
    {
        $data = $r->validate([
            'title'        => ['required', 'max:255'],
            'slug'         => ['nullable', 'max:255', "unique:posts,slug,{$post->id}"],
            'excerpt'      => ['nullable', 'max:300'],
            'content'      => ['nullable'],
            'thumbnail'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        // Slug (auto + unique trừ bản ghi hiện tại)
        $slug = $data['slug'] ?: Str::slug($data['title']);
        $base = $slug; $i = 1;
        while (Post::where('slug', $slug)->where('id', '!=', $post->id)->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;

        // Ảnh: xoá cũ (nếu có) + lưu mới theo dạng tương đối
        if ($r->hasFile('thumbnail')) {
            if ($post->thumbnail) {
                // Hỗ trợ cả dữ liệu cũ dạng "/storage/xxx" lẫn "xxx"
                $old = ltrim(str_replace('/storage/', '', $post->thumbnail), '/');
                Storage::disk('public')->delete($old);
            }
            $path = $r->file('thumbnail')->store('posts', 'public');
            $data['thumbnail'] = $path; // "posts/abc.jpg"
        }

        $data['is_published'] = $r->boolean('is_published');

        $post->update($data);

        return redirect()->route('admin.post.index')->with('success', 'Updated');
    }

    public function destroy(Post $post)
    {
        if ($post->thumbnail) {
            $old = ltrim(str_replace('/storage/', '', $post->thumbnail), '/');
            Storage::disk('public')->delete($old);
        }
        $post->delete();

        return back()->with('success', 'Deleted');
    }
}
