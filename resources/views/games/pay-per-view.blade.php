@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100">
    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-gray-900">Purchase Game Access</h2>
                        <span class="px-4 py-2 text-lg font-semibold text-blue-800 bg-blue-100 rounded-full">
                            ${{ number_format($game->pay_per_view_price, 2) }}
                        </span>
                    </div>

                    <div class="mt-6">
                        <div class="border-t border-gray-200 px-4 py-5 sm:p-0">
                            <dl class="sm:divide-y sm:divide-gray-200">
                                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:py-5">
                                    <dt class="text-sm font-medium text-gray-500">Game</dt>
                                    <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                                        {{ $game->homeTeam->name }} vs {{ $game->awayTeam->name }}
                                    </dd>
                                </div>
                                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:py-5">
                                    <dt class="text-sm font-medium text-gray-500">Date & Time</dt>
                                    <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                                        {{ $game->scheduled_at->format('F j, Y g:i A') }}
                                    </dd>
                                </div>
                                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:py-5">
                                    <dt class="text-sm font-medium text-gray-500">League</dt>
                                    <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                                        {{ $game->league->name }}
                                    </dd>
                                </div>
                                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:py-5">
                                    <dt class="text-sm font-medium text-gray-500">Access Duration</dt>
                                    <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                                        {{ config('payment.pay_per_view.replay_access_hours') }} hours after the game
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-8">
                            <h3 class="text-lg font-medium text-gray-900">What's Included</h3>
                            <ul class="mt-4 space-y-4">
                                <li class="flex items-start">
                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="ml-3 text-gray-700">Live HD streaming access</span>
                                </li>
                                <li class="flex items-start">
                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="ml-3 text-gray-700">Instant replay access</span>
                                </li>
                                <li class="flex items-start">
                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="ml-3 text-gray-700">Live statistics and play-by-play</span>
                                </li>
                                <li class="flex items-start">
                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="ml-3 text-gray-700">{{ config('payment.pay_per_view.replay_access_hours') }}-hour replay access after the game</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Payment Method Selection -->
                        <div class="mt-8">
                            <h3 class="text-lg font-medium text-gray-900">Payment Method</h3>
                            @if($paymentMethods->isEmpty())
                            <div class="mt-4">
                                <button onclick="addPaymentMethod()" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest bg-blue-600 hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition">
                                    Add Payment Method
                                </button>
                            </div>
                            @else
                            <div class="mt-4 space-y-4">
                                @foreach($paymentMethods as $method)
                                <div class="flex items-center">
                                    <input type="radio" name="payment_method" value="{{ $method->id }}" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300" {{ $method->is_default ? 'checked' : '' }}>
                                    <label class="ml-3">
                                        <span class="block text-sm font-medium text-gray-700">
                                            •••• •••• •••• {{ $method->last4 }}
                                        </span>
                                        <span class="block text-sm text-gray-500">
                                            Expires {{ $method->exp_month }}/{{ $method->exp_year }}
                                        </span>
                                    </label>
                                </div>
                                @endforeach
                                <div class="mt-4">
                                    <button onclick="addPaymentMethod()" class="text-sm text-blue-600 hover:text-blue-900">
                                        Add New Payment Method
                                    </button>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Purchase Button -->
                        <div class="mt-8">
                            <button onclick="purchaseGame()" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Purchase Access for ${{ number_format($game->pay_per_view_price, 2) }}
                            </button>
                        </div>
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

function purchaseGame() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    if (!paymentMethod) {
        alert('Please select a payment method');
        return;
    }

    fetch('{{ route('games.purchase', $game) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            payment_method_id: paymentMethod.value
        })
    }).then(response => {
        if (response.ok) {
            window.location.href = '{{ route('games.show', $game) }}';
        } else {
            alert('Failed to process payment. Please try again.');
        }
    });
}
</script>
@endpush
@endsection 