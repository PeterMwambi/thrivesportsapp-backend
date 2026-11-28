<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">

    <title>@yield('title', 'Thrive Sports Kenya')</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #F7F8F9;
            font-family: Arial, Helvetica, sans-serif;
            color: #0D0D0D;
            -webkit-font-smoothing: antialiased;
        }

        table {
            border-spacing: 0;
            border-collapse: separate;
        }

        .email-wrapper {
            width: 100%;
            background-color: #F7F8F9;
            padding: 64px 24px;
        }

        .email-container {
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
        }

        .brand-header {
            background-color: #14532D;
            background-image: linear-gradient(120deg,
                    #14532D 0%,
                    #166534 50%,
                    #15803D 100%);
            border-radius: 18px;
            padding: 34px 24px;
            text-align: center;
        }

        .brand-name {
            margin: 0;
            color: #FFFFFF;
            font-size: 25px;
            line-height: 1.4;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .email-card {
            margin-top: 24px;
            width: 100%;
            background-color: #FFFFFF;
            border: 1px solid #E7E7E7;
            border-radius: 20px;
        }

        .email-card-content {
            padding: 44px 32px;
        }

        .email-title {
            margin: 0 0 16px;
            color: #0D0D0D;
            font-size: 23px;
            line-height: 1.4;
            font-weight: 700;
            text-align: center;
        }

        .email-text {
            margin: 0 0 22px;
            color: #696969;
            font-size: 14px;
            line-height: 1.8;
        }

        .email-button {
            display: block;
            background-color: #166534;
            border-radius: 12px;
            color: #FFFFFF !important;
            font-size: 15px;
            font-weight: 600;
            line-height: 22px;
            text-align: center;
            text-decoration: none;
            padding: 17px 20px;
        }

        .email-link {
            color: #166534;
            word-break: break-all;
        }

        .email-note {
            margin: 26px 0 0;
            padding: 17px 18px;
            background-color: #F7F8F9;
            border: 1px solid #E7E7E7;
            border-radius: 12px;
            color: #696969;
            font-size: 12px;
            line-height: 1.75;
        }

        .email-footer {
            padding: 28px 16px 0;
            text-align: center;
            color: #696969;
            font-size: 12px;
            line-height: 1.8;
        }

        .email-footer strong {
            color: #166534;
        }

        @media only screen and (max-width: 480px) {
            .email-wrapper {
                padding: 36px 16px;
            }

            .brand-header {
                padding: 28px 20px;
                border-radius: 16px;
            }

            .brand-name {
                font-size: 22px;
            }

            .email-card {
                margin-top: 18px;
                border-radius: 17px;
            }

            .email-card-content {
                padding: 34px 22px;
            }

            .email-footer {
                padding-top: 24px;
            }
        }
    </style>
</head>

<body>
    <table role="presentation" width="100%" class="email-wrapper">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" class="email-container">

                    {{-- Brand header --}}
                    <tr>
                        <td class="brand-header">
                            <h1 class="brand-name">
                                Thrive Sports Kenya
                            </h1>
                        </td>
                    </tr>

                    {{-- Email content --}}
                    <tr>
                        <td>
                            <table role="presentation" width="100%" class="email-card">
                                <tr>
                                    <td class="email-card-content">
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="email-footer">
                            <p style="margin: 0 0 8px;">
                                <strong>Thrive Sports Kenya</strong>
                            </p>

                            <p style="margin: 0;">
                                Empowering sports. Building futures.
                            </p>

                            <p style="margin: 14px 0 0;">
                                &copy; {{ date('Y') }}
                                Thrive Sports Kenya. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>

</html>
