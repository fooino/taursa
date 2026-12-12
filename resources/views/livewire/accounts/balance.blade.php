<div class="space-y-6">
    <x-ui.page-header
        title="Balance"
        eyebrow="Account"
        :description="'Deposits and withdrawals for '.$account->name.'. Trade percentages use the balance at each trade entry.'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('accounts.index')" icon="arrow-left">Back to accounts</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.stat label="Initial balance" :value="$account->currency . ' ' . $account->balance_prettified" hint="Reference balance for risk rules" icon="wallet" />
        
        <x-ui.stat label="Current balance" :value="$account->currency . ' ' . $account->current_balance_prettified" hint="Includes deposits, withdrawals and realized trades" tone="brand" icon="chart" />
        
        <x-ui.stat label="Client ID" :value="$account->client_id" :hint="$account->company->name ?? 'No company'" icon="database" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[360px_minmax(0,1fr)]">
        <section class="border border-line bg-surface p-5">
            <div class="mb-4 border-b border-line pb-4">
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Cash movement</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Record deposit or withdrawal</h2>
            </div>

            <form wire:submit="save" class="space-y-4">
                
                <x-ui.select name="type" label="Type" wire:model="type" required>
                    @foreach ($transactionTypes as $transactionType)
                        <option value="{{ $transactionType->value }}">{{ $transactionType->label() }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="amount" label="Amount ({{ $account->currency }})" wire:model="amount" inputmode="decimal" placeholder="2000" required />
                
                <x-ui.datetime name="occurredAtLocal" label="Date and time" model="occurredAtLocal" :value="$occurredAtLocal" required />
                
                <x-ui.textarea name="note" label="Note" wire:model="note" rows="3" placeholder="Optional context" />
                
                <x-ui.button type="submit" class="w-full" icon="check">Record transaction</x-ui.button>
            </form>
        </section>

        <section class="border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">History</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Deposits and withdrawals</h2>
            </div>

            @if ($transactions->isEmpty())
                <p class="p-8 text-center text-[12px] text-muted">No cash movements recorded yet. The initial balance is the starting point.</p>
            @else
                <div class="divide-y divide-line">
                    @foreach ($transactions as $transaction)
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <div>
                                <p class="text-[14px] font-medium {{ $transaction->type->color() }}">{{ $transaction->type->label() }}</p>
                                <p class="mt-0.5 text-[14px] text-muted">

                                    <x-ui.time :value="$transaction->occurred_at" />
                                    <br/>
                                    <br/>
                                    @if ($transaction->note) · {{ $transaction->note }}@endif
                                </p>
                            </div>
                            <p class="tabular text-[14px] font-semibold {{ $transaction->type->color() }}">
                                {{ $transaction->type->sign() }} {{ $account->currency }} {{ $transaction->amount_prettified }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
