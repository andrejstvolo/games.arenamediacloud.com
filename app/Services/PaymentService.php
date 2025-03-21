<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\PaymentMethod;
use App\Exceptions\PaymentException;
use Stripe\StripeClient;
use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;

class PaymentService
{
    protected $gateway;
    protected $stripeClient;
    protected $paypalClient;

    public function __construct()
    {
        $this->gateway = config('payment.default');
        
        if ($this->gateway === 'stripe') {
            $this->stripeClient = new StripeClient(config('payment.gateways.stripe.secret'));
        } elseif ($this->gateway === 'paypal') {
            $environment = config('payment.gateways.paypal.mode') === 'sandbox'
                ? new SandboxEnvironment(
                    config('payment.gateways.paypal.client_id'),
                    config('payment.gateways.paypal.client_secret')
                )
                : new ProductionEnvironment(
                    config('payment.gateways.paypal.client_id'),
                    config('payment.gateways.paypal.client_secret')
                );
            
            $this->paypalClient = new PayPalHttpClient($environment);
        }
    }

    /**
     * Process a subscription payment
     */
    public function processSubscription(User $user, string $planId, string $paymentMethodId): Subscription
    {
        try {
            $plan = config("payment.plans.{$planId}");
            if (!$plan) {
                throw new PaymentException('Invalid subscription plan.');
            }

            if ($this->gateway === 'stripe') {
                return $this->processStripeSubscription($user, $plan, $paymentMethodId);
            } elseif ($this->gateway === 'paypal') {
                return $this->processPayPalSubscription($user, $plan, $paymentMethodId);
            }

            throw new PaymentException('Unsupported payment gateway.');
        } catch (\Exception $e) {
            throw new PaymentException('Failed to process subscription: ' . $e->getMessage());
        }
    }

    /**
     * Process a pay-per-view payment
     */
    public function processPayPerView(User $user, int $gameId, string $paymentMethodId): Transaction
    {
        try {
            $price = config('payment.pay_per_view.default_price');

            if ($this->gateway === 'stripe') {
                return $this->processStripePayPerView($user, $gameId, $price, $paymentMethodId);
            } elseif ($this->gateway === 'paypal') {
                return $this->processPayPalPayPerView($user, $gameId, $price, $paymentMethodId);
            }

            throw new PaymentException('Unsupported payment gateway.');
        } catch (\Exception $e) {
            throw new PaymentException('Failed to process pay-per-view payment: ' . $e->getMessage());
        }
    }

    /**
     * Process an advertisement campaign payment
     */
    public function processAdvertisementPayment(User $user, array $campaign, string $paymentMethodId): Transaction
    {
        try {
            $amount = $this->calculateCampaignCost($campaign);

            if ($amount < config('payment.advertisement.minimum_budget')) {
                throw new PaymentException('Campaign budget is below minimum requirement.');
            }

            if ($this->gateway === 'stripe') {
                return $this->processStripeAdPayment($user, $amount, $campaign, $paymentMethodId);
            } elseif ($this->gateway === 'paypal') {
                return $this->processPayPalAdPayment($user, $amount, $campaign, $paymentMethodId);
            }

            throw new PaymentException('Unsupported payment gateway.');
        } catch (\Exception $e) {
            throw new PaymentException('Failed to process advertisement payment: ' . $e->getMessage());
        }
    }

    /**
     * Add a new payment method
     */
    public function addPaymentMethod(User $user, array $paymentDetails): PaymentMethod
    {
        try {
            if ($this->gateway === 'stripe') {
                return $this->addStripePaymentMethod($user, $paymentDetails);
            } elseif ($this->gateway === 'paypal') {
                return $this->addPayPalPaymentMethod($user, $paymentDetails);
            }

            throw new PaymentException('Unsupported payment gateway.');
        } catch (\Exception $e) {
            throw new PaymentException('Failed to add payment method: ' . $e->getMessage());
        }
    }

