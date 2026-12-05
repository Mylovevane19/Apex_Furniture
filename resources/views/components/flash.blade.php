@if (session('status'))
    <div role="status" class="flex items-start gap-3 p-4 rounded-md bg-success-container/60 border border-success/20 text-on-success-container">
        <i class="fa-solid fa-circle-check mt-0.5" aria-hidden="true"></i>
        <p class="font-body text-body-md">{{ session('status') }}</p>
    </div>
@endif
@if ($errors->any())
    <div role="alert" class="flex items-start gap-3 p-4 rounded-md bg-error-container text-on-error-container">
        <i class="fa-solid fa-triangle-exclamation mt-0.5" aria-hidden="true"></i>
        <div class="flex flex-col gap-1">
            <p class="font-label text-label-lg">Please review the highlighted fields</p>
            <ul class="font-body text-body-sm list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
