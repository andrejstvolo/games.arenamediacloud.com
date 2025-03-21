@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100">
    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Current Subscription Status -->
            @if($currentSubscription)
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg mb-6">
                <div class="p-6">
                    <h2 class="text-2xl font-bold text-gray-900">Current Subscription</h2>
                    <div class="mt-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-lg font-medium text-gray-900">{{ $currentSubscription->plan->name }}</p>
                                <p class="text-sm text-gray-500">Next billing date: {{ $currentSubscription->current_period_end->format('F j, Y') }}</p>
                            </div>
                            <span class="px-3 py-1 text-sm font-semibold {{ $currentSubscription->status === 'active' ? 'text-green-800 bg-green-100' : 'text-yellow-800 bg-yellow-100' }} rounded-full">
                                {{ ucfirst($currentSubscription->status) }}
                            </span>
                        </div>
                        <div class="mt-4 flex space-x-4">
                            <button onclick="cancelSubscription()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:text-gray-500 focus:outline-none focus:border-blue-300 focus:ring focus:ring-blue-200 active:text-gray-800 active:bg-gray-50 disabled:opacity-25 transition">
                                Cancel Subscription
                            </button>
                            <button onclick="window.location.href='{{ route('billing-portal') }}'" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest bg-blue-600 hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition">
                                Manage Billing
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Subscription Plans -->
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6">
                    <h2 class="text-2xl font-bold text-gray-900">Subscription Plans</h2>
                    <p class="mt-2 text-gray-500">Choose the plan that best fits your needs.</p>

                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                        @foreach(config('payment.plans') as $planId => $plan)
                        <div class="border rounded-lg p-6 {{ $currentSubscription && $currentSubscription->plan_id === $planId ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}">
                            <h3 class="text-xl font-semibold text-gray-900">{{ $plan['name'] }}</h3>
                            <p class="mt-4 text-3xl font-bold text-gray-900">${{ number_format($plan['price'], 2) }}</p>
                            <p class="text-sm text-gray-500">per {{ $plan['interval'] }}</p>

                            <ul class="mt-6 space-y-4">
                                @foreach($plan['features'] as $feature)
                                <li class="flex items-start">
                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="ml-3 text-gray-700">{{ $feature }}</span>
                                </li>
                                @endforeach
                            </ul>

                            <div class="mt-8">
                                @if($currentSubscription && $currentSubscription->plan_id === $planId)
                                <button disabled class="w-full px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest bg-gray-400 cursor-not-allowed">
                                    Current Plan
                                </button>
                                @else
                                <button onclick="selectPlan('{{ $planId }}')" class="w-full px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest bg-blue-600 hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition">
                                    {{ $currentSubscription ? 'Switch Plan' : 'Subscribe' }}
                                </button>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="mt-6 bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6">
                    <h2 class="text-2xl font-bold text-gray-900">Payment Methods</h2>
                    <div class="mt-4">
                        @if($paymentMethods->isEmpty())
                        <p class="text-gray-500">No payment methods added yet.</p>
                        @else
                        <div class="space-y-4">
                            @foreach($paymentMethods as $method)
                            <div class="flex items-center justify-between border-b border-gray-200 pb-4">
                                <div class="flex items-center">
                                    @if($method->type === 'card')
                                    <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">•••• •••• •••• {{ $method->last4 }}</p>
                                        <p class="text-sm text-gray-500">Expires {{ $method->exp_month }}/{{ $method->exp_year }}</p>
                                    </div>
                                    @endif
                                </div>
                                <div class="flex space-x-3">
                                    @if($method->is_default)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        Default
                                    </span>
                                    @else
                                    <button onclick="setDefaultPaymentMethod('{{ $method->id }}')" class="text-sm text-blue-600 hover:text-blue-900">
                                        Set as Default
                                    </button>
                                    @endif
                                    <button onclick="removePaymentMethod('{{ $method->id }}')" class="text-sm text-red-600 hover:text-red-900">
                                        Remove
                                    </button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <button onclick="addPaymentMethod()" class="mt-6 inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:text-gray-500 focus:outline-none focus:border-blue-300 focus:ring focus:ring-blue-200 active:text-gray-800 active:bg-gray-50 disabled:opacity-25 transition">
                            Add Payment Method
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Method Modal -->
<div id="payment-modal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden" x-show="showPaymentModal">
    <div class="fixed inset-0 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-lg bg-white px-4 pb-4 pt-5 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:p-6">
                <div>
                    <h3 class="text-lg font-medium leading-6 text-gray-900">Add Payment Method</h3>
                    <div class="mt-2">
                        <div id="card-element" class="mt-4 block w-full rounded-md border-gray-300 shadow-sm"></div>
                        <div id="card-errors" class="mt-2 text-sm text-red-600" role="alert"></div>
                    </div>
                </div>
                <div class="mt-5 sm:mt-6 sm:grid sm:grid-flow-row-dense sm:grid-cols-2 sm:gap-3">
                    <button type="button" onclick="submitPaymentMethod()" class="inline-flex w-full justify-center rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 sm:col-start-2">Add</button>
                    <button type="button" onclick="closePaymentModal()" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:col-start-1 sm:mt-0">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://js.stripe.com/v3/"></script>
<script>
const stripe = Stripe('{{ config('payment.gateways.stripe.key') }}');
const elements = stripe.elements();
const cardElement = elements.create('card');

let paymentModal = document.getElementById('payment-modal');

function selectPlan(planId) {
    window.location.href = `{{ route('subscriptions.create') }}?plan=${planId}`;
}

function addPaymentMethod() {
    paymentModal.classList.remove('hidden');
    cardElement.mount('#card-element');
}

function closePaymentModal() {
    paymentModal.classList.add('hidden');
    cardElement.unmount();
}

async function submitPaymentMethod() {
    const { paymentMethod, error } = await stripe.createPaymentMethod({
        type: 'card',
        card: cardElement,
    });

    if (error) {
        const errorElement = document.getElementById('card-errors');
        errorElement.textContent = error.message;
        return;
    }

    // Submit payment method to server
    const response = await fetch('{{ route('payment-methods.store') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            payment_method_id: paymentMethod.id
        })
    });

    if (response.ok) {
        window.location.reload();
    } else {
        const errorElement = document.getElementById('card-errors');
        errorElement.textContent = 'Failed to add payment method. Please try again.';
    }
}

function setDefaultPaymentMethod(methodId) {
    if (confirm('Set this as your default payment method?')) {
        fetch('{{ route('payment-methods.default') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                payment_method_id: methodId
            })
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
    }
}

function removePaymentMethod(methodId) {
    if (confirm('Remove this payment method?')) {
        fetch(`{{ route('payment-methods.destroy', '') }}/${methodId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
    }
}

function cancelSubscription() {
    if (confirm('Are you sure you want to cancel your subscription?')) {
        fetch('{{ route('subscriptions.cancel') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
    }
}
</script>
@endpush
@endsection 