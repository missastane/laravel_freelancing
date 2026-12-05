
@extends('emails.layouts.app')

@php
    $locale = $locale ?? app()->getLocale();

    $translation = fn ($key, $replace = []) =>
        __('emails.security.new_login.' . $key, $replace, $locale);
@endphp

@section('title', $translation('title'))

@section('preheader')
    {{ $translation('description') }}
@endsection

@section('content')
    <h2 class="email-title">
        {{ $translation('title') }}
    </h2>

    <p class="email-text">
        {{ $translation('greeting', ['name' => $name]) }}
    </p>

    <p class="email-text">
        {{ $translation('description') }}
    </p>

    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        class="details-box"
        dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}"
    >
        <tr>
            <td class="detail-label" width="38%">
                {{ $translation('date') }}
            </td>
            <td class="detail-value">
                {{ $logged_in_at }}
            </td>
        </tr>

        <tr>
            <td class="detail-label">
                {{ $translation('ip_address') }}
            </td>
            <td class="detail-value" dir="ltr">
                {{ $ip_address ?: $translation('unknown') }}
            </td>
        </tr>

        <tr>
            <td class="detail-label">
                {{ $translation('device') }}
            </td>
            <td class="detail-value" dir="ltr">
                {{ $device ?: $translation('unknown') }}
            </td>
        </tr>

        <tr>
            <td class="detail-label">
                {{ $translation('client_type') }}
            </td>
            <td class="detail-value">
                {{ $translation('clients.' . $client_type) }}
            </td>
        </tr>
    </table>

    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        class="warning-box"
        style="margin-top:25px;"
    >
        <tr>
            <td>
                <p style="color:#7c2d12;font-size:14px;line-height:1.9;margin:0;">
                    {{ $translation('warning') }}
                </p>
            </td>
        </tr>
    </table>

    <p class="muted-text" style="margin-top:25px;">
        {{ $translation('closing') }}
    </p>
@endsection
