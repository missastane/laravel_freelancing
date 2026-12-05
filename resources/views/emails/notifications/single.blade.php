
@extends('emails.layouts.app')

@php
    $locale = $locale ?? ($user->locale ?: app()->getLocale());

    $translation = fn ($key, $replace = []) =>
        __('emails.notifications.single.' . $key, $replace, $locale);
@endphp

@section('title', $translation('title'))

@section('preheader')
    {{ $item->subject }}
@endsection

@section('content')

    <h2 class="email-title">
        {{ $item->subject }}
    </h2>

    <p class="email-text">
        {{ $translation('greeting', ['name' => $user->name]) }}
    </p>

    <p class="email-text">
        {{ $item->message }}
    </p>

    @if ($item->action_url)
        <table role="presentation" cellpadding="0" cellspacing="0"
               border="0" style="margin-top:25px;">
            <tr>
                <td align="center" bgcolor="#4f46e5"
                    style="border-radius:6px;">

                    <a href="{{ $item->action_url }}"
                       target="_blank"
                       class="email-button"
                       style="display:inline-block;padding:12px 26px;
                              color:#ffffff;text-decoration:none;
                              font-size:14px;font-weight:bold;">

                        {{ $translation('view_details') }}

                    </a>

                </td>
            </tr>
        </table>
    @endif

    <p class="muted-text" style="margin-top:25px;">
        {{ $translation('closing') }}
    </p>

@endsection