    /**
     * Process a refund
     */
    public function processRefund(Transaction $transaction): bool
    {
        try {
            if (!$this->isRefundable($transaction)) {
                throw new PaymentException('Transaction is not eligible for refund.');
            }

            if ($this->gateway === 'stripe') {
                return $this->processStripeRefund($transaction);
            } elseif ($this->gateway === 'paypal') {
                return $this->processPayPalRefund($transaction);
            }

            throw new PaymentException('Unsupported payment gateway.');
        } catch (\Exception $e) {
            throw new PaymentException('Failed to process refund: ' . $e->getMessage());
        }
    }

    /**
     * Calculate campaign cost
     */
    protected function calculateCampaignCost(array $campaign): float
    {
        $impressionCost = $campaign['estimated_impressions'] * config('payment.advertisement.cost_per_impression');
        $clickCost = $campaign['estimated_clicks'] * config('payment.advertisement.cost_per_click');
        
        return round($impressionCost + $clickCost, 2);
    }

    /**
     * Check if transaction is refundable
     */
    protected function isRefundable(Transaction $transaction): bool
    {
        $refundWindow = config('payment.processing.refund_window_days');
        return $transaction->created_at->addDays($refundWindow)->isFuture();
    }

    /**
     * Process Stripe subscription
     */
    protected function processStripeSubscription(User $user, array $plan, string $paymentMethodId): Subscription
    {
        $customer = $this->getOrCreateStripeCustomer($user);
        
        $subscription = $this->stripeClient->subscriptions->create([
            'customer' => $customer->id,
            'items' => [['price' => $plan['stripe_price_id']]],
            'payment_behavior' => 'default_incomplete',
            'payment_settings' => ['payment_method_types' => ['card']],
            'expand' => ['latest_invoice.payment_intent'],
        ]);

        return Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan['id'],
            'gateway_id' => $subscription->id,
            'status' => $subscription->status,
            'current_period_end' => $subscription->current_period_end,
        ]);
    }

    /**
     * Process PayPal subscription
     */
    protected function processPayPalSubscription(User $user, array $plan, string $paymentMethodId): Subscription
    {
        // PayPal subscription implementation
        // This would use the PayPal Subscriptions API
    }

    /**
     * Process Stripe pay-per-view payment
     */
    protected function processStripePayPerView(User $user, int $gameId, float $price, string $paymentMethodId): Transaction
    {
        $customer = $this->getOrCreateStripeCustomer($user);
        
        $paymentIntent = $this->stripeClient->paymentIntents->create([
            'amount' => (int)($price * 100),
            'currency' => config('payment.gateways.stripe.currency'),
            'customer' => $customer->id,
            'payment_method' => $paymentMethodId,
            'confirm' => true,
            'metadata' => [
                'type' => 'pay_per_view',
                'game_id' => $gameId,
            ],
        ]);

        return Transaction::create([
            'user_id' => $user->id,
            'amount' => $price,
            'type' => 'pay_per_view',
            'status' => $paymentIntent->status,
            'gateway_id' => $paymentIntent->id,
            'metadata' => ['game_id' => $gameId],
        ]);
    }

    /**
     * Process PayPal pay-per-view payment
     */
    protected function processPayPalPayPerView(User $user, int $gameId, float $price, string $paymentMethodId): Transaction
    {
        // PayPal pay-per-view implementation
        // This would use the PayPal Orders API
    }

    /**
     * Get or create Stripe customer
     */
    protected function getOrCreateStripeCustomer(User $user): \Stripe\Customer
    {
        if ($user->stripe_customer_id) {
            return $this->stripeClient->customers->retrieve($user->stripe_customer_id);
        }

        $customer = $this->stripeClient->customers->create([
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => ['user_id' => $user->id],
        ]);

        $user->update(['stripe_customer_id' => $customer->id]);

        return $customer;
    }
} 