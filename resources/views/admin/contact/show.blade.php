@extends('admin.layout.master')

@section('title','Detail Information')

@section('body')
<div class="details">
    <div class="recentOrders">
        <div class="cardHeader d-flex align-items-center justify-content-between">
            <h2>Detail Information #{{ $contact->id }}</h2>
            <a href="{{ route('admin.contact.index') }}" class="btn btn-secondary btn-sm">Back</a>
        </div>

        <div class="mt-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Full name</label>
                    <input class="form-control" value="{{ $contact->first_name }} {{ $contact->last_name }}" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Email</label>
                    <input class="form-control" value="{{ $contact->email }}" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Phone</label>
                    <input class="form-control" value="{{ $contact->phone }}" readonly>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">Message</label>
                    <textarea class="form-control" rows="6" readonly>{{ $contact->message }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
