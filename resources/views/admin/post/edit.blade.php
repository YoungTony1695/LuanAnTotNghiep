@extends('admin.layout.master')
@section('title','Edit Post')

@section('body')
<div class="details">
  <div class="recentOrders">
    <div class="cardHeader" style="display:flex;justify-content:space-between;align-items:center;">
      <h2>Edit: {{ $post->title }}</h2>
      <a class="btn btn-secondary" href="{{ route('admin.post.index') }}">Back</a>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
      <div class="alert alert-danger">
        <ul style="margin:0;padding-left:18px;">
          @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.post.update',$post) }}" enctype="multipart/form-data" class="row g-3">
      @csrf

      <div class="col-md-8">
        <label class="form-label">Title *</label>
        <input name="title" class="form-control" value="{{ old('title',$post->title) }}" required>
      </div>

      <div class="col-md-4">
        <label class="form-label">Slug</label>
        <input name="slug" class="form-control" value="{{ old('slug',$post->slug) }}">
      </div>

      <div class="col-12">
        <label class="form-label">Excerpt</label>
        <textarea name="excerpt" rows="2" class="form-control">{{ old('excerpt',$post->excerpt) }}</textarea>
      </div>

      <div class="col-12">
        <label class="form-label">Content</label>
        <textarea id="post_content" name="content" rows="10" class="form-control">{{ old('content',$post->content) }}</textarea>
      </div>

      <div class="col-md-6">
        <label class="form-label d-block">Thumbnail</label>
        <input type="file" name="thumbnail" class="form-control mb-2">
        @if($post->thumbnail)
          <img src="{{ $post->thumbnail }}" alt="thumb" style="height:70px;border-radius:6px;border:1px solid #eee;">
        @endif
      </div>

      <div class="col-md-6 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                 value="1" {{ old('is_published',$post->is_published) ? 'checked' : '' }}>
          <label class="form-check-label" for="is_published">Published</label>
        </div>
      </div>

      <div class="col-12">
        <button class="btn btn-primary">Update</button>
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
