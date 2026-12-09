@extends('layouts.app')

@section('header', 'Showroom settings')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
        <div class="border-b border-slate-100 pb-4 mb-5">
            <h2 class="text-base font-medium text-slate-900">Showroom identity & business profile</h2>
            <p class="text-xs text-slate-500 mt-1">Change your jewellery showroom name, branding, tax registration, and billing defaults.</p>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <!-- Business Name & Tagline -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Showroom / business name *</label>
                    <input type="text" name="business_name" value="{{ old('business_name', $settings['business_name']) }}" required placeholder="e.g. kalyan jewellers / shree ganesh jewels" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-medium focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Brand tagline</label>
                    <input type="text" name="tagline" value="{{ old('tagline', $settings['tagline']) }}" placeholder="e.g. pure gold & diamond craftsmanship" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
            </div>

            <!-- Contact & Legal -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Phone number</label>
                    <input type="text" name="phone" value="{{ old('phone', $settings['phone']) }}" placeholder="+91 98200 11223" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Official Email</label>
                    <input type="email" name="email" value="{{ old('email', $settings['email']) }}" placeholder="info@jewellers.com" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">GSTIN</label>
                    <input type="text" name="gstin" value="{{ old('gstin', $settings['gstin']) }}" placeholder="27AABCS1429B1Z5" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-600 mb-1">PAN number</label>
                    <input type="text" name="pan_number" value="{{ old('pan_number', $settings['pan_number']) }}" placeholder="ABCPS1234D" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">BIS hallmarking center</label>
                    <input type="text" name="hallmark_center" value="{{ old('hallmark_center', $settings['hallmark_center']) }}" placeholder="BIS assaying center" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <label class="block font-medium text-slate-600 mb-1">Showroom address (printed on invoices)</label>
                <textarea name="address" rows="2" placeholder="Street, market, city, state..." class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">{{ old('address', $settings['address']) }}</textarea>
            </div>

            <!-- Defaults & Configuration -->
            <div class="border-t border-slate-100 pt-4 mt-2">
                <h3 class="text-xs font-medium text-slate-700 mb-3">POS, city market & pricing defaults</h3>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div>
                        <label class="block font-medium text-slate-600 mb-1">Live rate city</label>
                        <select name="default_rate_city" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium">
                            @foreach(\App\Services\LiveMetalRateService::CITIES as $cSlug => $cName)
                                <option value="{{ $cSlug }}" {{ ($settings['default_rate_city'] ?? 'guwahati') === $cSlug ? 'selected' : '' }}>{{ $cName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-600 mb-1">Default Making type</label>
                        <select name="default_making_type" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                            <option value="per_gram" {{ $settings['default_making_type'] === 'per_gram' ? 'selected' : '' }}>₹ / Gram</option>
                            <option value="percentage" {{ $settings['default_making_type'] === 'percentage' ? 'selected' : '' }}>% of Gold</option>
                            <option value="fixed" {{ $settings['default_making_type'] === 'fixed' ? 'selected' : '' }}>Fixed ₹</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-600 mb-1">Default making rate</label>
                        <input type="number" step="0.01" name="default_making_rate" value="{{ old('default_making_rate', $settings['default_making_rate']) }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-600 mb-1">Default wastage %</label>
                        <input type="number" step="0.1" name="default_wastage_pct" value="{{ old('default_wastage_pct', $settings['default_wastage_pct']) }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-600 mb-1">Default GST %</label>
                        <input type="number" step="0.1" name="default_gst_rate" value="{{ old('default_gst_rate', $settings['default_gst_rate']) }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="bg-amber-700 hover:bg-amber-800 text-white font-medium px-5 py-2 rounded-lg text-xs transition-colors">
                    Save business profile & settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

