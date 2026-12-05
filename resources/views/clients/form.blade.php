@php $editing = $client->exists; $hasPortal = $editing && $client->users()->exists(); @endphp
<x-app-layout :title="$editing ? 'Edit '.$client->organization : 'Register client'" subtitle="Corporate client record and optional portal login">
    <section class="card p-6 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('clients.update', $client) : route('clients.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf @if ($editing) @method('PUT') @endif
            <label class="flex flex-col gap-1.5 md:col-span-2">
                <span class="field-label">Organization</span>
                <input type="text" name="organization" required value="{{ old('organization', $client->organization) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Primary contact</span>
                <input type="text" name="contact_name" required value="{{ old('contact_name', $client->contact_name) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Contact email</span>
                <input type="email" name="email" required value="{{ old('email', $client->email) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Phone</span>
                <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Industry</span>
                <input type="text" name="industry" value="{{ old('industry', $client->industry) }}" placeholder="Legal, Healthcare, Finance…" class="field">
            </label>
            <label class="flex flex-col gap-1.5 md:col-span-2">
                <span class="field-label">Address</span>
                <input type="text" name="address" value="{{ old('address', $client->address) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5 md:col-span-2">
                <span class="field-label">Account notes</span>
                <textarea name="notes" rows="3" class="field">{{ old('notes', $client->notes) }}</textarea>
            </label>
            <fieldset class="md:col-span-2 flex flex-col gap-2 p-4 rounded-md bg-surface-container-low">
                <legend class="font-label text-label-lg text-on-surface px-1">Client portal access</legend>
                <p class="font-body text-body-sm text-on-surface-variant">{{ $hasPortal ? 'This client already has a portal login. Enter a new password only to reset it.' : 'Set a password to create a portal login for the contact email above.' }}</p>
                <input type="password" name="portal_password" autocomplete="new-password" placeholder="{{ $hasPortal ? 'Leave blank to keep current password' : 'Minimum 10 characters (optional)' }}" class="field">
            </fieldset>
            <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t border-outline-variant">
                <a href="{{ $editing ? route('clients.show', $client) : route('directory.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">{{ $editing ? 'Save client' : 'Register client' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
