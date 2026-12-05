
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">

<style>
    /* Email client defaults */
    body {
        margin: 0;
        padding: 0;
        width: 100% !important;
        background-color: #f4f5f7;
        font-family: Tahoma, Arial, sans-serif;
        -webkit-text-size-adjust: 100%;
        -ms-text-size-adjust: 100%;
    }

    table {
        border-spacing: 0;
        border-collapse: collapse;
    }

    td {
        font-family: Tahoma, Arial, sans-serif;
    }

    img {
        border: 0;
        outline: none;
        text-decoration: none;
        display: block;
        max-width: 100%;
    }

    a {
        text-decoration: none;
    }

    /* Main email layout */
    .email-container {
        width: 100%;
        max-width: 600px;
        margin: 0 auto;
        background-color: #ffffff;
    }

    .content {
        background-color: #ffffff;
        padding: 40px 35px;
        color: #374151;
        font-size: 14px;
        line-height: 2;
    }

    /* Typography */
    .email-title {
        margin: 0 0 24px;
        color: #172554;
        font-size: 21px;
        font-weight: bold;
        line-height: 1.6;
    }

    .email-subtitle {
        margin: 25px 0 15px;
        color: #1f2937;
        font-size: 16px;
        font-weight: bold;
        line-height: 1.7;
    }

    .email-text {
        margin: 0 0 16px;
        color: #374151;
        font-size: 14px;
        line-height: 2;
    }

    .muted-text {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.9;
    }

    /* Content boxes */
    .details-box {
        background-color: #f7f8fa;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 20px;
    }

    .info-box {
        background-color: #eef2ff;
        border: 1px solid #c7d2fe;
        border-radius: 8px;
        padding: 20px;
    }

    .warning-box {
        background-color: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 8px;
        padding: 20px;
    }

    .detail-label {
        color: #6b7280;
        font-size: 13px;
        padding: 8px 0;
    }

    .detail-value {
        color: #111827;
        font-size: 13px;
        padding: 8px 0;
        word-break: break-word;
    }

    /* Buttons */
    .email-button {
        display: inline-block;
        padding: 12px 26px;
        background-color: #4f46e5;
        color: #ffffff !important;
        border-radius: 6px;
        font-size: 14px;
        font-weight: bold;
        text-align: center;
    }

    /* Responsive */
    @media screen and (max-width: 600px) {
        .email-container {
            width: 100% !important;
        }

        .content {
            padding: 25px 18px !important;
        }

        .email-title {
            font-size: 19px !important;
        }

        .email-button {
            display: block !important;
        }
    }
</style>
