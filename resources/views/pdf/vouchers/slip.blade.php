<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Voucher {{ $voucher->voucher_number }}
    </title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #6b7280;
            --background: #eef1f5;
            --border: #111;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            background: var(--background);
            color: #111;
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.25;
        }

        .preview-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid #d1d5db;
        }

        .toolbar-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 120px;
            border: 0;
            border-radius: 7px;
            padding: 9px 16px;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .download-button {
            background: var(--primary);
        }

        .download-button:hover {
            background: var(--primary-dark);
        }

        .download-button:disabled {
            cursor: not-allowed;
            opacity: 0.65;
        }

        .close-button {
            background: var(--secondary);
        }

        .close-button:hover {
            background: #4b5563;
        }

        .preview-message {
            color: #4b5563;
            font-size: 12px;
        }

        .center {
            text-align: center;
        }

        .logo {
            display: block;
            width: 35mm;
            max-width: 100%;
            max-height: 13mm;
            margin: 0 auto 2px;
            object-fit: contain;
        }

        .subtitle {
            margin-top: 1px;
            font-size: 9.8px;
            line-height: 1.3;
            text-align: center;
        }

        .voucher-title {
            margin: 4mm 0 3mm;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table {
            margin-bottom: 2mm;
            table-layout: fixed;
        }

        .info-table td {
            padding: 1mm;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .right {
            text-align: right;
        }

        .particulars-table {
            table-layout: fixed;
        }

        .particulars-table th {
            padding: 1mm 2mm;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            font-size: 9px;
            font-weight: 400;
        }

        .particulars-table th:first-child {
            text-align: center;
        }

        .particulars-table th:last-child {
            width: 24%;
            border-left: 1px solid var(--border);
            text-align: center;
        }

        .particulars-table td {
            height: 74mm;
            padding: 2mm;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .particulars-cell {
            width: 76%;
        }

        .account-label,
        .detail-label {
            font-weight: 700;
        }

        .account-name,
        .detail-value {
            margin-top: 1.5mm;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .details {
            margin-top: 34mm;
        }

        .detail-row {
            margin-top: 1mm;
        }

        .detail-row:first-child {
            margin-top: 0;
        }

        .amount-cell {
            position: relative;
            border-left: 1px solid var(--border);
        }

        .amount-value {
            text-align: right;
            font-weight: 700;
        }

        .amount-total {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            padding: 1mm;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            text-align: right;
            font-weight: 700;
        }

        .footer {
            width: 100%;
            margin-top: 14mm;
            table-layout: fixed;
        }

        .footer td {
            padding: 0 1mm;
            vertical-align: bottom;
            border: 0;
            font-size: 8px;
        }

        .signature {
            width: 50%;
        }

        .signature:last-child {
            text-align: right;
        }

        .receipt-wrapper {
            padding: 18px;
        }

        .receipt-page {
            width: 105mm;
            min-height: 148mm;
            margin: 0 auto;
            padding: 4mm;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 5px 22px rgba(0, 0, 0, 0.15);
        }

        .pdf-export-mode {
            margin: 0 !important;
            box-shadow: none !important;
        }

        @media (max-width: 600px) {
            .preview-toolbar {
                flex-wrap: wrap;
            }

            .preview-message {
                width: 100%;
                text-align: center;
            }

            .receipt-wrapper {
                padding: 10px;
            }
        }
    </style>
</head>

<body>
    @php
        $numberFormatter = \NumberFormatter::create(
            'en_IN',
            \NumberFormatter::SPELLOUT
        );

        $amountInWords = $voucher->amount_in_words ?: ucfirst(
            $numberFormatter->format((float) $voucher->amount)
        );

        $typeLabel = match ($voucher->voucher_type) {
            'Payment' => 'Payment Voucher',
            'Receipt' => 'Receipt Voucher',
            'Contra' => 'Contra Voucher',
            'Journal' => 'Journal Voucher',
            default => 'Payment Voucher',
        };

        $logoUrl = asset(
            'assets/images/pratibha-pratiksha-logo-text.png'
        );

        $fileName = 'Voucher-' .
            ($voucher->voucher_number) .
            '.pdf';
    @endphp

    <div class="preview-toolbar">
        <button type="button" id="downloadPdfButton" class="toolbar-button download-button"
            onclick="downloadVoucherPdf()">
            Save PDF
        </button>

        <button type="button" class="toolbar-button close-button" onclick="window.close()">
            Close
        </button>

        <span id="downloadStatus" class="preview-message">
            The voucher slip will be downloaded in A6 size.
        </span>
    </div>

    <div class="receipt-wrapper">
        <div class="receipt-page" id="voucherPdf">
            <div class="center">
                <img src="{{ $logoUrl }}" class="logo" alt="Pratibha Pratiksha" crossorigin="anonymous">

                <div class="subtitle">
                    श्री चंद्रप्रभ दिगंबर जैन मंदिर 11-12, उदयनगर बिचौली मर्दाना रोड,<br>
                        फीनिक्स अस्पताल के पीछे इंदौर-452016 म.प्र.
                </div>
            </div>

            <div class="voucher-title">
                {{ $typeLabel }}
            </div>

            <table class="info-table">
                <tr>
                    <td>
                        No. :
                        {{ $voucher->voucher_number }}
                    </td>
                    <td class="right">
                        Dated :
                        {{ optional($voucher->date)->format('d-M-y') }}
                    </td>
                </tr>
            </table>

            <table class="particulars-table">
                <thead>
                    <tr>
                        <th>Particulars</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="particulars-cell">
                            <div class="account-label">Account :</div>
                            <div class="account-name">
                                {{ $voucher->account ?: '-' }}
                            </div>

                            <div class="details">
                                <div class="detail-row">
                                    <div class="detail-label">Through :</div>
                                    <div class="detail-value">
                                        {{ $voucher->through ?: '-' }}
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">On Account of :</div>
                                    <div class="detail-value">
                                        {{ $voucher->on_account_of ?: '-' }}
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Amount (in words) :</div>
                                    <div class="detail-value">
                                        {{ $voucher->amount_in_words ?: 'INR ' . $amountInWords . ' Only' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="amount-cell">
                            <div class="amount-value">
                                {{ number_format((float) $voucher->amount, 2) }}
                            </div>
                            <div class="amount-total">
                                ₹ {{ number_format((float) $voucher->amount, 2) }}
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <table class="footer">
                <tr>
                    <td class="signature">
                        Receiver's Signature
                        @if ($voucher->receiver_signature)
                            <br>{{ $voucher->receiver_signature }}
                        @endif
                    </td>

                    <td class="signature">
                        Authorised Signatory
                        @if ($voucher->authorised_signatory)
                            <br>{{ $voucher->authorised_signatory }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <script src="{{ asset('assets/js/html2pdf.bundle.min.js') }}"></script>

    <script>
        const pdfFileName = @json($fileName);

        async function waitForImages(element) {
            const images = Array.from(element.querySelectorAll("img"));

            await Promise.all(
                images.map((image) => {
                    if (image.complete) {
                        return Promise.resolve();
                    }

                    return new Promise((resolve) => {
                        image.addEventListener("load", resolve, {
                            once: true,
                        });

                        image.addEventListener("error", resolve, {
                            once: true,
                        });
                    });
                }),
            );
        }

        async function downloadVoucherPdf() {
            const button = document.getElementById(
                "downloadPdfButton",
            );

            const status = document.getElementById(
                "downloadStatus",
            );

            const voucher = document.getElementById(
                "voucherPdf",
            );

            if (typeof html2pdf !== "function") {
                console.error(
                    "html2pdf library is not available.",
                );

                alert(
                    "PDF library could not be loaded. Please refresh and try again.",
                );

                return;
            }

            button.disabled = true;
            button.textContent = "Preparing PDF...";
            status.textContent =
                "Loading voucher content and image...";

            try {
                if (
                    document.fonts &&
                    document.fonts.ready
                ) {
                    await document.fonts.ready;
                }

                await waitForImages(voucher);

                voucher.classList.add("pdf-export-mode");

                const options = {
                    margin: 0,

                    filename: pdfFileName,

                    image: {
                        type: "jpeg",
                        quality: 0.98,
                    },

                    html2canvas: {
                        scale: 3,
                        useCORS: true,
                        allowTaint: false,
                        backgroundColor: "#ffffff",
                        logging: false,
                        letterRendering: true,
                        scrollX: 0,
                        scrollY: 0,
                    },

                    jsPDF: {
                        unit: "mm",
                        format: "a6",
                        orientation: "portrait",
                        compress: true,
                    },

                    pagebreak: {
                        mode: [
                            "avoid-all",
                            "css",
                            "legacy",
                        ],
                    },
                };

                status.textContent =
                    "Downloading PDF...";

                await html2pdf()
                    .set(options)
                    .from(voucher)
                    .save();

                status.textContent =
                    "PDF downloaded successfully.";
            } catch (error) {
                console.error(
                    "Voucher slip PDF generation failed:",
                    error,
                );

                status.textContent =
                    "PDF download failed.";

                alert(
                    "An error occurred while generating the PDF.",
                );
            } finally {
                voucher.classList.remove(
                    "pdf-export-mode",
                );

                button.disabled = false;
                button.textContent = "Save PDF";
            }
        }

        window.addEventListener("load", function () {
            console.log(
                "html2pdf loaded:",
                typeof html2pdf,
            );
        });
    </script>
</body>

</html>
