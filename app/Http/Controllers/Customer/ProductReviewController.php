<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductReviewController extends Controller
{
    public function store(Request $req, Product $product)
    {
        $data = $req->validate([
            'rating'       => 'required|integer|min:0|max:5',
            'comment'      => 'required|string|min:5',
            'author_name'  => 'nullable|string|max:100',
            'author_email' => 'nullable|email|max:150',
        ]);

        DB::transaction(function () use ($data, $product) {
            $review = ProductReview::create([
                'product_id'   => $product->id,
                'user_id'      => Auth::id(),
                'author_name'  => $data['author_name']  ?? (Auth::user()->name ?? null),
                'author_email' => $data['author_email'] ?? (Auth::user()->email ?? null),
                'rating'       => $data['rating'],
                'comment'      => $data['comment'],
                'status'       => 'approved',
            ]);

            $stats = ProductReview::where('product_id', $product->id)
                        ->where('status','approved')
                        ->selectRaw('COUNT(*) c, COALESCE(AVG(rating),0) a')
                        ->first();

            $product->forceFill([
                'rating_avg'   => round($stats->a, 2),
                'rating_count' => (int)$stats->c,
            ])->save();

            $review->update([
                'admin_reply' => 'Thank you for your review! We will contact you as soon as possible to improve our products and services. Please leave your phone number or email ! ☕',
                'replied_by'  => 1,
                'replied_at'  => now(),
            ]);
        });

        return back()->with('success', '✅Your review has been submitted. Thank you!');
    }
}
