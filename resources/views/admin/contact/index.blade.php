@extends('admin.layout.master')

@section('title', 'Contacts')

@section('body')
<div class="details">
    <div class="recentOrders">

        {{-- Header giống Category --}}
        <div class="cardHeader d-flex align-items-center justify-content-between">
            <h2 class="mb-0">Message From Customer</h2>
        </div>

        {{-- Flash message --}}
        @if (session('success'))
            <div class="alert alert-success mt-3">{{ session('success') }}</div>
        @endif

        <div class="table-responsive mt-2">
            {{-- Bỏ table-striped, table-hover và border mặc định --}}
            <table class="table align-middle mb-0" style="border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid #dee2e6;">
                        <th class="text-center" style="width:70px;">ID</th>
                        <th>Full name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:170px;">Created</th>
                        <th class="text-end" style="width:200px;">Actions</th>
                    </tr>
                </thead>
                <tbody> 
                @forelse ($contacts as $c)
                    <tr style="border-bottom: 1px solid #f0f0f0;">
                        <td class="text-center">{{ $c->id }}</td>
                        <td>{{ trim(($c->first_name ?? '') . ' ' . ($c->last_name ?? '')) ?: '—' }}</td>
                        <td>{{ $c->email ?? '—' }}</td>
                        <td>{{ $c->phone ?? '—' }}</td>
                        <td>
                            @php $isNew = (int)($c->status ?? 0) === 0; @endphp
                            <span class="badge {{ $isNew ? 'bg-warning text-dark' : 'bg-success' }}">
                                {{ $isNew ? 'New' : 'Read' }}
                            </span>
                        </td>
                        <td>{{ optional($c->created_at)->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.contact.show', $c) }}" class="btn btn-sm btn-primary me-2">View</a>
                            <form action="{{ route('admin.contact.destroy', $c) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete this contact?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Chưa có liên hệ nào.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if (isset($contacts) && method_exists($contacts, 'links'))
            <div class="mt-3">
                {{ $contacts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
