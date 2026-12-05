@php $editing = $user->exists; @endphp
<x-app-layout :title="$editing ? $user->name : 'Add employee'" subtitle="Sales managers, designers, craftsmen and accountants">
    <section class="card p-6 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('staff.update', $user) : route('staff.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf @if ($editing) @method('PUT') @endif
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Full name</span>
                <input type="text" name="name" required value="{{ old('name', $user->name) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Work email</span>
                <input type="email" name="email" required value="{{ old('email', $user->email) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Role</span>
                <select name="role" class="field">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                @error('role')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Job title</span>
                <input type="text" name="job_title" required value="{{ old('job_title', $user->job_title) }}" placeholder="Lead Craftsman" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Phone</span>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Lead of workshop bay (craftsmen)</span>
                <select name="lead_bay_id" class="field">
                    <option value="">None</option>
                    @foreach ($bays as $bay)
                        <option value="{{ $bay->id }}" @selected((int) old('lead_bay_id', $leadBayId) === $bay->id)>{{ $bay->label() }}{{ $bay->leadCraftsman && $bay->lead_craftsman_id !== $user->id ? ' — currently '.$bay->leadCraftsman->name : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">{{ $editing ? 'New password' : 'Password' }}</span>
                <input type="password" name="password" autocomplete="new-password" @if (! $editing) required @endif placeholder="{{ $editing ? 'Leave blank to keep current' : 'Minimum 10 characters' }}" class="field">
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label class="flex items-center gap-2.5 self-end pb-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="w-4 h-4">
                <span class="font-body text-body-md">Active — can sign in</span>
            </label>
            <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t border-outline-variant">
                <a href="{{ route('directory.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">{{ $editing ? 'Save profile' : 'Add employee' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
