
@extends('emails.layouts.app')

@php
    $locale = $locale ?? app()->getLocale();

    $translation = fn ($key, $replace = []) =>
        __('emails.security.two_factor_login_attempts_exceeded.' . $key, $replace, $locale);
@endphp

@section('title', $translation('title'))

@section('preheader')
    {{ $translation('preheader') }}
@endsection

@section('content')
    <h2 class="email-title" style="color:#b45309;">
        {{ $translation('title') }}
    </h2>

    <p class="email-text" style="color:#111827;font-size:15px;">
        {{ $translation('greeting', [
            'name' => $details['name'] ?? '',
        ]) }}
    </p>

    <p class="email-text">
        {{ $translation('body') }}
    </p>

    <h3 class="email-subtitle">
        {{ $translation('details_title') }}
    </h3>

    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        class="details-box"
        dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}"
    >
        @if (!empty($details['attempted_at']))
            <tr>
                <td class="detail-label" width="38%">
                    {{ $translation('attempted_at') }}
                </td>
                <td class="detail-value">
                    {{ $details['attempted_at'] }}
                </td>
            </tr>
        @endif

        @if (!empty($details['ip_address']))
            <tr>
                <td class="detail-label">
                    {{ $translation('ip_address') }}
                </td>
                <td class="detail-value" dir="ltr">
                    {{ $details['ip_address'] }}
                </td>
            </tr>
        @endif

        @if (!empty($details['device']))
            <tr>
                <td class="detail-label">
                    {{ $translation('device') }}
                </td>
                <td class="detail-value" dir="ltr">
                    {{ $details['device'] }}
                </td>
            </tr>
        @endif

        @if (!empty($details['client_type']))
            <tr>
                <td class="detail-label">
                    {{ $translation('client_type') }}
                </td>
                <td class="detail-value">
                    {{ $details['client_type'] === 'mobile'
                        ? $translation('client_mobile')
                        : $translation('client_web') }}
                </td>
            </tr>
        @endif
    </table>

    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        class="warning-box"
        style="margin-top:30px;"
    >
        <tr>
            <td>
                <h3 style="color:#9a3412;font-size:15px;margin:0 0 12px;">
                    {{ $translation('warning_title') }}
                </h3>

                <p style="color:#7c2d12;font-size:14px;line-height:1.9;margin:0;">
                    {{ $translation('warning_body') }}
                </p>
            </td>
        </tr>
    </table>

    <p class="muted-text" style="margin-top:25px;">
        {{ $translation('closing') }}
    </p>
@endsection
