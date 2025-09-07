@extends('admin.layout.master')

@section('title', 'Chat Logs')

@section('body')
<div class="container-fluid">
    <h4 class="mb-3">Chatbot Logs</h4>

    <table class="table table-bordered table-sm">
        <thead class="thead-light">
            <tr>
                <th>ID</th>
                <th>Thời gian</th>
                <th>User</th>
                <th>Câu hỏi</th>
                <th>Kết quả</th>
                <th>Loại</th>
                <th>Độ tin cậy</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->id }}</td>
                <td>{{ optional($log->created_at)->format('d/m/Y H:i') }}</td>
                <td>{{ $log->user_name ?? ($log->user_id ? 'User #'.$log->user_id : 'Guest') }}</td>
                <td>{{ $log->question }}</td>
                <td>{{ $log->matched ?? '—' }}</td>
                <td>{{ $log->type }}</td>
                <td>{{ $log->confidence }}%</td>
                <td>{{ $log->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center">Chưa có log nào</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $logs->links() }}
</div>
@endsection
