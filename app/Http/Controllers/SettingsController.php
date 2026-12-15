<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(): View
    {
        $roles = Role::query()->with('permissions')->where('is_active', true)->orderBy('name')->get();
        $permissions = Permission::query()->orderBy('group')->orderBy('name')->get()->groupBy('group');

        return view('settings.index', [
            'settings' => [
                'company_name' => Setting::getValue('company_name', config('app.name')),
                'timezone' => Setting::getValue('timezone', config('app.timezone')),
                'allow_negative_stock' => Setting::getValue('allow_negative_stock', '0') === '1',
                'sales_require_approval' => Setting::salesRequireApproval(),
            ],
            'roles' => $roles,
            'permissionGroups' => $permissions,
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'allow_negative_stock' => ['sometimes', 'boolean'],
            'sales_require_approval' => ['sometimes', 'boolean'],
        ]);

        $old = [
            'company_name' => Setting::getValue('company_name'),
            'timezone' => Setting::getValue('timezone'),
            'allow_negative_stock' => Setting::getValue('allow_negative_stock'),
            'sales_require_approval' => Setting::getValue('sales_require_approval'),
        ];

        Setting::putMany([
            'company_name' => $data['company_name'],
            'timezone' => $data['timezone'],
            'allow_negative_stock' => $request->boolean('allow_negative_stock'),
            'sales_require_approval' => $request->boolean('sales_require_approval'),
        ]);

        $this->activityLogger->log(
            action: 'settings.updated',
            description: 'Updated general settings',
            user: $request->user(),
            module: 'Settings',
            old: $old,
            new: $data + [
                'allow_negative_stock' => $request->boolean('allow_negative_stock'),
                'sales_require_approval' => $request->boolean('sales_require_approval'),
            ],
        );

        return back()->with('status', __('General settings saved.'));
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->slug === 'super-admin') {
            return back()->withErrors(['role' => 'Super Admin permissions are locked.']);
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);

        $old = $role->permissions()->pluck('slug')->all();
        $permissionIds = Permission::query()
            ->whereIn('slug', $data['permissions'] ?? [])
            ->pluck('id');

        $role->permissions()->sync($permissionIds);

        $this->activityLogger->log(
            action: 'settings.permissions_updated',
            description: "Updated permissions for role {$role->name}",
            subject: $role,
            user: $request->user(),
            module: 'Settings',
            old: ['permissions' => $old],
            new: ['permissions' => $role->permissions()->pluck('slug')->all()],
        );

        return back()->with('status', __('Permissions updated for :name.', ['name' => $role->name]));
    }
}
