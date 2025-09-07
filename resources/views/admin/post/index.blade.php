@extends('admin.layout.master')
@section('title','Posts')

@section('body')
<div class="details">
  <div class="recentOrders">
    <div class="cardHeader" style="display:flex;justify-content:space-between;align-items:center;">
      <h2>Posts</h2>
      <a class="btn btn-primary" href="{{ route('admin.post.create') }}">+ New Post</a>
    </div>

    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table>
      <thead>
        <tr>
          <td>ID</td>
          <td>Title</td>
          <td>Slug</td>
          <td>Published</td>
          <td>Created</td>
          <td class="text-end">Action</td>
        </tr>
      </thead>
      <tbody>
      @forelse ($posts as $p)
        <tr>
          <td>#{{ $p->id }}</td>
          <td>{{ $p->title }}</td>
          <td>{{ $p->slug }}</td>
          <td>
            <span class="status {{ $p->is_published ? 'delivered' : 'pending' }}">
              {{ $p->is_published ? 'Yes' : 'No' }}
            </span>
          </td>
          <td>{{ optional($p->created_at)->format('Y-m-d') }}</td>
          <td class="text-end">
            <a class="btn btn-sm btn-secondary me-1" href="{{ route('admin.post.edit', $p) }}">Edit</a>
            <form action="{{ route('admin.post.destroy', $p) }}" method="POST" style="display:inline;">
              @csrf
              @method('DELETE')
              <button class="btn btn-sm btn-danger" onclick="return confirm('Delete this post?')">Delete</button>
            </form>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" class="text-center text-muted">No posts.</td>
        </tr>
      @endforelse
      </tbody>
    </table>

    <div class="mt-2">
      {{ $posts->links() }}
    </div>
  </div>
</div>
@endsection
