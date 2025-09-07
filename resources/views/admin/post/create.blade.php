@extends('admin.layout.master')
@section('title','Create Post')

@section('body')
<div class="details">
  <div class="recentOrders">
    <div class="cardHeader" style="display:flex;justify-content:space-between;align-items:center;">
      <h2>New Post</h2>
      <a class="btn btn-secondary" href="{{ route('admin.post.index') }}">Back</a>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger">
        <ul style="margin:0;padding-left:18px;">
          @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.post.store') }}" enctype="multipart/form-data" class="row g-3">
      @csrf

      <div class="col-md-8">
        <label class="form-label">Title *</label>
        <input name="title" class="form-control" value="{{ old('title') }}" required>
      </div>

      <div class="col-md-4">
        <label class="form-label">Slug</label>
        <input name="slug" class="form-control" value="{{ old('slug') }}">
        <small class="text-muted">Để trống sẽ tự sinh từ Title</small>
      </div>

      <div class="col-12">
        <label class="form-label">Excerpt</label>
        <textarea name="excerpt" rows="2" class="form-control">{{ old('excerpt') }}</textarea>
      </div>

      <div class="col-12">
        <label class="form-label">Content</label>
        <textarea id="post_content" name="content" rows="10" class="form-control">{{ old('content') }}</textarea>
      </div>

      <div class="col-md-6">
        <label class="form-label">Thumbnail</label>
        <input type="file" name="thumbnail" class="form-control">
      </div>

      <div class="col-md-6 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                 value="1" {{ old('is_published',1) ? 'checked' : '' }}>
          <label class="form-check-label" for="is_published">Published</label>
        </div>
      </div>

      <div class="col-12">
        <button class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
  if (window.ClassicEditor) {
    ClassicEditor.create(document.querySelector('#post_content')).catch(()=>{});
  }
</script>
@endsection
