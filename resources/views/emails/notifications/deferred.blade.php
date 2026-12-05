
@extends('emails.layouts.app')

@php
    $locale = $userLocale ?? ($user->locale ?: app()->getLocale());

    $translation = fn ($key, $replace = []) =>
        __('emails.notifications.deferred.' . $key, $replace, $locale);
@endphp

@section('title', $translation('title'))

@section('preheader')
    {{ $translation('preheader') }}
@endsection

@section('content')

    <h2 class="email-title">
        {{ $translation('title') }}
    </h2>

    <p class="email-text">
        {{ $translation('greeting', ['name' => $user->name]) }}
    </p>

    @foreach ($lines as $line)
        <p class="email-text">
            {{ $line }}
        </p>
    @endforeach

    <p class="muted-text" style="margin-top:25px;">
        {{ $translation('closing') }}
    </p>

@endsection
