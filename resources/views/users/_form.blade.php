<div class="form-grid form-grid-2">
    <x-form.input name="name" :label="__('Full name')" :value="old('name', $user->name ?? '')" :required="true" />
    <x-form.input name="email" :label="__('Email')" type="email" :value="old('email', $user->email ?? '')" :required="true" />
    <x-form.select name="role_id" :label="__('Role')" :required="true">
        <option value="">{{ __('Select role') }}</option>
        @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id ?? '') === (string) $role->id)>{{ $role->name }}</option>
        @endforeach
    </x-form.select>
    <x-form.select name="location_id" :label="__('Assigned location')">
        <option value="">{{ __('All locations (owner only)') }}</option>
        @foreach ($locations as $location)
            <option value="{{ $location->id }}" @selected((string) old('location_id', $user->location_id ?? '') === (string) $location->id)>{{ $location->name }}</option>
        @endforeach
    </x-form.select>
    <x-form.input name="password" :label="isset($user) ? __('New password (optional)') : __('Password')" type="password" :required="! isset($user)" />
    <x-form.input name="password_confirmation" :label="__('Confirm password')" type="password" :required="! isset($user)" />
</div>
<label class="mt-4 flex items-center gap-2 text-sm font-semibold text-ink">
    <input type="checkbox" name="is_active" value="1" class="rounded border-sidebar-border" @checked(old('is_active', $user->is_active ?? true))>
    {{ __('Active account') }}
</label>