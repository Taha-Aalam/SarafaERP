@extends('layouts.app')

@section('header', 'Jewellery POS & price calculation')

@section('content')
<div x-data="jewelleryPos()" class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Left 2 Columns: Barcode / Item Picker & Cart -->
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[240px]">
                    <x-field name="search" label="Search items" placeholder="Barcode, code, HUID or name" x-model="search" x-on:keydown.enter.prevent="addFirstMatch()" />
                </div>
                <div class="w-48">
                    <x-field name="branch" label="Branch" type="select" x-model="branchId">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </x-field>
                </div>
            </div>

            <!-- Quick Pick Grid -->
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-52 overflow-y-auto">
                <template x-for="item in filteredCatalog()" :key="item.id">
                    <button type="button" @click="addItem(item)" class="text-left p-2 rounded-lg border border-slate-200 hover:border-amber-400 hover:bg-amber-50/50 transition-colors">
                        <div class="flex justify-between items-start gap-1">
                            <span class="text-xs font-medium text-slate-800 truncate" x-text="item.name"></span>
                            <span class="text-xs px-2 py-1 rounded-md bg-amber-100 text-amber-800 font-medium" x-text="item.purity"></span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            <span class="font-mono" x-text="item.item_code"></span> · Net: <span x-text="item.net_weight.toFixed(3)"></span>g · ₹<span x-text="item.metal_rate"></span>/g
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Cart Table -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-medium text-slate-800">Billing items (<span x-text="cart.length"></span>)</h2>
                <button type="button" @click="addCustomItem()" class="inline-flex items-center gap-2 text-xs text-amber-700 font-medium hover:underline"><x-icon name="plus" /> Add manual item</button>
            </div>

            <div class="space-y-3" x-show="cart.length > 0">
                <template x-for="(row, idx) in cart" :key="idx">
                    <div class="border border-slate-200 rounded-lg p-3 bg-slate-50/50">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="font-medium text-sm text-slate-900" x-text="row.product_name"></div>
                            <button type="button" @click="cart.splice(idx, 1)" class="text-xs text-rose-600 hover:underline">Remove</button>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2 text-xs">
                            <div>
                                <label :for="'gross-' + idx" class="block text-slate-500">Gross (g)</label>
                                <input type="number" step="0.001" :id="'gross-' + idx" x-model.number="row.gross_weight" @input="row.net_weight = Math.max(0, +(row.gross_weight - row.stone_weight).toFixed(3))" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'stone-' + idx" class="block text-slate-500">Stone (g)</label>
                                <input type="number" step="0.001" :id="'stone-' + idx" x-model.number="row.stone_weight" @input="row.net_weight = Math.max(0, +(row.gross_weight - row.stone_weight).toFixed(3))" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'net-' + idx" class="block text-slate-500">Net wt (g)</label>
                                <input type="number" step="0.001" :id="'net-' + idx" x-model.number="row.net_weight" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white font-medium focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'rate-' + idx" class="block text-slate-500">Rate (₹/g) @if($canOverrideRate)<span class="text-amber-700 font-medium">· override</span>@else<span class="text-slate-500">· auto</span>@endif</label>
                                @if($canOverrideRate)
                                    <input type="number" step="0.01" :id="'rate-' + idx" x-model.number="row.metal_rate" class="w-full border border-amber-300 rounded-lg px-2 py-2 text-sm bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-700">
                                @else
                                    <input type="number" step="0.01" :id="'rate-' + idx" x-model.number="row.metal_rate" readonly class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-slate-100 text-slate-600" title="Auto-fetched live rate">
                                @endif
                                <div class="text-xs text-slate-500 mt-1" x-text="row.rate_effective_at ? 'as of ' + row.rate_effective_at : ''"></div>
                                <div class="text-xs text-amber-700 mt-1" x-show="Math.abs(row.metal_rate - row.original_metal_rate) > 0.005">Override · approved ₹<span x-text="Number(row.original_metal_rate).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span>/g</div>
                            </div>
                            <div>
                                <label :for="'making-type-' + idx" class="block text-slate-500">Making type</label>
                                <select :id="'making-type-' + idx" x-model="row.making_charge_type" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                                    <option value="per_gram">₹/Gram</option>
                                    <option value="percentage">% of Gold</option>
                                    <option value="fixed">Fixed ₹</option>
                                </select>
                            </div>
                            <div>
                                <label :for="'making-value-' + idx" class="block text-slate-500">Making val</label>
                                <input type="number" step="0.01" :id="'making-value-' + idx" x-model.number="row.making_charge_rate" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'wastage-' + idx" class="block text-slate-500">Wastage %</label>
                                <input type="number" step="0.1" :id="'wastage-' + idx" x-model.number="row.wastage_pct" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'stone-charge-' + idx" class="block text-slate-500">Stone ₹</label>
                                <input type="number" step="1" :id="'stone-charge-' + idx" x-model.number="row.stone_charge" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'diamond-' + idx" class="block text-slate-500">Diamond ₹</label>
                                <input type="number" step="1" :id="'diamond-' + idx" x-model.number="row.diamond_charge" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'hallmark-' + idx" class="block text-slate-500">Hallmark ₹</label>
                                <input type="number" step="1" :id="'hallmark-' + idx" x-model.number="row.hallmark_charge" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div>
                                <label :for="'discount-' + idx" class="block text-slate-500">Discount ₹</label>
                                <input type="number" step="1" :id="'discount-' + idx" x-model.number="row.discount" class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
                            </div>
                            <div class="flex flex-col justify-end">
                                <div class="text-xs text-slate-500">Line total (incl. GST)</div>
                                <div class="font-medium text-amber-700 text-sm">₹<span x-text="calcItem(row).line_total.toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            <div x-show="cart.length === 0" class="py-10 text-center text-sm text-slate-500">
                Scan a barcode or click any jewellery piece above to start billing.
            </div>
        </div>
    </div>

    <!-- Right Column: Customer, Adjustments, Payment & Checkout -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4 h-fit">
        <h2 class="text-base font-medium text-slate-800 border-b border-slate-100 pb-2">Checkout & settlement</h2>

        <form action="{{ route('pos.store') }}" method="POST" @submit="prepareSubmit($event)">
            @csrf
            <input type="hidden" name="branch_id" :value="branchId">

            <div class="space-y-3 text-sm">
                <x-field name="customer_id" label="Customer" type="select" x-model="customerId" @change="oldGoldPurchaseId=''; advanceCustomOrderId=''; goldSchemeId=''; oldGoldDeduction=0; advanceAdjusted=0; schemeAdjusted=0">
                    <option value="">Walk-in customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }}), {{ strtoupper($c->group_tier) }}</option>
                    @endforeach
                </x-field>

                <div class="grid grid-cols-2 gap-2">
                    <x-field name="salesperson_id" label="Salesperson" type="select">
                        @foreach($salespersons as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="invoice_type" label="Bill type" type="select">
                        <option value="sale">Tax invoice (sale)</option>
                        <option value="credit">Credit sale</option>
                        <option value="estimate">Estimate / quotation</option>
                    </x-field>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <x-field name="gst_type" label="GST mode" type="select" x-model="gstType">
                        <option value="intra">Intra-state (CGST + SGST)</option>
                        <option value="inter">Inter-state (IGST)</option>
                    </x-field>
                    <x-field name="discount_amount" label="Invoice discount (₹)" type="number" step="1" x-model.number="discountAmount" />
                </div>

                <div class="space-y-3">
                    <div class="space-y-1">
                        <label for="old_gold_purchase_id" class="block text-xs font-medium text-slate-700">Old-gold purchase to redeem</label>
                        <select id="old_gold_purchase_id" name="old_gold_purchase_id" x-model="oldGoldPurchaseId" @change="oldGoldDeduction = 0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white placeholder:text-slate-500 focus:ring-2 focus:ring-amber-700 focus:outline-none">
                            <option value="">None</option>
                            <template x-for="opt in currentAdjustments('oldGold')" :key="opt.id"><option :value="opt.id" x-text="opt.label"></option></template>
                        </select>
                        <x-field name="old_gold_deduction" label="Old gold ₹" type="number" step="1" x-model.number="oldGoldDeduction" x-bind:max="selectedAvailable('oldGold', oldGoldPurchaseId)" x-bind:disabled="!oldGoldPurchaseId" />
                    </div>

                    <div class="space-y-1">
                        <label for="advance_custom_order_id" class="block text-xs font-medium text-slate-700">Advance booking to redeem</label>
                        <select id="advance_custom_order_id" name="advance_custom_order_id" x-model="advanceCustomOrderId" @change="advanceAdjusted = 0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white placeholder:text-slate-500 focus:ring-2 focus:ring-amber-700 focus:outline-none">
                            <option value="">None</option>
                            <template x-for="opt in currentAdjustments('advances')" :key="opt.id"><option :value="opt.id" x-text="opt.label"></option></template>
                        </select>
                        <x-field name="advance_adjusted" label="Advance ₹" type="number" step="1" x-model.number="advanceAdjusted" x-bind:max="selectedAvailable('advances', advanceCustomOrderId)" x-bind:disabled="!advanceCustomOrderId" />
                    </div>

                    <div class="space-y-1">
                        <label for="gold_scheme_id" class="block text-xs font-medium text-slate-700">Gold scheme to redeem</label>
                        <select id="gold_scheme_id" name="gold_scheme_id" x-model="goldSchemeId" @change="schemeAdjusted = 0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white placeholder:text-slate-500 focus:ring-2 focus:ring-amber-700 focus:outline-none">
                            <option value="">None</option>
                            <template x-for="opt in currentAdjustments('schemes')" :key="opt.id"><option :value="opt.id" x-text="opt.label"></option></template>
                        </select>
                        <x-field name="scheme_adjusted" label="Scheme ₹" type="number" step="1" x-model.number="schemeAdjusted" x-bind:max="selectedAvailable('schemes', goldSchemeId)" x-bind:disabled="!goldSchemeId" />
                    </div>
                </div>

                <!-- Summary Box -->
                <div class="bg-slate-900 text-slate-100 rounded-xl p-5 space-y-2 text-xs">
                    <div class="flex justify-between"><span>Taxable subtotal</span><span>₹<span x-text="totals().subtotal.toFixed(2)"></span></span></div>
                    <div class="flex justify-between text-slate-300"><span>Making charges</span><span>₹<span x-text="totals().makingTotal.toFixed(2)"></span></span></div>
                    <div class="flex justify-between text-slate-300" x-show="gstType === 'intra'"><span>CGST (1.5%) + SGST (1.5%)</span><span>₹<span x-text="totals().gstTotal.toFixed(2)"></span></span></div>
                    <div class="flex justify-between text-slate-300" x-show="gstType === 'inter'"><span>IGST (3%)</span><span>₹<span x-text="totals().gstTotal.toFixed(2)"></span></span></div>
                    <div class="flex justify-between text-amber-300" x-show="oldGoldDeduction > 0"><span>Old gold adjusted</span><span>- ₹<span x-text="oldGoldDeduction.toFixed(2)"></span></span></div>
                    <div class="flex justify-between text-base font-medium text-amber-400 border-t border-slate-700 pt-2 mt-2">
                        <span>Net payable</span>
                        <span>₹<span x-text="totals().grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <x-field name="payment_method" label="Payment mode" type="select">
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bank_transfer">Bank transfer</option>
                    </x-field>
                    <x-field name="paid_amount" label="Paid amount (₹)" type="number" step="0.01" x-model.number="paidAmount" />
                </div>

                <x-field name="payment_reference" label="Payment reference" placeholder="UPI, card or UTR" />

                <!-- Hidden serialized items -->
                <div id="pos-hidden-items"></div>

                <button type="submit" :disabled="cart.length === 0 || submitting" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed text-white font-medium py-3 rounded-lg text-sm transition-colors">
                    Generate invoice & print
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function jewelleryPos() {
    return {
        catalog: @json($availableItems),
        branchId: '{{ $branchId }}',
        search: '',
        cart: [],
        customerId: '',
        gstType: 'intra',
        discountAmount: 0,
        oldGoldDeduction: 0,
        advanceAdjusted: 0,
        schemeAdjusted: 0,
        adjustments: @json($adjustmentCatalog),
        oldGoldPurchaseId: '',
        advanceCustomOrderId: '',
        goldSchemeId: '',

        currentAdjustments(kind) {
            return (this.adjustments[this.customerId] || {})[kind] || [];
        },

        selectedAvailable(kind, id) {
            const opt = this.currentAdjustments(kind).find(o => String(o.id) === String(id));
            return opt ? opt.available : 0;
        },
        paidAmount: 0,
        submitting: false,

        filteredCatalog() {
            const q = this.search.toLowerCase().trim();
            if (!q) return this.catalog.slice(0, 12);
            return this.catalog.filter(i =>
                i.name.toLowerCase().includes(q) ||
                i.item_code.toLowerCase().includes(q) ||
                i.barcode.toLowerCase().includes(q) ||
                (i.huid && i.huid.toLowerCase().includes(q))
            );
        },

        addFirstMatch() {
            const list = this.filteredCatalog();
            if (list.length > 0) {
                this.addItem(list[0]);
                this.search = '';
            }
        },

        addItem(item) {
            if (this.cart.some(c => c.inventory_item_id === item.id)) return;
            this.cart.push({
                inventory_item_id: item.id,
                product_name: item.name,
                metal_type: item.metal_type,
                purity: item.purity,
                gross_weight: item.gross_weight,
                stone_weight: item.stone_weight,
                net_weight: item.net_weight,
                metal_rate: item.metal_rate,
                original_metal_rate: item.metal_rate,
                rate_effective_at: item.rate_effective_at || '',
                making_charge_type: item.making_charge_type,
                making_charge_rate: item.making_charge_rate,
                wastage_pct: item.wastage_pct,
                stone_charge: item.stone_charge,
                diamond_charge: item.diamond_charge,
                hallmark_charge: item.hallmark_charge,
                other_charge: item.other_charge,
                discount: 0,
                gst_rate: item.gst_rate
            });
            this.syncPaid();
        },

        addCustomItem() {
            this.cart.push({
                inventory_item_id: null,
                product_name: 'Custom 22K Gold Jewellery',
                metal_type: 'Gold',
                purity: '22K',
                gross_weight: 10,
                stone_weight: 0,
                net_weight: 10,
                metal_rate: {{ $default22kRate }},
                original_metal_rate: {{ $default22kRate }},
                rate_effective_at: @json($default22kEffectiveAt),
                making_charge_type: 'per_gram',
                making_charge_rate: 600,
                wastage_pct: 0,
                stone_charge: 0,
                diamond_charge: 0,
                hallmark_charge: 45,
                other_charge: 0,
                discount: 0,
                gst_rate: 3
            });
            this.syncPaid();
        },

        calcItem(r) {
            const metalVal = r.net_weight * r.metal_rate;
            const wastageVal = (r.net_weight * (r.wastage_pct / 100)) * r.metal_rate;
            let making = 0;
            if (r.making_charge_type === 'percentage') making = metalVal * (r.making_charge_rate / 100);
            else if (r.making_charge_type === 'fixed') making = r.making_charge_rate;
            else making = r.net_weight * r.making_charge_rate;

            const taxable = Math.max(0, metalVal + wastageVal + making + r.stone_charge + r.diamond_charge + r.hallmark_charge + r.other_charge - r.discount);
            const gst = taxable * (r.gst_rate / 100);
            return { making, taxable, gst, line_total: +(taxable + gst).toFixed(2) };
        },

        totals() {
            let subtotal = 0, makingTotal = 0, gstTotal = 0;
            this.cart.forEach(r => {
                const c = this.calcItem(r);
                subtotal += c.taxable;
                makingTotal += c.making;
                gstTotal += c.gst;
            });
            const netTaxable = Math.max(0, subtotal - this.discountAmount);
            if (subtotal > 0 && this.discountAmount > 0) {
                gstTotal = gstTotal * (netTaxable / subtotal);
            }
            const gross = Math.round(netTaxable + gstTotal);
            const grandTotal = Math.max(0, gross - this.oldGoldDeduction - this.advanceAdjusted - this.schemeAdjusted);
            return { subtotal: netTaxable, makingTotal, gstTotal, grandTotal };
        },

        syncPaid() {
            this.paidAmount = this.totals().grandTotal;
        },

        prepareSubmit() {
            this.submitting = true;
            const container = document.getElementById('pos-hidden-items');
            container.innerHTML = '';
            this.cart.forEach((item, idx) => {
                Object.entries(item).forEach(([k, v]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${idx}][${k}]`;
                    input.value = v ?? '';
                    container.appendChild(input);
                });
            });
        }
    };
}
</script>
@endpush
