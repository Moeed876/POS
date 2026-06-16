<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Supplier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('payments.view');

        return view('payments.index', [
            'payments' => Payment::with(['customer', 'supplier'])->latest('paid_at')->paginate(30),
            'customers' => Customer::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('payments.create');

        $data = $request->validate([
            'direction' => ['required', 'in:received,paid'],
            'customer_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'method' => ['required', 'in:cash,card,bank,mobile_wallet,credit'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $businessId = $request->user()->business_id;
        if (! empty($data['customer_id'])) {
            Customer::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($data['customer_id']);
        }
        if (! empty($data['supplier_id'])) {
            Supplier::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($data['supplier_id']);
        }

        $payment = Payment::create($data + ['business_id' => $businessId, 'created_by' => $request->user()->id]);
        $audit->log('payment.created', $payment, [], $payment->toArray(), $request);

        return back()->with('status', 'payment-saved');
    }
}
