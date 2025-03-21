<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Cashier\Exceptions\IncompletePayment;

class SubscriptionController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Display subscription management page
     */
    public function index()
    {
        $user = Auth::user();
        $currentSubscription = $user->subscription('default');
        $paymentMethods = $user->paymentMethods();

        return view('subscriptions.index', [
            'currentSubscription' => $currentSubscription,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    /**
     * Handle subscription creation
     */
    public function create(Request $request)
    {
        $request->validate([
            'plan' => 'required|string|in:' . implode(',', array_keys(config('payment.plans'))),
        ]);

        $user = Auth::user();
        $plan = $request->plan;

        try {
            $subscription = $this->paymentService->processSubscription($user, $plan);
            return redirect()->route('subscriptions.index')
                ->with('success', 'Subscription created successfully.');
        } catch (IncompletePayment $exception) {
            return redirect()->route('cashier.payment', [
                $exception->payment->id,
                'redirect' => route('subscriptions.index')
            ]);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Cancel the subscription
     */
    public function cancel()
    {
        $user = Auth::user();
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
            return redirect()->route('subscriptions.index')
                ->with('success', 'Subscription cancelled successfully.');
        }

        return back()->withErrors(['error' => 'No active subscription found.']);
    }

    /**
     * Resume a cancelled subscription
     */
    public function resume()
    {
        $user = Auth::user();
        $subscription = $user->subscription('default');

        if ($subscription && $subscription->cancelled()) {
            $subscription->resume();
            return redirect()->route('subscriptions.index')
                ->with('success', 'Subscription resumed successfully.');
        }

        return back()->withErrors(['error' => 'No cancelled subscription found.']);
    }

    /**
     * Change subscription plan
     */
    public function changePlan(Request $request)
    {
        $request->validate([
            'plan' => 'required|string|in:' . implode(',', array_keys(config('payment.plans'))),
        ]);

        $user = Auth::user();
        $subscription = $user->subscription('default');
        $newPlan = $request->plan;

        try {
            if ($subscription) {
                $subscription->swap($newPlan);
                return redirect()->route('subscriptions.index')
                    ->with('success', 'Subscription plan changed successfully.');
            }

            return back()->withErrors(['error' => 'No active subscription found.']);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Store a new payment method
     */
    public function storePaymentMethod(Request $request)
    {
        $request->validate([
            'payment_method_id' => 'required|string',
        ]);

        try {
            $user = Auth::user();
            $paymentMethod = $this->paymentService->addPaymentMethod(
                $user,
                $request->payment_method_id
            );

            if (!$user->hasDefaultPaymentMethod()) {
                $user->updateDefaultPaymentMethod($paymentMethod);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Set default payment method
     */
    public function setDefaultPaymentMethod(Request $request)
    {
        $request->validate([
            'payment_method_id' => 'required|string',
        ]);

        try {
            $user = Auth::user();
            $user->updateDefaultPaymentMethod($request->payment_method_id);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Remove payment method
     */
    public function removePaymentMethod($paymentMethodId)
    {
        try {
            $user = Auth::user();
            $paymentMethod = $user->findPaymentMethod($paymentMethodId);

            if ($paymentMethod) {
                $paymentMethod->delete();
                return response()->json(['success' => true]);
            }

            return response()->json(['error' => 'Payment method not found.'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Redirect to Stripe billing portal
     */
    public function billingPortal()
    {
        $user = Auth::user();
        return redirect()->to($user->billingPortalUrl(route('subscriptions.index')));
    }
} 