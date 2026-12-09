@extends('layouts.app')

@section('header', 'Showroom settings')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="border-b border-slate-100 pb-4 mb-5">
            <h2 class="text-base font-medium text-slate-900">Showroom identity and business profile</h2>
            <p class="text-xs text-slate-500 mt-1">Change your jewellery showroom name, branding, tax registration, and billing defaults.</p>
        </div>

        @if(auth()->user()->hasPermission('settings.write'))
<form action="{{ route('settings.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <!-- Business name and tagline -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="business_name" label="Showroom or business name" :value="$settings['business_name']" required />
                <x-field name="tagline" label="Brand tagline" :value="$settings['tagline']" :hint="'Shown at sign-in and in the sidebar. Default: ' . config('brand.tagline')" />
            </div>

            <!-- Contact and legal -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <x-field name="phone" label="Phone number" type="tel" :value="$settings['phone']" />
                <x-field name="email" label="Official email" type="email" :value="$settings['email']" />
                <x-field name="gstin" label="GSTIN" :value="$settings['gstin']" class="font-mono" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-field name="pan_number" label="PAN number" :value="$settings['pan_number']" class="font-mono" />
                <x-field name="hallmark_center" label="BIS hallmarking center" :value="$settings['hallmark_center']" />
            </div>

            <x-field name="address" label="Showroom address (printed on invoices)" type="textarea" rows="2" :value="$settings['address']" />

            <!-- Defaults and configuration -->
            <div class="border-t border-slate-100 pt-4 mt-2">
                <h3 class="text-sm font-medium text-slate-700 mb-3">POS, city market and pricing defaults</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <x-field name="default_rate_city" label="Live rate city" type="select">
                        @foreach(\App\Services\LiveMetalRateService::CITIES as $cSlug => $cName)
                            <option value="{{ $cSlug }}" {{ ($settings['default_rate_city'] ?? 'india') === $cSlug ? 'selected' : '' }}>{{ $cName }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="default_making_type" label="Default making type" type="select">
                        <option value="per_gram" {{ $settings['default_making_type'] === 'per_gram' ? 'selected' : '' }}>₹ / Gram</option>
                        <option value="percentage" {{ $settings['default_making_type'] === 'percentage' ? 'selected' : '' }}>% of Gold</option>
                        <option value="fixed" {{ $settings['default_making_type'] === 'fixed' ? 'selected' : '' }}>Fixed ₹</option>
                    </x-field>
                    <x-field name="default_making_rate" label="Default making rate" type="number" step="0.01" :value="$settings['default_making_rate']" />
                    <x-field name="default_wastage_pct" label="Default wastage %" type="number" step="0.1" :value="$settings['default_wastage_pct']" />
                    <x-field name="default_gst_rate" label="Default GST %" type="number" step="0.1" :value="$settings['default_gst_rate']" />
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium px-5 py-2 rounded-lg text-xs transition-colors">
                    <x-icon name="check" /> Save business profile and settings
                </button>
            </div>
        </form>
@endif
    </div>
</div>
@endsection
