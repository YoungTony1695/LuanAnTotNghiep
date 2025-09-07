<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;      // <-- QUAN TRỌNG
use App\Models\Product;

class ProductController extends Controller
{
    // GET /api/v1/products  (giữ nguyên nếu bạn đã có)
    public function index()
    {
        return response()->json(Product::paginate(12));
    }

    // GET /api/v1/products/{id}
    public function show($id)
    {
        $p = Product::findOrFail($id);
        return response()->json($p);
    }

    // GET /api/v1/products/{id}/related?by=category|brand&limit=6
    public function related(Request $r, $id)
    {
        $by    = $r->query('by', 'category'); // category|brand
        $limit = (int) $r->query('limit', 6);

        $product = Product::findOrFail($id);

        $query = Product::query()->where('id', '!=', $product->id);

        if ($by === 'brand' && !empty($product->brand_id)) {
            $query->where('brand_id', $product->brand_id);
        } else {
            $query->where('category_id', $product->category_id);
        }

        $related = $query
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get([
                'id','category_id','brand_id','productname','price','price_sale',
                'slug','image_1','image_2','created_at','updated_at'
            ]);

        return response()->json([
            'base'    => [
                'id'          => $product->id,
                'category_id' => $product->category_id,
                'brand_id'    => $product->brand_id,
            ],
            'by'      => $by,
            'results' => $related,
        ]);
    }

    // GET /api/v1/products/best-sellers?limit=8
   public function bestSellers(Request $r)
{
    $limit = (int) $r->query('limit', 8);
    $limit = max(1, min($limit, 50)); // Giới hạn an toàn

    // Join 3 bảng để lấy product_id và tổng quantity
    $tops = DB::table('order_details as od')
        ->join('product_details as pd', 'pd.id', '=', 'od.product_detail_id')
        ->join('products as p', 'p.id', '=', 'pd.product_id')
        ->select('p.id as product_id', DB::raw('SUM(od.quantity) as total_qty'))
        ->groupBy('p.id')
        ->orderByDesc('total_qty')
        ->limit($limit)
        ->get();

    if ($tops->isEmpty()) {
        return response()->json(['by' => 'best_sellers', 'results' => []]);
    }

    $ids = $tops->pluck('product_id')->all();
    $products = Product::whereIn('id', $ids)->get([
        'id','category_id','brand_id','productname','price','price_sale',
        'slug','image_1','image_2','created_at','updated_at'
    ]);

    // Map giữ thứ tự theo tổng bán
    $map = $products->keyBy('id');
    $results = [];
    foreach ($tops as $row) {
        if (isset($map[$row->product_id])) {
            $p = $map[$row->product_id];
            $p->total_qty = (int) $row->total_qty;
            $results[] = $p;
        }
    }

    return response()->json([
        'by'      => 'best_sellers',
        'results' => $results,
    ]);
}

}
