@extends('admin.layout.master')

@section('title','Edit Product Details')

@section('body')

@php
  // Lấy cấu hình + fallback để không lỗi nếu thiếu config
  $sizeLabel   = config('shop.size_label', 'Tier');
  $sizeOptions = config('shop.sizes', ['Signature','High-Class','Limited','500g','1000g']);
@endphp

<div class="details details2">
  <div class="recentOrders">
    <div class="cardHeader">
      <h2>Edit Product Details #{{ $productDetail->id }}</h2>
    </div>

    <form class="formProduct"
          method="POST"
          action="{{ url('admin/product/'.$productDetail->product_id.'/detail/edit/'.$productDetail->id) }}"
          enctype="multipart/form-data"
          novalidate>
      @csrf

      <div class="row justify-content-center">
        <div class="col-7">

          @if(session('success'))
            <div class="alert alert-success d-flex justify-content-between" role="alert">
              <strong>{{ session('success') }}</strong>
              <a href="{{ url('admin/product/'.$productDetail->product_id.'/detail') }}">
                View Product Details List
              </a>
            </div>
          @endif

          {{-- Product name (read-only) --}}
          <div class="form-group">
            <label for="productname">Product Name</label>
            <input disabled class="form-control" name="productname"
                   value="{{ $productDetail->product->productname }}" required>
          </div>

          {{-- Color --}}
          <div class="form-group">
            <label for="color">Color <span class="text-danger">*</span></label>
            <input class="form-control" type="text" name="color" id="color"
                   placeholder="Color" value="{{ old('color', $productDetail->color) }}" required>
            @error('color') <p class="text-danger">{{ $message }}</p> @enderror
          </div>

          {{-- Tier (thay cho Size) --}}
          <div class="form-group">
            <label for="size">{{ $sizeLabel }} <span class="text-danger">*</span></label>
            <select class="form-select" name="size" id="size" required>
              <option value="" disabled {{ old('size', $productDetail->size) ? '' : 'selected' }}>
                — Choose {{ $sizeLabel }} —
              </option>
              @foreach($sizeOptions as $sz)
                <option value="{{ $sz }}" {{ old('size', $productDetail->size) === $sz ? 'selected' : '' }}>
                  {{ $sz }}
                </option>
              @endforeach
            </select>
            @error('size') <p class="text-danger">{{ $message }}</p> @enderror
          </div>

          {{-- Quantity --}}
          <div class="form-group">
            <label for="quantity">Quantity <span class="text-danger">*</span></label>
            <input class="form-control" type="number" name="quantity" id="quantity"
                   placeholder="0" min="0" value="{{ old('quantity', $productDetail->quantity) }}" required>
            @error('quantity') <p class="text-danger">{{ $message }}</p> @enderror
          </div>

          {{-- Images --}}
          <div class="row">
            <div class="col-6">
              <div class="form-group">
                <label>Image 1</label>
                <input class="form-control" type="file" name="imageProduct_1" id="image_1"
                       onchange="previewImg(this,'product-detail-img1')">
              </div>
              <div class="d-flex justify-content-center">
                <img id="product-detail-img1" class="img-product-detail"
                     src="{{ $productDetail->colorImg_1 }}" alt="">
              </div>
            </div>

            <div class="col-6">
              <div class="form-group">
                <label>Image 2</label>
                <input class="form-control" type="file" name="imageProduct_2" id="image_2"
                       onchange="previewImg(this,'product-detail-img2')">
              </div>
              <div class="d-flex justify-content-center">
                <img id="product-detail-img2" class="img-product-detail"
                     src="{{ $productDetail->colorImg_2 }}" alt="">
              </div>
            </div>
          </div>

          <button type="submit" class="btn btnAdd btnSaveProfile mt-30">Save</button>
        </div>
      </div>

    </form>
  </div>
</div>
@endsection
