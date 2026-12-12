<div class="space-y-8">
    <x-ui.page-header
        title="Companies"
        eyebrow="Library"
        description="Brokers and prop firms. Accounts belong to a company, and each company defines its own contract and point sizes per symbol."
    >
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Add company</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface">
        @if ($companies->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    icon="layers"
                    title="No companies yet"
                    description="Add the broker or prop firm you trade with, then configure its symbol specifications."
                >
                    <x-slot:action>
                        <x-ui.button wire:click="create" icon="plus">Add your first company</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line text-[12px] uppercase tracking-[0.12em] text-muted">
                            <th class="px-4 py-3 font-medium">Company</th>
                            <th class="px-3 py-3 font-medium">Legal name</th>
                            <th class="px-3 py-3 text-right font-medium">Accounts</th>
                            <th class="px-3 py-3 text-right font-medium">Symbols</th>
                            <th class="px-3 py-3 text-right font-medium">Trades</th>
                            <th class="px-3 py-3 font-medium">Created</th>
                            <th class="px-3 py-3 font-medium">Updated</th>
                            <th class="px-4 py-3 text-right font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($companies as $company)
                            <tr wire:key="company-{{ $company->id }}" class="group text-[14px] transition-colors hover:bg-raised/60">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-8 items-center justify-center border border-brand/25 bg-brand/10 text-brand">
                                            <x-ui.icon name="layers" class="size-4" />
                                        </span>
                                        <p class="font-semibold text-ink">{{ $company->name }}</p>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-muted">{{ $company->unique_name }}</td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ numberFormat($company->accounts_count) }}</td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ numberFormat($company->symbols_count) }}</td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ numberFormat($company->trades_count) }}</td>
                                <td class="whitespace-nowrap px-3 py-3"><x-ui.time class="!text-[14px]" :value="$company->created_at" /></td>
                                <td class="whitespace-nowrap px-3 py-3"><x-ui.time class="!text-[14px]" :value="$company->updated_at" /></td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="edit({{ $company->id }})" class="cursor-pointer p-1.5 text-muted hover:text-ink" aria-label="Edit company" title="Edit company">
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
                        <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit company' : 'New company' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Broker / prop firm</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Close" title="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <x-ui.input name="name" label="Name" wire:model="name" placeholder="Combat Capital" hint="Short display name." required />
                    <x-ui.input name="uniqueName" label="Unique name" wire:model="uniqueName" placeholder="Combat Capital Markets Ltd" hint="Legal name as printed on MT5 statements." required />
                </div>

                <div class="mt-7 flex items-center justify-end gap-2 border-t border-line pt-5">
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">{{ $editingId ? 'Save changes' : 'Create company' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
