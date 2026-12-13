<div class="space-y-6">
    <x-ui.page-header
        title="Balance"
        eyebrow="Account"
        :description="'Deposits and withdrawals for '.$account->label().'. Trade percentages use the balance at each trade entry.'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('accounts.index')" icon="arrow-left">Back to accounts</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.stat label="Initial balance" :value="$account->currency . ' ' . $account->balance_prettified" hint="Reference balance for risk rules" icon="wallet" />

        <x-ui.stat label="Current balance" :value="$account->currency . ' ' . $account->current_balance_prettified" hint="Includes deposits, withdrawals and realized trades" tone="brand" icon="chart" wire:poll.5s>
            <x-slot:badge>
                <span
                    x-data="{ updating: false, timer: null }"
                    x-on:balance-updating.window="updating = true; clearTimeout(timer); timer = setTimeout(() => updating = false, 5000)"
                    x-show="updating"
                    x-transition
                >
                    <x-ui.badge variant="brand" class="animate-pulse">Updating</x-ui.badge>
                </span>
            </x-slot:badge>
        </x-ui.stat>

        <x-ui.stat label="Client ID" :value="$account->client_id" :hint="$account->company->label() ?? 'No company'" icon="database" />
    </div>

    <section class="border border-line bg-surface">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">History</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Deposits and withdrawals</h2>
            </div>

            <x-ui.button size="sm" icon="plus" wire:click="create">Add transaction</x-ui.button>
        </div>

        @if ($transactions->isEmpty())
            <p class="p-8 text-center text-[12px] text-muted">No cash movements recorded yet. The initial balance is the starting point.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[14px]">
                    <thead class="border-b border-line bg-raised/40 text-[12px] font-semibold uppercase tracking-[0.12em] text-muted">
                        <tr>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Type</th>
                            <th class="px-4 py-3 text-right font-medium">Amount</th>
                            <th class="px-4 py-3 font-medium">Note</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($transactions as $transaction)
                            <tr wire:key="transaction-{{ $transaction->id }}" class="transition-colors hover:bg-raised/60">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-ui.time :value="$transaction->occurred_at" />
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$transaction->type->badge()">{{ $transaction->type->label() }}</x-ui.badge>
                                </td>
                                <td class="tabular whitespace-nowrap px-4 py-3 text-right font-semibold {{ $transaction->type->color() }}">
                                    {{ $transaction->type->sign() }} {{ $account->currency }} {{ $transaction->amount_prettified }}
                                </td>
                                <td class="max-w-[320px] px-4 py-3 text-muted">
                                    @if ($transaction->note)
                                        <span class="block truncate" title="{{ $transaction->note }}">{{ $transaction->note }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="edit({{ $transaction->id }})" class="cursor-pointer p-1.5 text-muted transition-colors hover:text-brand" aria-label="Edit transaction" title="Edit transaction">
                                        <x-ui.icon name="pencil" class="size-4" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancel" aria-label="Close form"></button>

            <form wire:submit="save" class="relative w-full max-w-lg border border-line bg-surface p-6 shadow-2xl sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit transaction' : 'New transaction' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Deposit or withdrawal</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Close" title="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <x-ui.select name="type" label="Type" wire:model="type" required>
                        @foreach ($transactionTypes as $transactionType)
                            <option value="{{ $transactionType->value }}">{{ $transactionType->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.input name="amount" label="Amount ({{ $account->currency }})" wire:model="amount" inputmode="decimal" placeholder="2000" required />

                    <x-ui.datetime name="occurredAt" label="Date and time" model="occurredAt" :value="$occurredAt" required />

                    <x-ui.textarea name="note" label="Note" wire:model="note" rows="3" placeholder="Optional context" />
                </div>

                <div class="mt-7 flex items-center justify-end gap-2 border-t border-line pt-5">
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">{{ $editingId ? 'Save changes' : 'Record transaction' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
