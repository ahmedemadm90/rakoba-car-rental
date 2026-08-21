<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class WebAuthController extends Controller
{
    public function createRegistration(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()],
            'locale' => ['required', 'in:en,ar'],
            'phone' => ['required', 'string', 'max:32'],
            'account_type' => ['required', 'in:customer,company'],
            'company_name' => ['required_if:account_type,company', 'nullable', 'string', 'max:160'],
            'city' => ['required_if:account_type,company', 'nullable', 'string', 'max:120'],
            'country_code' => ['required_if:account_type,company', 'nullable', 'string', 'size:2'],
        ]);

        [$user, $company] = DB::transaction(function () use ($data): array {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'locale' => $data['locale'],
                'status' => 'active',
            ]);

            if ($data['account_type'] !== 'company') {
                return [$user, null];
            }

            $company = Company::query()->create([
                'legal_name' => $data['company_name'],
                'display_name' => $data['company_name'],
                'slug' => 'rakoba-'.Str::lower(Str::random(10)),
                'status' => Company::STATUS_ACTIVE,
                'email' => $user->email,
                'phone' => $data['phone'],
                'locale' => $data['locale'],
                'timezone' => $data['country_code'] === 'EG' ? 'Africa/Cairo' : 'UTC',
                'currency' => $data['country_code'] === 'EG' ? 'EGP' : 'USD',
                'country_code' => strtoupper($data['country_code']),
            ]);

            $branch = Branch::query()->withoutGlobalScopes()->create([
                'company_id' => $company->getKey(),
                'name' => $data['company_name'].' - Main Branch',
                'code' => 'HQ',
                'phone' => $data['phone'],
                'address_line_1' => $data['city'],
                'city' => $data['city'],
                'country_code' => strtoupper($data['country_code']),
                'timezone' => $company->timezone,
                'is_active' => true,
            ]);

            Subscription::query()->create([
                'company_id' => $company->getKey(),
                'plan_code' => 'starter',
                'status' => 'trialing',
                'seat_limit' => 5,
                'vehicle_limit' => 25,
                'commission_rate_basis_points' => 1000,
                'current_period_starts_at' => now(),
                'current_period_ends_at' => now()->addDays(14),
            ]);

            $company->users()->attach($user->getKey(), [
                'branch_id' => $branch->getKey(),
                'is_owner' => true,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            setPermissionsTeamId($company->getKey());
            $permissionNames = ['company.settings.manage', 'fleet.view', 'fleet.manage', 'pricing.manage', 'reservations.manage', 'operations.manage', 'operations.execute', 'finance.manage', 'reports.view', 'audit.view'];
            foreach ($permissionNames as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            $role = Role::findOrCreate('company-owner', 'web');
            $role->syncPermissions(Permission::query()->whereIn('name', $permissionNames)->get());
            $user->assignRole($role);
            setPermissionsTeamId(0);

            return [$user, $company];
        });

        Auth::login($user);
        $request->session()->regenerate();

        return $company
            ? to_route('company.dashboard', $company)
            : to_route('dashboard');
    }

    public function createSession(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => strtolower($credentials['email']), 'password' => $credentials['password'], 'status' => 'active'], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        $company = $user?->companies()->wherePivot('status', 'active')->first();

        return redirect()->intended($company ? route('company.dashboard', $company) : route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
