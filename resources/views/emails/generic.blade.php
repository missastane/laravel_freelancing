
@extends('emails.layouts.app')

@php
    $locale = $locale ?? app()->getLocale();
@endphp

@section('title', strip_tags($details['title'] ?? config('app.name')))

@section('preheader')
    {{ strip_tags($details['body'] ?? '') }}
@endsection

@section('content')
    @if (!empty($details['title']))
        <h2 class="email-title">
            {!! $details['title'] !!}
        </h2>
    @endif

    @if (!empty($details['body']))
        <div class="email-text">
            {!! $details['body'] !!}
        </div>
    @endif
@endsection
