@extends('layouts.master')

@section('content')
<div class="card">
    <div class="card-body">
        <h3>CSV Product Import</h3>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form action="{{ route('product_import.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="file" class="form-label">Upload CSV</label>
                <input type="file" name="file" id="file" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Upload</button>
        </form>

        <hr>

        <h5>History Upload</h5>
        <table class="table table-bordered" id="table-import">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Original Filename</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Processed</th>
                    <th>Failed</th>
                    <th>Uploaded At</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($imports as $imp)
                    <tr>
                        <td>{{ $imp->id }}</td>
                        <td>{{ $imp->original_filename }}</td>
                        <td>{{ $imp->status }}</td>
                        <td>{{ $imp->total_rows }}</td>
                        <td>{{ $imp->processed_rows }}</td>
                        <td>{{ $imp->failed_rows }}</td>
                        <td>{{ $imp->created_at }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fetchStatus() {
        fetch('{{ route('product_import.status') }}')
            .then(res => res.json())
            .then(function (res) {
                if (!res.data) return;

                var tbody = document.querySelector('#table-import tbody');
                tbody.innerHTML = '';

                res.data.forEach(function (imp) {
                    var tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${imp.id}</td>
                        <td>${imp.original_filename}</td>
                        <td>${imp.status}</td>
                        <td>${imp.total_rows ?? ''}</td>
                        <td>${imp.processed_rows ?? ''}</td>
                        <td>${imp.failed_rows ?? ''}</td>
                        <td>${imp.uploaded_at}</td>
                    `;
                    tbody.appendChild(tr);
                });
            })
            .catch(function (err) {
                console.error(err);
            });
    }

    setInterval(fetchStatus, 5000);
</script>
@endpush
