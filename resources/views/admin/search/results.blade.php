@extends('admin.layout.master')

@section('title', 'Search results')

@section('body')
@php
use Illuminate\Support\Str;

// PHP 7.3 compatible
$fmtMoney = function ($v) {
    return isset($v) ? '$'.number_format((float) $v, 2) : '-';
};

$productThumb = function ($p) {
    $src = $p->image_1 ?? ($p->image ?? null);

    if (!$src) {
        return asset('admin/assets/img/no-image.png');
    }

    // Nếu đã là URL tuyệt đối hoặc có '/' đầu thì trả nguyên
    if (Str::startsWith($src, ['http://', 'https://', '/'])) {
        return $src;
    }

    // Còn lại thì coi là đường dẫn tương đối trong public
    return asset($src);
};
@endphp
<div class="container-fluid">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h4 class="mb-0">Search results for <span class="fw-semibold">“{{ $q }}”</span></h4>

    </div>

    {{-- ===== 1) PRODUCTS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between">
            <div class="fw-semibold"><ion-icon name="pricetags-outline"></ion-icon> Products</div>
            <span class="badge bg-primary">{{ count($products ?? []) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th><th>Image</th><th>Name</th><th>SKU</th>
                            <th class="text-end">Price</th><th class="text-end">Sale Price</th>
                            <th class="text-end">View Count</th><th class="text-end">Rating Avg</th><th class="text-end">Rating Count</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td>#{{ $p->id }}</td>
                            <td><img src="{{ $productThumb($p) }}" style="width:60px;height:60px;object-fit:cover;border-radius:6px;"></td>
                            <td>{{ $p->name ?? $p->title ?? $p->productname ?? '(no name)' }}</td>
                            <td>{{ $p->sku ?? '-' }}</td>
                            <td class="text-end">{{ $fmtMoney($p->price ?? null) }}</td>
                            <td class="text-end">{{ $fmtMoney($p->price_sale ?? null) }}</td>
                            <td class="text-end">{{ $p->view_count ?? 0 }}</td>
                            <td class="text-end">{{ $p->rating_avg ?? '-' }}</td>
                            <td class="text-end">{{ $p->rating_count ?? 0 }}</td>
                            <td class="text-center"><a href="{{ url('admin/product/'.$p->id) }}" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    @empty <tr><td colspan="10" class="text-center text-muted py-3">No products found</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== 2) PRODUCT VARIANTS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between">
            <div class="fw-semibold"><ion-icon name="options-outline"></ionicon> Product Variants</div>
            <span class="badge bg-primary">{{ count($productDetails ?? []) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Image 1</th>
                            <th>Image 2</th>
                            <th>Product ID</th>
                            <th>Color</th>
                            <th>Size</th>
                            {{-- ĐỔI Created -> Updated --}}
                            <th style="width:160px">Updated</th>
                            <th class="text-end">Qty</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($productDetails as $d)
                        @php
                            // Lấy 2 ảnh nếu có, hỗ trợ cả các tên cột khác nhau
                            $img1 = $d->colorImg_1 ?? $d->product_image_1 ?? $d->product_image ?? null;
                            $img2 = $d->colorImg_2 ?? $d->product_image_2 ?? null;

                            $toUrl = function($src) {
                                if (!$src) return asset('admin/assets/img/no-image.png');
                                return Str::startsWith($src, ['http', 'https', '/']) ? $src : asset($src);
                            };

                            $img1 = $toUrl($img1);
                            $img2 = $toUrl($img2);
                        @endphp
                        <tr>
                            <td>#{{ $d->id }}</td>
                            <td><img src="{{ $img1 }}" style="width:60px;height:60px;object-fit:cover;border-radius:6px;"></td>
                            <td><img src="{{ $img2 }}" style="width:60px;height:60px;object-fit:cover;border-radius:6px;"></td>
                            <td>{{ $d->product_id }}</td>
                            <td>{{ $d->color ?? '-' }}</td>
                            <td>{{ $d->size ?? '-' }}</td>
                            {{-- GIÁ TRỊ UPDATED_AT --}}
                            <td class="text-truncate">
                                {{ $d->updated_at ? \Carbon\Carbon::parse($d->updated_at)->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="text-end">{{ $d->quantity ?? '-' }}</td>
                            <td class="text-center"><a href="{{ url('admin/product/'.$d->product_id.'/detail') }}" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    @empty <tr><td colspan="9" class="text-center text-muted">No variants found</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== 3) ORDERS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between">
            <div class="fw-semibold"><ion-icon name="cart-outline"></ion-icon> Orders</div>
            <span class="badge bg-primary">{{ count($orders ?? []) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light"><tr><th>ID</th><th>Customer</th><th>Email</th><th>Payment</th><th class="text-end">Total</th><th class="text-center">Action</th></tr></thead>
                    <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td>#{{ $o->id }}</td><td>{{ $o->user_fullname ?? '-' }}</td><td>{{ $o->user_email ?? '-' }}</td>
                            <td>{{ $o->payment ?? '-' }}</td><td class="text-end">{{ $fmtMoney($o->total_price ?? null) }}</td>
                            <td class="text-center"><a href="{{ url('admin/order/'.$o->id) }}" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    @empty <tr><td colspan="6" class="text-center text-muted">No orders found</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== 4) USERS / CUSTOMERS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="people-outline"></ion-icon> Users</div><span class="badge bg-primary">{{ count($users ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Fullname</th><th>Email</th><th>Phone</th><th>Address</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>#{{ $u->id }}</td><td>{{ $u->fullname ?? $u->name ?? '-' }}</td><td>{{ $u->email ?? '-' }}</td>
                        <td>{{ $u->phone ?? $u->phonenumber ?? '-' }}</td><td>{{ $u->address ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/user/'.$u->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">No users found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 5) CONTACTS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="mail-open-outline"></ion-icon> Contacts</div><span class="badge bg-primary">{{ count($contacts ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Message</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($contacts as $c)
                    @php $cName = $c->name ?? trim(($c->first_name ?? '').' '.($c->last_name ?? '')); @endphp
                    <tr>
                        <td>#{{ $c->id }}</td><td>{{ $cName ?: '-' }}</td><td>{{ $c->email ?? '-' }}</td>
                        <td>{{ $c->phone ?? '-' }}</td><td class="text-truncate" style="max-width:420px">{{ $c->message ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/contact/'.$c->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">No contacts found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 6) COUPONS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="ticket-outline"></ion-icon> Coupons</div><span class="badge bg-primary">{{ count($coupons ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($coupons as $c)
                    <tr>
                        <td>#{{ $c->id }}</td><td>{{ $c->code ?? '-' }}</td><td>{{ $c->type ?? '-' }}</td><td>{{ $c->value ?? '-' }}</td><td>{{ $c->min_order ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/coupon/'.$c->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">No coupons found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 7) SHIPPING RATES ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="bus-outline"></ion-icon> Shipping Rates</div><span class="badge bg-primary">{{ count($shippingRates ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Province</th><th>Fee</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($shippingRates as $s)
                    <tr>
                        <td>#{{ $s->id }}</td><td>{{ $s->province ?? '-' }}</td><td class="text-end">{{ isset($s->fee) ? number_format($s->fee,2) : '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/shipping_rate/'.$s->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="4" class="text-center text-muted">No shipping fee found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 8) REVIEWS ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="chatbubbles-outline"></ion-icon> Reviews</div><span class="badge bg-primary">{{ count($reviews ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Product ID</th><th>Author</th><th>Email</th><th>Rating</th><th>Comment</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($reviews as $r)
                    <tr>
                        <td>#{{ $r->id }}</td><td>{{ $r->product_id }}</td><td>{{ $r->author_name ?? '-' }}</td><td>{{ $r->author_email ?? '-' }}</td><td>{{ $r->rating ?? '-' }}</td>
                        <td class="text-truncate" style="max-width:420px">{{ $r->comment ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/product/'.$r->product_id.'/detail') }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="7" class="text-center text-muted">No reviews found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 9) CATEGORIES ===== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="reader-outline"></ion-icon> Categories</div><span class="badge bg-primary">{{ count($categories ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Active</th><th>Updated</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($categories as $c)
                    <tr>
                        <td>#{{ $c->id }}</td><td>{{ $c->name ?? $c->categoryname ?? '-' }}</td><td>{{ $c->active ?? '-' }}</td><td>{{ $c->updated_at ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/category/edit/'.$c->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="5" class="text-center text-muted">No categories found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

    {{-- ===== 10) BRANDS ===== --}}
    <div class="card shadow-sm mb-5">
        <div class="card-header d-flex justify-content-between"><div class="fw-semibold"><ion-icon name="cube-outline"></ion-icon> Brands</div><span class="badge bg-primary">{{ count($brands ?? []) }}</span></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Description</th><th>Active</th><th>Updated</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse ($brands as $b)
                    <tr>
                        <td>#{{ $b->id }}</td><td>{{ $b->name ?? $b->brandname ?? '-' }}</td>
                        <td class="text-truncate" style="max-width:420px">{!! $b->description ?? '-' !!}</td><td>{{ $b->active ?? '-' }}</td><td>{{ $b->updated_at ?? '-' }}</td>
                        <td class="text-center"><a href="{{ url('admin/brand/edit/'.$b->id) }}" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">No brands found</td></tr> @endforelse
                </tbody>
            </table>
        </div></div>
    </div>

</div>
@endsection
