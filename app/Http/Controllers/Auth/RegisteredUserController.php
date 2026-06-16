<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\CurrencyCatalog;
use App\Support\BusinessMailConfigurator;
use App\Support\PermissionCatalog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'currencies' => CurrencyCatalog::all(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, BusinessMailConfigurator $mailConfigurator): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            'business_address' => ['nullable', 'string', 'max:1000'],
            'currency' => ['required', 'string', Rule::in(CurrencyCatalog::codes())],
            'timezone' => ['nullable', 'timezone'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'gmail_address' => ['nullable', 'email', 'max:255', 'required_with:gmail_app_password'],
            'gmail_app_password' => ['nullable', 'string', 'min:8', 'max:255', 'required_with:gmail_address'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $invoiceSettings = ['prefix' => 'INV', 'thermal_width' => '80mm', 'require_admin_2fa' => false];

        if ($request->filled('gmail_address') && $request->filled('gmail_app_password')) {
            $invoiceSettings['mail'] = [
                'smtp_enabled' => true,
                'gmail_address' => strtolower($request->gmail_address),
                'gmail_app_password' => Crypt::encryptString($request->gmail_app_password),
            ];
        }

        $business = Business::create([
            'owner_user_id' => $user->id,
            'name' => $request->business_name,
            'phone' => $request->business_phone,
            'address' => $request->business_address,
            'currency' => strtoupper($request->currency),
            'timezone' => $request->timezone ?: config('app.timezone'),
            'invoice_settings' => $invoiceSettings,
        ]);

        $branch = Branch::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'Main Branch',
        ]);

        Warehouse::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'name' => 'Main Warehouse',
            'code' => 'MAIN',
        ]);

        $user->forceFill(['business_id' => $business->id, 'branch_id' => $branch->id])->save();
        foreach (PermissionCatalog::all() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $ownerRole = Role::firstOrCreate(['name' => 'Business Owner', 'guard_name' => 'web']);
        $ownerRole->forceFill(['display_name' => 'Business Owner', 'is_system' => true])->save();
        $ownerRole->syncPermissions(PermissionCatalog::forRole('Business Owner'));
        $user->assignRole($ownerRole);

        if ($request->filled('gmail_address') && $request->filled('gmail_app_password')) {
            $mailConfigurator->configure(strtolower($request->gmail_address), $request->gmail_app_password, $business->name);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
