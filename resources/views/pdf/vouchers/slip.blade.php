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
            --muted: #555;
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
            font-size: 7.8px;
            line-height: 1.3;
            text-align: center;
        }

        .voucher-title {
            margin: 4px 0 5px;
            padding: 2.5px 0;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table {
            table-layout: fixed;
            margin-bottom: 4px;
        }

        .info-table td {
            padding: 1.4px 1px;
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .label {
            width: 20%;
            font-weight: 700;
        }

        .value {
            width: 30%;
        }

        .amount-box {
            margin-top: 5px;
            table-layout: fixed;
            border: 1px solid var(--border);
        }

        .amount-box td {
            padding: 3px;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .amount-box tr:last-child td {
            border-bottom: 0;
        }

        .amount-label {
            width: 38%;
        }

        .amount-value {
            width: 62%;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: 700;
        }

        .note {
            margin-top: 5px;
            font-size: 8.5px;
            overflow-wrap: anywhere;
        }

        .footer {
            width: 100%;
            margin-top: 10px;
            table-layout: fixed;
        }

        .footer td {
            padding: 0;
            vertical-align: bottom;
            border: 0;
            font-size: 7.5px;
        }

        .footer-note {
            width: 65%;
            color: var(--muted);
            line-height: 1.25;
        }

        .signature {
            width: 35%;
            text-align: right;
            font-weight: 700;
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
        $withdrawal = $voucher->withdrawalEntry;

        $numberFormatter = \NumberFormatter::create(
            'en_IN',
            \NumberFormatter::SPELLOUT
        );

        $amountInWords = ucfirst(
            $numberFormatter->format((float) $voucher->amount)
        );

        $typeLabel = match ($voucher->voucher_type) {
            'Payment' => 'Payment Voucher',
            'Receipt' => 'Receipt Voucher',
            'Contra' => 'Contra Voucher',
            'Journal' => 'Journal Voucher',
            default => 'Payment Voucher',
        };

        $statusLabel = match ($voucher->status) {
            'draft' => 'Draft',
            'posted' => 'Posted',
            default => $voucher->status,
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
                    Shri Chandraprabh Digambar Jain Mandir 11-12,
                    Udayanagar<br>
                    Bicholi Mardana Road, Near Phoenix Hospital,
                    Indore - 452016 M.P.
                </div>
            </div>

            <div class="voucher-title">
                {{ $typeLabel }} — No. {{ $voucher->voucher_number }}
            </div>

            <table class="info-table">
                <tr>
                    <td class="label">Voucher No.</td>
                    <td class="value">
                        {{ $voucher->voucher_number }}
                    </td>

                    <td class="label">Date</td>
                    <td class="value">
                        {{ optional($voucher->date)->format('d-m-Y') }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Type</td>
                    <td class="value">
                        {{ $typeLabel }}
                    </td>

                    <td class="label">Status</td>
                    <td class="value">
                        {{ $statusLabel }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Account / Particulars</td>
                    <td class="value">
                        {{ $voucher->account ?: '-' }}
                    </td>

                    <td class="label">Through (Bank)</td>
                    <td class="value">
                        {{ $voucher->through ?: '-' }}
                    </td>
                </tr>

                <tr>
                    <td class="label">On Account Of</td>
                    <td class="value" colspan="3">
                        {{ $voucher->on_account_of ?: '-' }}
                    </td>
                </tr>
            </table>

            <table class="amount-box">
                <tr>
                    <td class="amount-label bold">Amount</td>
                    <td class="amount-value right bold">
                        ₹{{ number_format((float) $voucher->amount, 2) }}
                    </td>
                </tr>

                <tr>
                    <td class="amount-label bold">
                        Amount in Words
                    </td>

                    <td class="amount-value right">
                        {{ $amountInWords }} Rupees Only
                    </td>
                </tr>
            </table>

            @if ($voucher->description)
            <div class="note">
                <strong>Description:</strong>
                {{ $voucher->description }}
            </div>
            @endif

            @if ($withdrawal)
            <div class="note">
                <strong>Linked Withdrawal Entry:</strong>
                {{ $withdrawal->narration }}
                <br>
                <small>
                    Date: {{ optional($withdrawal->transaction_date)->format('d-m-Y') }} ·
                    Ref No: {{ $withdrawal->ref_no ?: '-' }} ·
                    Amount: ₹{{ number_format((float) $withdrawal->withdrawal_amount, 2) }}
                </small>
            </div>
            @endif

            <table class="footer">
                <tr>
                    <td class="footer-note">
                        Generated on
                        {{ now()->format('d-m-Y h:i A') }}
                        <br>
                        This is a computer-generated voucher slip.
                    </td>

                    <td class="signature" style="padding-top: 20px;">
                        Receiver's Signature<br>
                        <br>
                        {{ $voucher->receiver_signature ?: '________________' }}
                    </td>

                    <td class="signature" style="padding-top: 20px;">
                        Authorised Signatory<br>
                        <br>
                        {{ $voucher->authorised_signatory ?: '________________' }}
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
