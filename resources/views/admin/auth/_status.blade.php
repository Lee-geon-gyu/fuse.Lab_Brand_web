@if (session('status'))
    <p role="status" class="border border-line bg-surface-2 px-4 py-3 text-sm text-white">{{ session('status') }}</p>
@endif
@if (session('error'))
    <p role="alert" class="border border-danger/60 bg-surface-2 px-4 py-3 text-sm text-danger">{{ session('error') }}</p>
@endif
