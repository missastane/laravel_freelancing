<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('emails.security.new_login.title') }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f4f4; font-family: Tahoma, Arial, sans-serif; direction: {{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }};">

    <div style="max-width: 600px; margin: 0 auto; padding: 32px; background-color: #ffffff; border-radius: 8px;">

        <h2 style="margin-top: 0; color: #333333;">
            {{ __('emails.security.new_login.title') }}
        </h2>

        <p style="color: #555555; line-height: 1.8;">
            {{ __('emails.security.new_login.greeting', ['name' => $name]) }}
        </p>

        <p style="color: #555555; line-height: 1.8;">
            {{ __('emails.security.new_login.description') }}
        </p>

        <div style="margin: 24px 0; padding: 16px; background-color: #f8f8f8; border-radius: 6px;">

            <p style="margin: 8px 0;">
                <strong>{{ __('emails.security.new_login.date') }}:</strong>
                {{ $logged_in_at }}
            </p>

            <p style="margin: 8px 0;">
                <strong>{{ __('emails.security.new_login.ip_address') }}:</strong>
                {{ $ip_address ?: __('emails.security.new_login.unknown') }}
            </p>

            <p style="margin: 8px 0;">
                <strong>{{ __('emails.security.new_login.device') }}:</strong>
                {{ $device ?: __('emails.security.new_login.unknown') }}
            </p>

            <p style="margin: 8px 0;">
                <strong>{{ __('emails.security.new_login.client_type') }}:</strong>
                {{ __('emails.security.new_login.clients.' . $client_type) }}
            </p>

        </div>

        <p style="color: #555555; line-height: 1.8;">
            {{ __('emails.security.new_login.warning') }}
        </p>

        <p style="color: #555555; line-height: 1.8;">
            {{ __('emails.security.new_login.closing') }}
        </p>

    </div>

</body>
</html>