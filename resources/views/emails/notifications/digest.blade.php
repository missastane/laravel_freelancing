
@extends('emails.layouts.app')

@php
    $locale = $locale ?? ($user->locale ?: app()->getLocale());
    $isRtl = $locale === 'fa';

    $translation = fn ($key, $replace = []) =>
        __('emails.notifications.digest.' . $key, $replace, $locale);
@endphp

@section('title', $translation('title'))

@section('preheader')
    {{ $translation('preheader', ['count' => $items->count()]) }}
@endsection

@section('content')

    <h2 class="email-title">
        {{ $translation('title') }}
    </h2>

    <p class="email-text">
        {{ $translation('greeting', ['name' => $user->name]) }}
    </p>

    <p class="email-text">
        {{ $translation('intro', ['count' => $items->count()]) }}
    </p>

    @foreach ($items as $item)
        <table role="presentation" width="100%"
               style="margin-top:20px;background-color:#f7f8fa;
                      border:1px solid #e5e7eb;border-radius:8px;">

            <tr>
                <td style="padding:20px;">

                    <h3 style="margin:0 0 12px;color:#172554;
                               font-size:16px;line-height:1.7;">
                        {{ $item->subject }}
                    </h3>

                    <p class="email-text" style="margin-bottom:0;">
                        {{ $item->message }}
                    </p>

                    @if ($item->action_url)
                        <p style="margin:20px 0 0;">
                            <a href="{{ $item->action_url }}"
                               target="_blank"
                               class="email-button">
                                {{ $translation('view_details') }}
                            </a>
                        </p>
                    @endif

                </td>
            </tr>

        </table>
    @endforeach

    <p class="muted-text" style="margin-top:25px;">
        {{ $translation('closing') }}
    </p>

@endsection
