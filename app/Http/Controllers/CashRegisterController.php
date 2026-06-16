<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Payment;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('payments.view');

        $openRegister = CashRegister::where('user_id', $request->user()->id)->whereNull('closed_at')->latest()->first();

        return view('cash-registers.index', [
            'openRegister' => $openRegister,
            'registers' => CashRegister::with(['user', 'branch'])->latest('opened_at')->paginate(20),
            'todayCash' => Payment::where('method', 'cash')->whereDate('paid_at', today())->sum('amount'),
            'methodTotals' => Payment::selectRaw('method, direction, sum(amount) as total')
                ->whereDate('paid_at', today())
                ->groupBy('method', 'direction')
                ->get(),
        ]);
    }

    public function open(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('payments.create');

        $data = $request->validate(['opening_cash' => ['required', 'numeric', 'min:0']]);

        if (CashRegister::where('user_id', $request->user()->id)->whereNull('closed_at')->exists()) {
            return back()->withErrors(['opening_cash' => 'You already have an open register.']);
        }

        $register = CashRegister::create([
            'business_id' => $request->user()->business_id,
            'branch_id' => $request->user()->branch_id,
            'user_id' => $request->user()->id,
            'opening_cash' => $data['opening_cash'],
            'opened_at' => now(),
        ]);
        $audit->log('cash-register.opened', $register, [], $register->toArray(), $request);

        return back()->with('status', 'register-opened');
    }

    public function close(Request $request, CashRegister $cashRegister, AuditService $audit): RedirectResponse
    {
        $this->authorize('payments.create');

        $data = $request->validate(['closing_cash' => ['required', 'numeric', 'min:0']]);
        $old = $cashRegister->toArray();
        $cashRegister->update(['closing_cash' => $data['closing_cash'], 'closed_at' => now()]);
        $audit->log('cash-register.closed', $cashRegister, $old, $cashRegister->fresh()->toArray(), $request);

        return back()->with('status', 'register-closed');
    }
}
