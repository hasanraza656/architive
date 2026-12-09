<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Mail\Portal\WelcomeCustomer;
use App\Models\User;
use App\Services\Notifications\PortalMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customers. A customer account has no password: they sign in with an e-mailed code (OtpService).
 * store() answers JSON when called from the order form so a customer can be added without leaving the page.
 */
class CustomerController extends Controller
{
    public function __construct(private PortalMailer $mailer)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $customers = User::customers()
            ->withCount(['orders' => fn ($o) => $o->listed()])
            ->withSum(['orders as paid_cents' => fn ($o) => $o->whereNotNull('paid_at')], 'total_cents')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('first_name', 'like', "%$q%")->orWhere('last_name', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->latest('id')->paginate(15)->withQueryString();

        return view('portal.admin.customers.index', compact('customers', 'q'));
    }

    public function create()
    {
        return view('portal.admin.customers.form', ['customer' => new User(['phone_country' => 'US']), 'countries' => config('countries')]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse|RedirectResponse
    {
        $customer = User::create($request->customerData() + ['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        // the welcome e-mail is optional (tick box, on by default); a mail-server problem never stops the customer from being created
        \App\Models\Order::directFor($customer);   // the customer can be written to straight away, before any request or order exists

        $welcome = $request->wantsWelcome() ? $this->mailer->send($customer->email, new WelcomeCustomer($customer)) : null;

        if ($request->expectsJson()) {
            return response()->json([
                'welcome' => $welcome,
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
            ], 201);
        }

        $redirect = redirect()->route('admin.customers.show', $customer);

        return match ($welcome) {
            true => $redirect->with('success', 'Customer created. The welcome e-mail was sent to ' . $customer->email . '.'),
            false => $redirect->with('error', 'Customer created, but the welcome e-mail could not be sent. You can try again with "Send welcome e-mail".'),
            default => $redirect->with('success', 'Customer created.'),
        };
    }

    /** Opens the customer's direct chat (created the first time), so the team can write to them before any request or order exists. */
    public function chat(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer() && $customer->is_active, 404);

        return redirect()->route('admin.orders.show', \App\Models\Order::directFor($customer));
    }

    /** Manual "send the welcome e-mail" button (customer page and order page). */
    public function welcome(User $customer): RedirectResponse
    {
        if (! $customer->is_active) {
            return back()->with('error', 'This account is switched off, so no welcome e-mail was sent.');
        }

        return $this->mailer->send($customer->email, new WelcomeCustomer($customer))
            ? back()->with('success', 'Welcome e-mail sent to ' . $customer->email . '.')
            : back()->with('error', 'The welcome e-mail could not be sent. Please check the mail settings and try again.');
    }

    public function show(User $customer)
    {
        $customer->load(['orders' => fn ($q) => $q->listed()->latest('id')]);
        $chat = \App\Models\Order::where('customer_id', $customer->id)->where('source', \App\Models\Order::SOURCE_DIRECT)->first();

        return view('portal.admin.customers.show', compact('customer', 'chat'));
    }

    /** Removes the customer together with all of their orders, requests, messages and files. */
    public function destroy(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);
        $name = $customer->name ?: $customer->email;

        DB::transaction(function () use ($customer) {
            $customer->orders()->get()->each->delete();   // one by one so uploaded files are removed from disk too
            \App\Models\LoginCode::where('email', $customer->email)->delete();
            $customer->delete();
        });

        return redirect()->route('admin.customers.index')->with('success', "Customer $name and all of their orders were deleted.");
    }

    public function edit(User $customer)
    {
        return view('portal.admin.customers.form', ['customer' => $customer, 'countries' => config('countries')]);
    }

    public function update(StoreCustomerRequest $request, User $customer): RedirectResponse
    {
        $data = $request->customerData();
        $data['is_active'] = $request->boolean('is_active');
        $customer->update($data);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }
}
