
<!DOCTYPE html>
<html lang="{{ $locale ?? app()->getLocale() }}"
      dir="{{ ($locale ?? app()->getLocale()) === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    @include('emails.layouts.styles')

    <title>@yield('title', 'Karinja')</title>

    @yield('head')
</head>

<body style="margin:0;padding:0;background-color:#f4f5f7;">

    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">
        @yield('preheader')
    </div>

    <table role="presentation" width="100%" cellpadding="0"
           cellspacing="0" border="0" bgcolor="#f4f5f7">
        <tr>
            <td align="center" style="padding:30px 12px;">

                <table role="presentation" width="600"
                       cellpadding="0" cellspacing="0" border="0"
                       class="email-container">

                    @include('emails.layouts.header')

                    <tr>
                        <td class="content"
                            dir="{{ ($locale ?? app()->getLocale()) === 'fa' ? 'rtl' : 'ltr' }}"
                            style="text-align:{{ ($locale ?? app()->getLocale()) === 'fa' ? 'right' : 'left' }};">

                            @yield('content')

                        </td>
                    </tr>

                    @include('emails.layouts.footer')

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
