<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(Request $request): View
    {
        $users = User::query()
            ->with(['role', 'location'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $like = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', $request->input('role_id')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'role_id' => $request->string('role_id')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('users.create', array_merge($this->formData(), [
            'prefillLocationId' => $request->filled('location_id') ? (int) $request->input('location_id') : null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (! $request->user()->isSuperAdmin() && ($data['location_id'] ?? null)) {
            LocationAccess::assertCanAccessOrFailValidation($request->user(), $data['location_id']);
        }

        $user = User::query()->create([
            ...$data,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->activityLogger->log(
            action: 'user.created',
            description: "Created user {$user->email}",
            subject: $user,
            user: $request->user(),
            module: 'Users',
            new: ['email' => $user->email, 'role_id' => $user->role_id, 'location_id' => $user->location_id],
        );

        return redirect()->route('users.index')->with('status', __('User :name created.', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('users.edit', array_merge($this->formData(), ['user' => $user]));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        $old = $user->only(['name', 'email', 'role_id', 'location_id', 'is_active']);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'location_id' => $data['location_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        $this->activityLogger->log(
            action: 'user.updated',
            description: "Updated user {$user->email}",
            subject: $user,
            user: $request->user(),
            module: 'Users',
            old: $old,
            new: $user->only(['name', 'email', 'role_id', 'location_id', 'is_active']),
        );

        return redirect()->route('users.index')->with('status', __('User :name updated.', ['name' => $user->name]));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $this->activityLogger->log(
            action: 'user.status_toggled',
            description: ($user->is_active ? 'Activated' : 'Deactivated')." user {$user->email}",
            subject: $user,
            user: $request->user(),
            module: 'Users',
        );

        return back()->with('status', __('User :name :state.', [
            'name' => $user->name,
            'state' => __($user->is_active ? 'activated' : 'deactivated'),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'roles' => Role::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $role = Role::query()->find($request->input('role_id'));
        $isOwnerRole = in_array($role?->slug, ['super-admin', 'owner'], true);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)->whereNull('deleted_at')],
            'role_id' => ['required', 'exists:roles,id'],
            'location_id' => [
                $isOwnerRole ? 'nullable' : 'required',
                'exists:locations,id',
            ],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'location_id.required' => __('Select a location for this staff/manager account.'),
        ]);
    }
}
