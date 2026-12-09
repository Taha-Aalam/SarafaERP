@extends('layouts.app')

@section('header', 'Two-factor authentication')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <h3 class="text-sm font-medium text-slate-800">Your account security</h3>

        @if($user->mfa_enabled)
            <x-alert tone="success">Two-factor authentication is <strong>enabled</strong> for your account. Every password sign-in now requires a code from your authenticator app.</x-alert>

            <form action="{{ route('account.mfa.disable') }}" method="POST" class="space-y-3">
                @csrf
                <x-field name="code" label="Current verification code" required autofocus autocomplete="one-time-code" inputmode="numeric" placeholder="123456" />
                <button type="submit" class="bg-rose-700 hover:bg-rose-800 min-h-11 text-white font-medium py-2 px-4 rounded-lg text-sm">Disable two-factor authentication</button>
            </form>
        @else
            <p class="text-sm text-slate-600">Scan this QR code with your authenticator app (Google Authenticator, Microsoft Authenticator, Authy…), then enter the 6-digit code to finish enrolling. Until you confirm a code, nothing changes on your account.</p>

            <div class="flex justify-center py-2">
                <div class="w-[240px] h-[240px]">{!! $qrSvg !!}</div>
            </div>

            <p class="text-xs text-slate-500 text-center">No scanner? Enter this secret manually:
                <span class="font-mono font-medium text-slate-700">{{ $pendingSecret }}</span>
            </p>

            <form action="{{ route('account.mfa.enable') }}" method="POST" class="space-y-3">
                @csrf
                <x-field name="code" label="Verification code from your app" required autofocus autocomplete="one-time-code" inputmode="numeric" placeholder="123456" />
                <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 min-h-11 text-white font-medium py-2 rounded-lg text-sm">Enable two-factor authentication</button>
            </form>
        @endif
    </div>
</div>
@endsection
