@php
    $selectedRoleId = (string) old('role_id', $user->role_id ?? '');
    $ownerRoleIds = $roles
        ->filter(fn ($role) => in_array($role->slug, ['super-admin', 'owner'], true))
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->all();
    $isOwnerRole = in_array($selectedRoleId, $ownerRoleIds, true);
    $activeLocations = $locations->where('is_active', true)->values();
    $selectedLocationId = old('location_id', $user->location_id ?? ($prefillLocationId ?? ''));
@endphp

<div class="form-grid form-grid-2" data-user-form data-owner-role-ids='@json($ownerRoleIds)'>
    <x-form.input name="name" :label="__('Full name')" :value="old('name', $user->name ?? '')" :required="true" />
    <x-form.input name="email" :label="__('Email')" type="email" :value="old('email', $user->email ?? '')" :required="true" />

    <x-form.select name="role_id" :label="__('Role')" :required="true" data-user-role-select>
        <option value="">{{ __('Select role') }}</option>
        @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected($selectedRoleId === (string) $role->id)>{{ $role->name }}</option>
        @endforeach
    </x-form.select>

    <div>
        <label for="location_id" class="ui-label">
            {{ __('Assigned location') }}
            <span class="text-red-500" data-location-required-mark @if ($isOwnerRole) hidden @endif>*</span>
        </label>
        <select
            id="location_id"
            name="location_id"
            class="ui-input {{ $errors->has('location_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : '' }}"
            data-user-location-select
            @if (! $isOwnerRole && $activeLocations->isNotEmpty()) required @endif
        >
            <option value="">{{ __('Select location') }}</option>
            @foreach ($activeLocations as $location)
                <option value="{{ $location->id }}" @selected((string) $selectedLocationId === (string) $location->id)>
                    {{ $location->name }}@if($location->code) ({{ $location->code }})@endif
                </option>
            @endforeach
        </select>
        @error('location_id')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
        @if ($activeLocations->isEmpty())
            <p class="mt-1.5 text-xs font-medium text-red-600">
                {{ __('No locations in the system yet.') }}
                <a href="{{ route('locations.create') }}" class="font-bold text-brand-600 hover:text-brand-700">{{ __('Add a location') }}</a>
                {{ __('first, then assign it here.') }}
            </p>
        @else
            <p class="mt-1 text-[11px] font-medium text-ink-muted" data-location-help-staff @if ($isOwnerRole) hidden @endif>
                {{ __('Pick the place this person works. They will only see that location after login.') }}
            </p>
            <p class="mt-1 text-[11px] font-medium text-ink-muted" data-location-help-owner @if (! $isOwnerRole) hidden @endif>
                {{ __('Owner/admin can leave this empty to access all locations.') }}
            </p>
        @endif
    </div>

    <x-form.input name="password" :label="isset($user) ? __('New password (optional)') : __('Password')" type="password" :required="! isset($user)" />
    <x-form.input name="password_confirmation" :label="__('Confirm password')" type="password" :required="! isset($user)" />
</div>
<label class="mt-4 flex items-center gap-2 text-sm font-semibold text-ink">
    <input type="checkbox" name="is_active" value="1" class="rounded border-sidebar-border" @checked(old('is_active', $user->is_active ?? true))>
    {{ __('Active account') }}
</label>
