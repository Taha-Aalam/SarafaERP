<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\LoyaltyTransaction;
use App\Models\MarketingCampaign;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerCrmController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withCount('invoices')
            ->withSum('invoices', 'grand_total')
            ->when($request->tier, fn ($q, $t) => $q->where('group_tier', $t))
            ->when($request->search, function ($q, $s) {
                $phoneHash = Customer::phoneHashFor((string) $s);
                $q->where(function ($w) use ($s, $phoneHash) {
                    $w->where('name', 'like', "%{$s}%");
                    if ($phoneHash !== null) {
                        $w->orWhere('phone_hash', $phoneHash);
                    }
                });
            })
            ->latest()
            ->paginate(20);

        $window = $request->get('window', '7days'); // today, 7days, 15days, 30days, this_month
        $eventType = $request->get('event_type', 'all'); // all, birthday, anniversary

        // Collect upcoming events with metadata
        $eventsList = collect();

        if (in_array($eventType, ['all', 'birthday'])) {
            $birthdays = Customer::getUpcomingEvents('birthday', $window);
            foreach ($birthdays as $c) {
                $days = $c->daysUntilEvent('birthday');
                $nextDate = $c->nextEventDate('birthday');
                $badge = $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow (1 day)' : "In {$days} days");
                $eventsList->push([
                    'customer' => $c,
                    'type' => 'birthday',
                    'icon' => 'cake',
                    'event_name' => 'Birthday',
                    'date' => $c->dob,
                    'next_date' => $nextDate,
                    'days_until' => $days,
                    'badge' => $badge,
                ]);
            }
        }

        if (in_array($eventType, ['all', 'anniversary'])) {
            $anniversaries = Customer::getUpcomingEvents('anniversary', $window);
            foreach ($anniversaries as $c) {
                $days = $c->daysUntilEvent('anniversary');
                $nextDate = $c->nextEventDate('anniversary');
                $badge = $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow (1 day)' : "In {$days} days");
                $eventsList->push([
                    'customer' => $c,
                    'type' => 'anniversary',
                    'icon' => 'ring',
                    'event_name' => 'Anniversary',
                    'date' => $c->anniversary,
                    'next_date' => $nextDate,
                    'days_until' => $days,
                    'badge' => $badge,
                ]);
            }
        }

        $upcomingEvents = $eventsList->sortBy('days_until')->values();

        $stats = [
            'today' => Customer::getUpcomingEvents('birthday', 'today')->count() + Customer::getUpcomingEvents('anniversary', 'today')->count(),
            'seven_days' => Customer::getUpcomingEvents('birthday', '7days')->count() + Customer::getUpcomingEvents('anniversary', '7days')->count(),
            'fifteen_days' => Customer::getUpcomingEvents('birthday', '15days')->count() + Customer::getUpcomingEvents('anniversary', '15days')->count(),
            'one_month' => Customer::getUpcomingEvents('birthday', '30days')->count() + Customer::getUpcomingEvents('anniversary', '30days')->count(),
            'this_month' => Customer::getUpcomingEvents('birthday', 'month')->count() + Customer::getUpcomingEvents('anniversary', 'month')->count(),
        ];

        $campaigns = MarketingCampaign::latest()->take(10)->get();
        $feedbacks = CustomerFeedback::with(['customer', 'invoice'])->latest()->take(10)->get();

        return view('crm.index', compact('customers', 'upcomingEvents', 'stats', 'window', 'eventType', 'campaigns', 'feedbacks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'dob' => 'nullable|date',
            'anniversary' => 'nullable|date',
            'pan_number' => 'nullable|string',
            'group_tier' => 'required|in:standard,silver,gold,vip',
            'credit_limit' => 'nullable|numeric|min:0',
            'preferences' => 'nullable|string',
        ]);

        // Phone is encrypted at rest; uniqueness is enforced on the
        // sha256 blind index instead of the plaintext column.
        if (Customer::where('phone_hash', Customer::phoneHashFor($data['phone']))->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'The phone has already been taken.',
            ]);
        }

        $next = (Customer::withTrashed()->max('id') ?? 0) + 1;
        $data['customer_code'] = 'CUST-'.str_pad($next, 4, '0', STR_PAD_LEFT);
        $customer = Customer::create($data);

        AuditService::log('CRM', 'create', "Registered customer {$customer->name}", $customer);

        return back()->with('success', "Customer {$customer->name} ({$customer->customer_code}) added.");
    }

    public function show(Customer $customer)
    {
        $customer->load(['invoices.items', 'oldGoldPurchases', 'goldSchemes', 'loyaltyTransactions', 'wishlists.product']);

        return view('crm.show', compact('customer'));
    }

    public function adjustLoyalty(Customer $customer, Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:earn,redeem,adjust',
            'points' => 'required|integer|min:1',
            'description' => 'required|string',
        ]);

        $actor = Auth::user();

        // S3(b) caps for cashier/salesperson manual adjustments (config in
        // config/sarafa.php). Manager/admin are exempt — the override path.
        // Manual adjustments are the rows this action writes (no billing
        // reference), gross points within the calendar day.
        if (in_array($actor->role, ['cashier', 'salesperson'], true)) {
            $perTxnCap = (int) config('sarafa.loyalty.manual_adjust_per_txn_cap', 1000);
            $dailyCap = (int) config('sarafa.loyalty.manual_adjust_daily_cap', 5000);

            if ($data['points'] > $perTxnCap) {
                throw ValidationException::withMessages([
                    'points' => "Manual loyalty adjustments are capped at {$perTxnCap} points per adjustment for your role.",
                ]);
            }

            $adjustedToday = (int) LoyaltyTransaction::where('user_id', $actor->id)
                ->whereNull('reference')
                ->whereDate('created_at', today())
                ->sum('points');

            if ($adjustedToday + $data['points'] > $dailyCap) {
                throw ValidationException::withMessages([
                    'points' => "This would exceed the daily manual-adjustment cap of {$dailyCap} points ({$adjustedToday} already adjusted today). Ask a manager to make this adjustment.",
                ]);
            }
        }

        if ($data['type'] === 'redeem') {
            if ($customer->loyalty_points < $data['points']) {
                return back()->withErrors(['points' => 'Insufficient loyalty points.']);
            }
            $customer->decrement('loyalty_points', $data['points']);
        } else {
            $customer->increment('loyalty_points', $data['points']);
        }

        LoyaltyTransaction::create([
            'customer_id' => $customer->id,
            'user_id' => $actor->id,
            'points' => $data['points'],
            'type' => $data['type'],
            'description' => $data['description'],
        ]);

        return back()->with('success', 'Loyalty points updated.');
    }

    public function storeCampaign(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'channel' => 'required|in:whatsapp,sms,email',
            'occasion' => 'required|string',
            'target_group' => 'required|string',
            'message' => 'required|string',
        ]);

        $target = $data['target_group'];
        $audienceCount = 0;

        if (str_starts_with($target, 'birthday_')) {
            $win = substr($target, strlen('birthday_'));
            $matching = Customer::getUpcomingEvents('birthday', $win);
            $audienceCount = $matching->count();
        } elseif (str_starts_with($target, 'anniversary_')) {
            $win = substr($target, strlen('anniversary_'));
            $matching = Customer::getUpcomingEvents('anniversary', $win);
            $audienceCount = $matching->count();
        } elseif ($target === 'all') {
            $audienceCount = Customer::count();
        } else {
            $audienceCount = Customer::where('group_tier', $target)->count();
        }

        $campaign = MarketingCampaign::create($data + [
            'status' => 'sent',
            'sent_count' => $audienceCount,
        ]);

        AuditService::log('CRM', 'campaign', "Dispatched campaign '{$data['title']}' to {$audienceCount} customers via {$data['channel']}", $campaign);

        return back()->with('success', "Campaign '{$data['title']}' dispatched to {$audienceCount} target customers via {$data['channel']}.");
    }

    public function sendDirectGreeting(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'occasion' => 'required|string',
            'channel' => 'required|in:whatsapp,sms,email',
            'message' => 'required|string',
        ]);

        $customer = Customer::findOrFail($data['customer_id']);

        $campaign = MarketingCampaign::create([
            'title' => "Direct {$data['occasion']} Greeting — {$customer->name}",
            'channel' => $data['channel'],
            'occasion' => strtolower($data['occasion']),
            'target_group' => $customer->group_tier,
            'message' => $data['message'],
            'status' => 'sent',
            'sent_count' => 1,
        ]);

        AuditService::log('CRM', 'direct_greeting', "Sent {$data['occasion']} greeting to {$customer->name} ({$customer->phone}) via {$data['channel']}", $campaign);

        return back()->with('success', "Greeting sent to {$customer->name} via {$data['channel']}!");
    }

    public function destroyCustomer(Customer $customer)
    {
        $name = $customer->name;
        $customer->delete();

        AuditService::log('CRM', 'delete_customer', "Deleted customer {$name}");

        return back()->with('success', "Customer {$name} deleted successfully.");
    }

    public function destroyCampaign(MarketingCampaign $campaign)
    {
        $title = $campaign->title;
        $campaign->delete();

        AuditService::log('CRM', 'delete_campaign', "Deleted campaign {$title}");

        return back()->with('success', "Campaign {$title} deleted successfully.");
    }
}
