<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Http\Services\Category\CategoryService;
use App\Http\Services\Product\ProductService;
use App\Http\Services\Brand\BrandService;
use App\Models\ProductDetail;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShopController extends Controller
{
    protected $categoryService;
    protected $productService;
    protected $brandService;

    public function __construct(
        CategoryService $categoryService,
        ProductService $productService,
        BrandService $brandService
    ){
        $this->categoryService = $categoryService;
        $this->productService  = $productService;
        $this->brandService    = $brandService;
    }
    
    public function index(Request $request){
        $categories        = $this->categoryService->getParent();
        $products          = $this->productService->getProductOnIndex($request);
        $brands            = $this->brandService->getAll();
        $topViewedProducts = Product::orderByDesc('view_count')->limit(3)->get();

        return view('customer.main.shop', compact('categories','products','brands','topViewedProducts'));
    }

    public function showProductByCategory($category_slug, Request $request){
        $categories        = $this->categoryService->getParent();
        $brands            = $this->brandService->getAll();
        $products          = $this->productService->getProductByCategory($category_slug, $request);
        $topViewedProducts = Product::orderByDesc('view_count')->limit(3)->get();

        return view('customer.main.shop', compact('categories','products','brands','topViewedProducts'));
    }

 public function showProductDetail($product_slug){
    $categories = $this->categoryService->getParent();
    $product = $this->productService->getProductBySlug($product_slug);
    $relatedProducts = $this->productService->getRelatedProduct($product->category_id);

    // Lấy danh sách đánh giá theo sản phẩm
    $reviews = $product->reviews()->latest()->paginate(5);

    $productDetails = array();
    foreach($product->productDetail as $item){
        $productDetails[] = array(
            'colorImg_1' => $item->colorImg_1,
            'colorImg_2' => $item->colorImg_2,
            'color' => $item->color
        );                                               
    }
    // loại bỏ phần tử trùng nhau
    $productDetails = array_map("unserialize", array_unique(array_map("serialize", $productDetails)));

    return view('customer.main.product_detail', compact(
        'categories',
        'product',
        'relatedProducts',
        'productDetails',
        'reviews' // <- thêm cái này
    ));
}


    public function getSize(Request $request){
        if ($request->ajax()){
            $data = $request->all();
            $productDetails = ProductDetail::where('product_id', $data['product_id'])
                                ->where('color', $data['color'])
                                ->where('quantity','>', 0)
                                ->get();
            return $productDetails;
        }
    }

    public function buyNow(Request $request)
    {
        // 1) Validate dữ liệu gửi lên
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'size'       => 'required|string',
            'color'      => 'required|string',
            'quantity'   => 'required|integer|min:1',
        ]);

        // 2) Lấy product & chi tiết theo (color, size)
        $product = Product::findOrFail($request->product_id);

        $detail = ProductDetail::where('product_id', $product->id)
            ->where('color', $request->color)
            ->where('size',  $request->size)
            ->first();

        if (!$detail) {
            return back()->with('error', 'This color/tier is not available.');
        }

        if ($detail->quantity < (int)$request->quantity) {
            return back()->with('error', 'Exceeded the number of products in stock.');
        }

        // 3) Thêm vào giỏ ở SESSION (KHÔNG xoá món cũ)
        //    Dùng product_detail_id làm key để tiện update/xoá sau này
        $cart = Session::get('cart', []); // $cart là mảng các dòng hàng

        $rowId = (string)$detail->id; // khoá duy nhất cho 1 biến thể
        if (isset($cart[$rowId])) {
            $cart[$rowId]['quantity'] += (int)$request->quantity;
        } else {
            $cart[$rowId] = [
                'row_id'     => $rowId,
                'product_id' => $product->id,
                'name'       => $product->productname,
                'slug'       => $product->slug,
                'price'      => (float)$product->price_sale,
                'color'      => $request->color,
                'size'       => $request->size,
                'quantity'   => (int)$request->quantity,
                'image'      => optional(
                                    ProductDetail::where('product_id',$product->id)
                                        ->where('color',$request->color)->first()
                                )->colorImg_1 ?? $product->image_1 ?? null,
            ];
        }

        // 4) Tính lại tổng số lượng & tạm tính (nếu bạn cần hiển thị ở header)
        $count = 0; $subTotal = 0.0;
        foreach ($cart as $line) {
            $count    += (int)$line['quantity'];
            $subTotal += (float)$line['price'] * (int)$line['quantity'];
        }

        Session::put('cart', $cart);
        Session::put('cart_count', $count);
        Session::put('cart_subtotal', $subTotal);

        // 5) Nếu là Ajax thì trả count, còn submit form thì redirect thẳng Checkout
        if ($request->ajax()) {
            return response()->json($count);
        }

        return redirect('/checkout');
    }

    public function suggest(\Illuminate\Http\Request $request)
{
    $q = trim((string) $request->get('q', ''));
    if ($q === '') {
        return response()->json(['items' => []]);
    }

    $limit = 8;

    // ===== Lấy sản phẩm theo từ khoá =====
    $qb = DB::table('products')->select('id');

    // Các cột có thể có trong DB (tuỳ dự án)
    foreach (['name','title','productname','slug','sku','price','price_sale','image_1','image'] as $c) {
        if (Schema::hasColumn('products', $c)) {
            $qb->addSelect($c);
        }
    }

    $qb->where(function ($w) use ($q) {
        // tìm theo tên
        foreach (['name','title','productname'] as $c) {
            if (Schema::hasColumn('products', $c)) {
                $w->orWhere($c, 'like', "%{$q}%");
            }
        }
        // thêm SKU / slug nếu có
        foreach (['sku','slug'] as $c) {
            if (Schema::hasColumn('products', $c)) {
                $w->orWhere($c, 'like', "%{$q}%");
            }
        }
        // cho phép gõ ID
        if (ctype_digit($q) && Schema::hasColumn('products', 'id')) {
            $w->orWhere('id', (int) $q);
        }
    })
    ->limit($limit);

    $rows = $qb->get();

    // Build JSON “items”
    $items = [];
    foreach ($rows as $r) {
        // label (tên)
        $label = $r->name ?? $r->title ?? $r->productname ?? ('#'.$r->id);

        // sub (giá)
        $price = $r->price   ?? null;
        $sale  = $r->price_sale ?? null;
        $sub   = '';
        if (isset($sale) && (float)$sale > 0) {
            $sub = '$'.number_format((float)$sale,2).' (sale)'; 
        } elseif (isset($price)) {
            $sub = '$'.number_format((float)$price,2);
        }

        // thumb
        $thumb = $r->image_1 ?? ($r->image ?? null);
        if ($thumb && !preg_match('#^https?://#i', $thumb) && strpos($thumb,'/') !== 0) {
            $thumb = asset($thumb);
        }

        // url: ưu tiên slug.html; nếu không có slug thì fallback về /shop?q=...
        if (!empty($r->slug)) {
            $url = url($r->slug . '.html');
        } else {
            $url = url('/shop') . '?q=' . urlencode($label);
        }

        $items[] = [
            'type'  => 'product',
            'id'    => $r->id,
            'label' => $label,
            'sub'   => $sub,
            'url'   => $url,
            'thumb' => $thumb,
        ];
    }

    return response()->json(['items' => $items]);
}
}
