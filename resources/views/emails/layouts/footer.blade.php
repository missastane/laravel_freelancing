
@php
    $locale = $locale ?? app()->getLocale();

    $footerText = $locale === 'fa'
        ? 'این ایمیل از طرف Karinja برای شما ارسال شده است.'
        : 'This email was sent to you by Karinja.';

    $copyrightText = $locale === 'fa'
        ? 'تمامی حقوق محفوظ است.'
        : 'All rights reserved.';
@endphp

<tr>
    <td align="center"
        style="background-color:#f9fafb;
               padding:24px 20px;
               border-top:1px solid #e5e7eb;">

        <p style="margin:0 0 8px;
                  color:#6b7280;
                  font-family:Arial,Tahoma,sans-serif;
                  font-size:12px;
                  line-height:1.8;">

            {{ $footerText }}

        </p>

        <p style="margin:0;
                  color:#9ca3af;
                  font-family:Arial,Tahoma,sans-serif;
                  font-size:11px;
                  line-height:1.8;">

            © {{ date('Y') }} Karinja. {{ $copyrightText }}

        </p>

    </td>
</tr>
