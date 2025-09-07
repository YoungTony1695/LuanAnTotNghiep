<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string)$request->get('q', ''));
        if ($q === '') {
            return redirect()->back()->with('error', 'Please enter a keyword.');
        }

        $limit = 10;

        /* ================= PRODUCTS ================= */
        $products = DB::table('products')
            ->where(function ($w) use ($q) {
                // Cho phép gõ ID
                if (ctype_digit($q) && Schema::hasColumn('products', 'id')) {
                    $w->orWhere('id', (int)$q);
                }
                // Tên sản phẩm – dò cột khả dĩ
                foreach (['name', 'title', 'productname'] as $col) {
                    if (Schema::hasColumn('products', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
                // Các cột khác nếu có
                foreach (['sku', 'slug', 'description'] as $col) {
                    if (Schema::hasColumn('products', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        /* ================= PRODUCT DETAILS ================= */
        $productDetails = DB::table('product_details')
            ->leftJoin('products', 'product_details.product_id', '=', 'products.id')
            ->select('product_details.*');

        // alias tên sản phẩm nếu bảng products có cột
        if (Schema::hasColumn('products', 'name')) {
            $productDetails->addSelect(DB::raw('products.name as product_name'));
        } elseif (Schema::hasColumn('products', 'title')) {
            $productDetails->addSelect(DB::raw('products.title as product_name'));
        } elseif (Schema::hasColumn('products', 'productname')) {
            $productDetails->addSelect(DB::raw('products.productname as product_name'));
        }

        // alias ảnh sản phẩm nếu có
        if (Schema::hasColumn('products', 'image')) {
            $productDetails->addSelect(DB::raw('products.image as product_image'));
        }
        if (Schema::hasColumn('products', 'image_1')) {
            $productDetails->addSelect(DB::raw('products.image_1 as product_image_1'));
        }

        // lọc theo q
        $productDetails = $productDetails
            ->where(function ($w) use ($q) {
                foreach (['color', 'size'] as $col) {
                    if (Schema::hasColumn('product_details', $col)) {
                        $w->orWhere('product_details.'.$col, 'like', "%{$q}%");
                    }
                }
                if (ctype_digit($q) && Schema::hasColumn('product_details', 'product_id')) {
                    $w->orWhere('product_details.product_id', (int)$q);
                }
            })
            ->limit($limit)
            ->get();

        /* ================= ORDERS ================= */
        $orders = DB::table('orders')
            ->where(function ($w) use ($q) {
                if (ctype_digit($q) && Schema::hasColumn('orders', 'id')) {
                    $w->orWhere('id', (int)$q);
                }
                foreach (['user_fullname', 'user_email', 'user_address', 'payment'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->orderByDesc(Schema::hasColumn('orders','created_at') ? 'created_at' : 'id')
            ->limit($limit)
            ->get();

        /* ================= USERS / CUSTOMERS ================= */
        $users = DB::table('users')
            ->where(function ($w) use ($q) {
                if (ctype_digit($q) && Schema::hasColumn('users', 'id')) {
                    $w->orWhere('id', (int)$q);
                }
                foreach (['fullname','name','email','address','phone','phonenumber'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->orderByDesc(Schema::hasColumn('users','created_at') ? 'created_at' : 'id')
            ->limit($limit)
            ->get();

        /* ================= CONTACTS ================= */
        $contacts = DB::table('contacts')
            ->where(function ($w) use ($q) {
                foreach (['first_name','last_name','email','phone','message','name'] as $col) {
                    if (Schema::hasColumn('contacts', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        /* ================= COUPONS ================= */
        $coupons = DB::table('coupons')
            ->where(function ($w) use ($q) {
                foreach (['code','type'] as $col) {
                    if (Schema::hasColumn('coupons', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        /* ================= SHIPPING RATES ================= */
        $shippingRates = DB::table('shipping_rates')
            ->where(function ($w) use ($q) {
                foreach (['province'] as $col) {
                    if (Schema::hasColumn('shipping_rates', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        /* ================= REVIEWS ================= */
        $reviews = DB::table('product_reviews')
            ->where(function ($w) use ($q) {
                foreach (['author_name','author_email','comment','admin_reply'] as $col) {
                    if (Schema::hasColumn('product_reviews', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
                if (ctype_digit($q) && Schema::hasColumn('product_reviews', 'product_id')) {
                    $w->orWhere('product_id', (int)$q);
                }
            })
            ->limit($limit)
            ->get();

        /* ================= CATEGORIES ================= */
        $categories = DB::table('categories')
            ->where(function ($w) use ($q) {
                foreach (['name','categoryname','slug'] as $col) {
                    if (Schema::hasColumn('categories', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        /* ================= BRANDS ================= */
        $brands = DB::table('brands')
            ->where(function ($w) use ($q) {
                foreach (['name','brandname','description','slug'] as $col) {
                    if (Schema::hasColumn('brands', $col)) {
                        $w->orWhere($col, 'like', "%{$q}%");
                    }
                }
            })
            ->limit($limit)
            ->get();

        return view('admin.search.results', compact(
            'q',
            'products','productDetails','orders','users',
            'contacts','coupons','shippingRates','reviews',
            'categories','brands'
        ));
    }

    /**
     * API gợi ý (JSON) cho autocomplete ở ô search admin.
     * GET /admin/search/suggest?q=...
     */
    public function suggest(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['items' => []]);
        }

        $limit = 5; // mỗi nhóm
        $items = [];

        /* ===== Products ===== */
        $pq = DB::table('products')->select('id');
        foreach (['name','title','productname','sku','slug','description','image_1','image'] as $c) {
            if (Schema::hasColumn('products', $c)) $pq->addSelect($c);
        }
        $pq->where(function ($w) use ($q) {
            if (ctype_digit($q) && Schema::hasColumn('products','id')) $w->orWhere('id', (int)$q);
            foreach (['name','title','productname','sku','slug','description'] as $c) {
                if (Schema::hasColumn('products', $c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })->limit($limit);
        $prods = $pq->get();
        foreach ($prods as $r) {
            $label = $r->name ?? $r->title ?? $r->productname ?? ('Product #'.$r->id);
            $sub   = isset($r->sku) ? ('SKU: '.$r->sku) : '';
            $thumb = null;
            if (!empty($r->image_1))      $thumb = $r->image_1;
            elseif (!empty($r->image))    $thumb = $r->image;
            if ($thumb && !preg_match('#^https?://#i', $thumb) && strpos($thumb,'/') !== 0) $thumb = asset($thumb);

            $items[] = [
                'type'  => 'product',
                'id'    => $r->id,
                'label' => $label,
                'sub'   => $sub,
                'url'   => url('admin/product/'.$r->id),
                'thumb' => $thumb,
            ];
        }

        /* ===== Product Variants ===== */
        $vq = DB::table('product_details')->select('id','product_id');
        foreach (['color','size','colorImg_1','colorImg_2'] as $c) {
            if (Schema::hasColumn('product_details',$c)) $vq->addSelect('product_details.'.$c.' as '.$c);
        }
        $vq->where(function ($w) use ($q) {
            foreach (['color','size'] as $c) {
                if (Schema::hasColumn('product_details',$c)) $w->orWhere('product_details.'.$c, 'like', "%{$q}%");
            }
            if (ctype_digit($q) && Schema::hasColumn('product_details','product_id')) {
                $w->orWhere('product_details.product_id', (int)$q);
            }
        })->limit($limit);
        $vars = $vq->get();
        foreach ($vars as $r) {
            $label = trim(($r->color ?? '').' '.($r->size ?? '')) ?: ('Variant #'.$r->id);
            $thumb = null;
            if (!empty($r->colorImg_1)) $thumb = $r->colorImg_1;
            if ($thumb && !preg_match('#^https?://#i', $thumb) && strpos($thumb,'/') !== 0) $thumb = asset($thumb);

            $items[] = [
                'type'  => 'variant',
                'id'    => $r->id,
                'label' => $label,
                'sub'   => 'Product ID: '.$r->product_id,
                'url'   => url('admin/product/'.$r->product_id.'/detail'),
                'thumb' => $thumb,
            ];
        }

        /* ===== Orders ===== */
        $oq = DB::table('orders')->select('id');
        foreach (['user_fullname','user_email','payment','total_price','created_at'] as $c) {
            if (Schema::hasColumn('orders',$c)) $oq->addSelect($c);
        }
        $oq->where(function ($w) use ($q) {
            if (ctype_digit($q) && Schema::hasColumn('orders','id')) $w->orWhere('id', (int)$q);
            foreach (['user_fullname','user_email','user_address','payment'] as $c) {
                if (Schema::hasColumn('orders',$c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })
        ->orderByDesc(Schema::hasColumn('orders','created_at') ? 'created_at' : 'id')
        ->limit($limit);
        $ords = $oq->get();
        foreach ($ords as $r) {
            $subParts = [];
            if (isset($r->payment))     $subParts[] = strtoupper($r->payment);
            if (isset($r->total_price)) $subParts[] = '$'.number_format((float)$r->total_price, 2);

            $items[] = [
                'type'  => 'order',
                'id'    => $r->id,
                'label' => '#'.$r->id.' - '.($r->user_fullname ?? 'Order'),
                'sub'   => implode(' • ', $subParts),
                'url'   => url('admin/order/'.$r->id),
                'thumb' => null,
            ];
        }

        /* ===== Users ===== */
        $uq = DB::table('users')->select('id');
        foreach (['fullname','name','email','phone','phonenumber'] as $c) {
            if (Schema::hasColumn('users',$c)) $uq->addSelect($c);
        }
        $uq->where(function ($w) use ($q) {
            if (ctype_digit($q) && Schema::hasColumn('users','id')) $w->orWhere('id', (int)$q);
            foreach (['fullname','name','email','address','phone','phonenumber'] as $c) {
                if (Schema::hasColumn('users',$c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })->limit($limit);
        $us = $uq->get();
        foreach ($us as $r) {
            $items[] = [
                'type'  => 'user',
                'id'    => $r->id,
                'label' => $r->fullname ?? $r->name ?? ('User #'.$r->id),
                'sub'   => $r->email ?? ($r->phone ?? $r->phonenumber ?? ''),
                'url'   => url('admin/user/'.$r->id),
                'thumb' => null,
            ];
        }

        /* ===== Categories ===== */
        $cq = DB::table('categories')->select('id');
        foreach (['name','categoryname'] as $c) {
            if (Schema::hasColumn('categories',$c)) $cq->addSelect($c);
        }
        $cq->where(function ($w) use ($q) {
            foreach (['name','categoryname','slug'] as $c) {
                if (Schema::hasColumn('categories',$c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })->limit($limit);
        $cats = $cq->get();
        foreach ($cats as $r) {
            $items[] = [
                'type'  => 'category',
                'id'    => $r->id,
                'label' => $r->name ?? $r->categoryname ?? ('Category #'.$r->id),
                'sub'   => '',
                'url'   => url('admin/category/edit/'.$r->id),
                'thumb' => null,
            ];
        }

        /* ===== Brands ===== */
        $bq = DB::table('brands')->select('id');
        foreach (['name','brandname'] as $c) {
            if (Schema::hasColumn('brands',$c)) $bq->addSelect($c);
        }
        $bq->where(function ($w) use ($q) {
            foreach (['name','brandname','description','slug'] as $c) {
                if (Schema::hasColumn('brands',$c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })->limit($limit);
        $brs = $bq->get();
        foreach ($brs as $r) {
            $items[] = [
                'type'  => 'brand',
                'id'    => $r->id,
                'label' => $r->name ?? $r->brandname ?? ('Brand #'.$r->id),
                'sub'   => '',
                'url'   => url('admin/brand/edit/'.$r->id),
                'thumb' => null,
            ];
        }

        /* ===== Contacts ===== */
        $kq = DB::table('contacts')->select('id');
        foreach (['name','first_name','last_name','email','phone'] as $c) {
            if (Schema::hasColumn('contacts',$c)) $kq->addSelect($c);
        }
        $kq->where(function ($w) use ($q) {
            foreach (['name','first_name','last_name','email','phone','message'] as $c) {
                if (Schema::hasColumn('contacts',$c)) $w->orWhere($c, 'like', "%{$q}%");
            }
        })->limit($limit);
        $cts = $kq->get();
        foreach ($cts as $r) {
            $name  = $r->name ?? trim(($r->first_name ?? '').' '.($r->last_name ?? ''));
            $items[] = [
                'type'  => 'contact',
                'id'    => $r->id,
                'label' => $name ?: ('Contact #'.$r->id),
                'sub'   => $r->email ?? ($r->phone ?? ''),
                'url'   => url('admin/contact/'.$r->id),
                'thumb' => null,
            ];
        }

        // Giới hạn tổng (tuỳ chỉnh)
        if (count($items) > 30) {
            $items = array_slice($items, 0, 30);
        }

        return response()->json([
            'q'     => $q,
            'items' => $items,
        ]);
    }
}
