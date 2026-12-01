<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        {{ $resident->resident_code }} -
        Resident Profile
    </title>

<style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #1f2937;
            font-family: 'Noto Sans', 'Noto Sans Devanagari', DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 15mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.10);
        }

        .action-bar {
            width: 210mm;
            margin: 18px auto 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .button {
            display: inline-block;
            padding: 8px 14px;
            border: 0;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
        }

        .button-primary {
            background: #002375;
            color: #ffffff;
        }

        .button-primary:hover {
            background: #001a5a;
        }

        .button-success {
            background: #045B29;
            color: #ffffff;
        }

        .button-success:hover {
            background: #034820;
        }

        .language-toggle {
            display: flex;
            gap: 6px;
        }

        .language-btn {
            padding: 7px 12px;
            border: 1.5px solid #d1d5db;
            border-radius: 6px;
            background: #ffffff;
            color: #374151;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .language-btn.active,
        .language-btn:hover {
            border-color: #002375;
            background: #002375;
            color: #ffffff;
        }

        .language-btn.success.active,
        .language-btn.success:hover {
            border-color: #045B29;
            background: #045B29;
        }

        .header {
            display: flex;
            width: 100%;
            padding-bottom: 14px;
            border-bottom: 2px solid #002375;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .header-left {
            flex: 1;
            min-width: 0;
        }

        .header-right {
            text-align: right;
            white-space: nowrap;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            background: linear-gradient(135deg, #002375 0%, #045B29 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 20px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .organisation {
            margin: 0;
            color: #002375;
            font-size: 20px;
            font-weight: 800;
            line-height: 1.2;
        }

        .organisation-hindi {
            margin: 1px 0 0;
            color: #045B29;
            font-size: 14px;
            font-weight: 700;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .document-title {
            margin: 3px 0 0;
            color: #111827;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .document-meta {
            margin-top: 4px;
            color: #6b7280;
            font-size: 9px;
        }

        .profile-summary {
            display: flex;
            width: 100%;
            margin-top: 14px;
            padding: 12px;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: #eff6ff;
            gap: 14px;
            align-items: flex-start;
        }

        .profile-photo-cell {
            width: 80px;
            flex-shrink: 0;
        }

        .profile-details-cell {
            flex: 1;
            min-width: 0;
        }

        .profile-status-cell {
            width: 100px;
            text-align: right;
            flex-shrink: 0;
        }

        .profile-photo {
            width: 80px;
            height: 94px;
            border: 2px solid #ffffff;
            border-radius: 6px;
            object-fit: cover;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.15);
        }

        .photo-placeholder {
            width: 80px;
            height: 94px;
            border-radius: 6px;
            background: linear-gradient(135deg, #002375 0%, #045B29 100%);
            color: #ffffff;
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            line-height: 94px;
        }

        .resident-name {
            margin: 0;
            color: #111827;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.3;
        }

        .resident-name-hindi {
            margin: 3px 0 0;
            color: #045B29;
            font-size: 15px;
            font-weight: 700;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
            line-height: 1.3;
        }

        .resident-code {
            margin-top: 3px;
            color: #002375;
            font-size: 11px;
            font-weight: 700;
        }

        .summary-line {
            margin-top: 4px;
            color: #4b5563;
            font-size: 11px;
        }

        .summary-line-hindi {
            margin-top: 2px;
            color: #045B29;
            font-size: 10px;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .status {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 16px;
            background: #dcfce7;
            color: #166534;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-upcoming {
            background: #fef3c7;
            color: #92400e;
        }

        .status-inactive {
            background: #f3f4f6;
            color: #4b5563;
        }

        .status-suspended,
        .status-left {
            background: #fee2e2;
            color: #991b1b;
        }

        .section {
            margin-top: 14px;
            page-break-inside: avoid;
        }

        .section-title {
            margin: 0 0 7px;
            padding: 6px 9px;
            border-left: 3px solid #002375;
            background: #f8fafc;
            color: #111827;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .section-title-hindi {
            margin: 2px 0 0;
            color: #045B29;
            font-size: 12px;
            font-weight: 700;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .details-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .details-grid td {
            width: 50%;
            padding: 6px 8px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .details-grid.three-column td {
            width: 33.333%;
        }

        .field-label {
            display: block;
            margin-bottom: 1px;
            color: #6b7280;
            font-size: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .field-label-hindi {
            margin-top: 1px;
            color: #045B29;
            font-size: 10px;
            font-weight: 600;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .field-value {
            display: block;
            color: #111827;
            font-size: 10px;
            font-weight: 500;
            overflow-wrap: break-word;
            line-height: 1.4;
        }

        .field-value-hindi {
            display: block;
            margin-top: 1px;
            color: #045B29;
            font-size: 9.5px;
            font-weight: 500;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
            overflow-wrap: break-word;
            line-height: 1.4;
        }

        .subsection {
            margin-top: 8px;
        }

        .subsection-title {
            margin-bottom: 5px;
            color: #374151;
            font-size: 10px;
            font-weight: 700;
        }

        .subsection-title-hindi {
            margin-top: 1px;
            color: #045B29;
            font-size: 9.5px;
            font-weight: 700;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .stay-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }

        .stay-table th {
            padding: 5px 4px;
            background: #002375;
            color: #ffffff;
            text-align: left;
            font-weight: 600;
            font-size: 8px;
        }

        .stay-table th.hindi {
            background: #045B29;
        }

        .stay-table td {
            padding: 5px 4px;
            border: 1px solid #d1d5db;
            vertical-align: top;
        }

        .stay-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .amount {
            white-space: nowrap;
            text-align: right;
        }

        .empty {
            color: #9ca3af;
            font-size: 10px;
            text-align: center;
            padding: 20px;
        }

        .image-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
        }

        .image-grid td {
            width: 25%;
            text-align: center;
            vertical-align: top;
        }

        .application-image {
            width: 100%;
            max-width: 110px;
            height: 95px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            object-fit: cover;
        }

        .image-title {
            margin-top: 3px;
            color: #4b5563;
            font-size: 8px;
        }

        .image-title-hindi {
            margin-top: 1px;
            color: #045B29;
            font-size: 7.5px;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .footer {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #d1d5db;
            color: #6b7280;
            font-size: 8px;
            text-align: center;
        }

        .footer-hindi {
            margin-top: 3px;
            color: #045B29;
            font-size: 7.5px;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        .signature-grid {
            display: table;
            width: 100%;
            margin-top: 36px;
        }

        .signature-cell {
            display: table-cell;
            width: 33.333%;
            text-align: center;
            padding: 0 10px;
        }

        .signature-line {
            width: 80%;
            margin: 0 auto 4px;
            border-top: 1px solid #374151;
        }

        .signature-label {
            font-size: 9px;
            color: #374151;
        }

        .signature-label-hindi {
            margin-top: 1px;
            color: #045B29;
            font-size: 8.5px;
            font-family: 'Noto Sans Devanagari', 'Noto Sans', sans-serif;
        }

        /* Language-specific display classes */
        /* Default: English visible, Hindi hidden */
        .lang-en { display: inline; }
        .lang-hi { display: none; }

        /* Table cells need table-cell display */
        th.lang-en, td.lang-en { display: table-cell; }
        th.lang-hi, td.lang-hi { display: none; }

        /* Hindi mode: English hidden, Hindi visible */
        body.hindi .lang-en { display: none; }
        body.hindi .lang-hi { display: inline; }

        body.hindi th.lang-en, body.hindi td.lang-en { display: none; }
        body.hindi th.lang-hi, body.hindi td.lang-hi { display: table-cell; }

        /* Inline elements for hindi (non-table) */
        body.hindi .lang-en-inline { display: none; }
        body.hindi .lang-hi-inline { display: inline; }
        .lang-hi-inline { display: none; }

        @media print {
            body {
                background: #ffffff;
            }

            .action-bar {
                display: none;
            }

            .page {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 10mm;
                box-shadow: none;
            }

            @page {
                size: A4;
                margin: 8mm;
            }
        }
    </style>
</head>

<body>
    @php
        $show = static function ($value, $fallback = '—') {
            return filled($value) ? $value : $fallback;
        };

        $money = static function ($value) {
            return '₹' . number_format((float) ($value ?? 0), 2);
        };

        $formatDate = static function ($value) {
            if (!$value) {
                return '—';
            }

            try {
                return \Illuminate\Support\Carbon::parse($value)
                    ->format('d M Y');
            } catch (\Throwable $e) {
                return $value;
            }
        };

        $formatDateTime = static function ($value) {
            if (!$value) {
                return '—';
            }

            try {
                return \Illuminate\Support\Carbon::parse($value)
                    ->format('d M Y, h:i A');
            } catch (\Throwable $e) {
                return $value;
            }
        };

        /*
         * Resident is the source of truth for overlapping fields.
         * Application data below contains only application-specific fields,
         * preventing duplicate name/contact/academic/parent entries.
         */

        $photoPath = null;

        if ($resident->photo_url) {
            $cleanPhotoPath = str_replace(
                ['/storage/', 'storage/'],
                '',
                $resident->photo_url
            );

            $possiblePath = storage_path(
                'app/public/' . ltrim($cleanPhotoPath, '/')
            );

            if (file_exists($possiblePath)) {
                $photoPath = $possiblePath;
            }
        }

        $resolveApplicationImage = static function ($path) {
            if (!$path) {
                return null;
            }

            $cleanPath = str_replace(
                ['/storage/', 'storage/'],
                '',
                $path
            );

            $possiblePath = storage_path(
                'app/public/' . ltrim($cleanPath, '/')
            );

            return file_exists($possiblePath)
                ? $possiblePath
                : null;
        };

        // Hindi translation helper
        $hindiLabels = [
            'Pratibha Pratiksha' => 'प्रतिभा प्रतीक्षा',
            'Resident Information Sheet' => 'निवासी सूचना पत्र',
            'Complete personal, academic, admission and accommodation record' => 'पूर्ण व्यक्तिगत, शैक्षणिक, प्रवेश और आवास रिकॉर्ड',
            'Generated On' => 'जनरेट किया गया',
            'Personal Information' => 'व्यक्तिगत जानकारी',
            'Resident Code' => 'निवासी कोड',
            'Gender' => 'लिंग',
            'Date of Birth' => 'जन्म तिथि',
            'Blood Group' => 'रक्त समूह',
            'Resident Status' => 'निवासी स्थिति',
            'Profile Created' => 'प्रोफाइल बनाया गया',
            'Aadhaar Number' => 'आधार नंबर',
            'Contact and Address' => 'संपर्क और पता',
            'Phone' => 'फोन',
            'WhatsApp Number' => 'व्हाट्सएप नंबर',
            'Email' => 'ईमेल',
            'Pincode' => 'पिनकोड',
            'Permanent Address' => 'स्थायी पता',
            'Academic Information' => 'शैक्षणिक जानकारी',
            'Institute' => 'संस्थान',
            'Course' => 'पाठ्यक्रम',
            'Academic Year' => 'शैक्षणिक वर्ष',
            'Batch' => 'बैच',
            'Roll Number' => 'रोल नंबर',
            'Parent Information' => 'अभिभावक जानकारी',
            'Father Details' => 'पिता का विवरण',
            'Name' => 'नाम',
            'Mother Details' => 'माता का विवरण',
            'Registration and Admission Information' => 'पंजीकरण और प्रवेश जानकारी',
            'Application Number' => 'आवेदन संख्या',
            'Application Status' => 'आवेदन स्थिति',
            'Application Date' => 'आवेदन तिथि',
            'Age At Registration' => 'पंजीकरण पर आयु',
            'Course Duration' => 'पाठ्यक्रम अवधि',
            'Requested Room Type' => 'अनुरोधित कमरा प्रकार',
            'Requested Stay From' => 'अनुरोधित प्रवास से',
            'Requested Stay To' => 'अनुरोधित प्रवास तक',
            'Current Address' => 'वर्तमान पता',
            'Institution Address' => 'संस्थान का पता',
            'Health and Additional Information' => 'स्वास्थ्य और अतिरिक्त जानकारी',
            'Disease History' => 'रोग इतिहास',
            'Allergy Details' => 'एलर्जी विवरण',
            'Special Achievements' => 'विशेष उपलब्धियां',
            'Additional Guardians' => 'अतिरिक्त अभिभावक',
            'Guardian 1' => 'अभिभावक 1',
            'Guardian 1 Mobile' => 'अभिभावक 1 मोबाइल',
            'Guardian 1 Occupation' => 'अभिभावक 1 व्यवसाय',
            'Guardian 1 Address' => 'अभिभावक 1 पता',
            'Guardian 2' => 'अभिभावक 2',
            'Guardian 2 Mobile' => 'अभिभावक 2 मोबाइल',
            'Guardian 2 Occupation' => 'अभिभावक 2 व्यवसाय',
            'Guardian 2 Address' => 'अभिभावक 2 पता',
            'Vehicle Information' => 'वाहन जानकारी',
            'Driving Licence' => 'ड्राइविंग लाइसेंस',
            'Vehicle Type' => 'वाहन प्रकार',
            'Vehicle Number' => 'वाहन नंबर',
            'Registration Payment and Approval' => 'पंजीकरण भुगतान और अनुमोदन',
            'Registration Fee' => 'पंजीकरण शुल्क',
            'Payment Method' => 'भुगतान विधि',
            'Payment Status' => 'भुगतान स्थिति',
            'Paid At' => 'भुगतान तिथि',
            'Approved By' => 'अनुमोदित द्वारा',
            'Approved At' => 'अनुमोदन तिथि',
            'Administrative Remarks' => 'प्रशासनिक टिप्पणी',
            'Family and Guardian Photographs' => 'परिवार और अभिभावक तस्वीरें',
            'Father Photograph' => 'पिता की तस्वीर',
            'Mother Photograph' => 'माता की तस्वीर',
            'Family Photograph 1' => 'परिवार तस्वीर 1',
            'Family Photograph 2' => 'परिवार तस्वीर 2',
            'Guardian Photograph' => 'अभिभावक तस्वीर',
            'Stay and Accommodation History' => 'प्रवास और आवास इतिहास',
            'Accommodation' => 'आवास',
            'Check-in' => 'चेक-इन',
            'Expected Out' => 'अपेक्षित निकास',
            'Actual Out' => 'वास्तविक निकास',
            'Billing' => 'बिलिंग',
            'Rent / Rate' => 'किराया / दर',
            'Deposit' => 'जमा',
            'Status' => 'स्थिति',
            'Checked in' => 'चेक-इन किया गया',
            'Stay Notes' => 'प्रवास नोट्स',
            'Checkout Notes' => 'चेकआउट नोट्स',
            'Resident Signature' => 'निवासी हस्ताक्षर',
            'Parent / Guardian' => 'अभिभावक / संरक्षक',
            'Authorised Signatory' => 'अधिकृत हस्ताक्षरकर्ता',
            'This document is generated from the hostel management system and contains the latest available resident, registration, and accommodation information.' => 'यह दस्तावेज़ हॉस्टल प्रबंधन प्रणाली से उत्पन्न हुआ है और इसमें नवीनतम उपलब्ध निवासी, पंजीकरण और आवास जानकारी शामिल है।',
            'Male' => 'पुरुष',
            'Female' => 'महिला',
            'Other' => 'अन्य',
            'Active' => 'सक्रिय',
            'Inactive' => 'निष्क्रिय',
            'Upcoming' => 'आगामी',
            'Suspended' => 'निलंबित',
            'Left' => 'छोड़ दिया',
            'Pending' => 'लंबित',
            'Approved' => 'अनुमोदित',
            'Rejected' => 'अस्वीकृत',
            'Cancelled' => 'रद्द',
            'Yes' => 'हाँ',
            'No' => 'नहीं',
            'day' => 'दिन',
            'month' => 'महीना',
            'Floor' => 'मंजिल',
            'Room' => 'कमरा',
            'Bed' => 'बेड',
        ];

        // Helper to get Hindi translation
        $h = static function ($key) use ($hindiLabels) {
            return $hindiLabels[$key] ?? $key;
        };

        // Helper to format value with Hindi fallback
        $formatValue = static function ($value, $fallback = '—') use ($show) {
            return filled($value) ? $value : $fallback;
        };
    @endphp

    @unless($isPdf)
        <div class="action-bar">
            <div class="language-toggle">
                <button
                    type="button"
                    class="language-btn active"
                    id="lang-en"
                    onclick="switchLanguage('en')"
                >
                    English
                </button>
                <button
                    type="button"
                    class="language-btn success"
                    id="lang-hi"
                    onclick="switchLanguage('hi')"
                >
                    हिंदी
                </button>
            </div>
            <div>
                <button
                    type="button"
                    class="button button-primary"
                    onclick="printLanguage('en')"
                >
                    Print English
                </button>
                <button
                    type="button"
                    class="button button-success"
                    onclick="printLanguage('hi')"
                >
                    प्रिंट हिंदी
                </button>
            </div>
        </div>
    @endunless

    <main class="page">
        <header class="header">
            <div class="header-left">
                <div class="logo">
                    <div class="logo-text">
                        <img src="{{ asset('assets/images/pratibha-pratiksha-logo-text.png') }}" alt="Pratibha Pratiksha" style="width:150px; height:auto;">
                    </div>
                </div>
                <br>
                <p class="document-title lang-en">Resident Information Sheet</p><br>
                <p class="document-title lang-hi-inline">{{ $h('Resident Information Sheet') }}<br></p>

                <p class="document-meta lang-en">
                    Complete personal, academic, admission and
                    accommodation record
                </p>
                <p class="document-meta lang-hi-inline">
                    {{ $h('Complete personal, academic, admission and accommodation record') }}
                </p>
            </div>

            <div class="header-right">
                <strong class="lang-en">Generated On</strong>
                <strong class="lang-hi-inline">{{ $h('Generated On') }}</strong><br>
                {{ now()->format('d M Y, h:i A') }}
            </div>
        </header>

        <section class="profile-summary">
            <div class="profile-photo-cell">
                @if($photoPath)
                    <img
                        src="{{ asset('/storage/' . $resident->photo_url) }}"
                        class="profile-photo"
                        alt="Resident photograph"
                    >
                @else
                    <div class="photo-placeholder">
                        {{ strtoupper(substr($resident->first_name, 0, 1)) }}
                    </div>
                @endif
            </div>

            <div class="profile-details-cell">
                <h2 class="resident-name lang-en">
                    {{ trim(
                        $resident->first_name . ' ' .
                        $resident->last_name
                    ) }}
                </h2>
                <h2 class="resident-name lang-hi-inline">
                    {{ trim(
                        $resident->first_name_hindi . ' ' .
                        $resident->last_name_hindi
                    ) ?: trim($resident->first_name . ' ' . $resident->last_name) }}
                </h2>

                <div class="resident-code">
                    {{ $resident->resident_code }}
                </div>

                <div class="summary-line lang-en">
                    {{ $show($resident->course) }}

                    @if($resident->institute)
                        · {{ $resident->institute }}
                    @endif
                </div>
                <div class="summary-line lang-hi-inline">
                    {{ $formatValue($resident->course_hindi ?? $resident->course) }}

                    @if($resident->institute_hindi ?? $resident->institute)
                        · {{ $resident->institute_hindi ?? $resident->institute }}
                    @endif
                </div>

                <div class="summary-line lang-en">
                    {{ $show($resident->phone) }}

                    @if($resident->email)
                        · {{ $resident->email }}
                    @endif
                </div>
                <div class="summary-line lang-hi-inline">
                    {{ $show($resident->phone) }}

                    @if($resident->email)
                        · {{ $resident->email }}
                    @endif
                </div>

                @if($resident->currentStay)
                    <div class="summary-line lang-en">
                        {{ $show(
                            optional($resident->currentStay->building)->name
                        ) }}
                        · Room
                        {{ $show(
                            optional($resident->currentStay->room)
                                ->room_number
                        ) }}
                        · Bed
                        {{ $show(
                            optional($resident->currentStay->bed)
                                ->bed_number
                        ) }}
                    </div>
                    <div class="summary-line lang-hi-inline">
                        {{ $h('Building') }}:
                        {{ $show(
                            optional($resident->currentStay->building)->name_hindi
                                ?? optional($resident->currentStay->building)->name
                        ) }}
                        · {{ $h('Room') }}
                        {{ $show(
                            optional($resident->currentStay->room)
                                ->room_number
                        ) }}
                        · {{ $h('Bed') }}
                        {{ $show(
                            optional($resident->currentStay->bed)
                                ->bed_number
                        ) }}
                    </div>
                @endif
            </div>

            <div class="profile-status-cell">
                <span
                    class="status
                        status-{{ $resident->status }}"
                >
                    {{ str_replace(
                        '_',
                        ' ',
                        $resident->status
                    ) }}
                </span>
            </div>
        </section>

        {{-- Resident fields are printed only once from residents table. --}}
        <section class="section">
            <h3 class="section-title">
                <span class="lang-en">Personal Information</span>
                <span class="lang-hi-inline section-title-hindi">{{ $h('Personal Information') }}</span>
            </h3>

            <table class="details-grid three-column">
                <tr>
                    <td>
                        <span class="field-label lang-en">Resident Code</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Resident Code') }}</span>
                        <span class="field-value lang-en">
                            {{ $resident->resident_code }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $resident->resident_code }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Gender</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Gender') }}</span>
                        <span class="field-value lang-en">
                            {{ ucfirst($show($resident->gender)) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $h(ucfirst($show($resident->gender))) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Date of Birth</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Date of Birth') }}</span>
                        <span class="field-value lang-en">
                            {{ $formatDate($resident->date_of_birth) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $formatDate($resident->date_of_birth) }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td>
                        <span class="field-label lang-en">Blood Group</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Blood Group') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->blood_group) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->blood_group) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Resident Status</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Resident Status') }}</span>
                        <span class="field-value lang-en">
                            {{ ucfirst($resident->status) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $h(ucfirst($resident->status)) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Profile Created</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Profile Created') }}</span>
                        <span class="field-value lang-en">
                            {{ $formatDateTime($resident->created_at) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $formatDateTime($resident->created_at) }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>
                        <span class="field-label lang-en">Aadhaar Number</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Aadhaar Number') }}</span>
                        <span class="field-value lang-en">
                            {{ $resident->aadhar_number ?? '—' }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $resident->aadhar_number ?? '—' }}
                        </span>
                    </td>
                    <td></td>
                    <td></td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h3 class="section-title">
                <span class="lang-en">Contact and Address</span>
                <span class="lang-hi-inline section-title-hindi">{{ $h('Contact and Address') }}</span>
            </h3>

            <table class="details-grid">
                <tr>
                    <td>
                        <span class="field-label lang-en">Phone</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Phone') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->phone) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->phone) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">WhatsApp Number</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('WhatsApp Number') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->whatsapp_number) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->whatsapp_number) }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td>
                        <span class="field-label lang-en">Email</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Email') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->email) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->email) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Pincode</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Pincode') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->pincode) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->pincode) }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td colspan="2">
                        <span class="field-label lang-en">
                            Permanent Address
                        </span>
                        <span class="field-label-hindi lang-hi-inline">
                            {{ $h('Permanent Address') }}
                        </span>

                        <span class="field-value lang-en">
                            {{ collect([
                                $resident->address,
                                $resident->city,
                                $resident->state,
                                $resident->country,
                                $resident->pincode,
                            ])->filter()->implode(', ') ?: '—' }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ collect([
                                $resident->address_hindi ?? $resident->address,
                                $resident->city_hindi ?? $resident->city,
                                $resident->state_hindi ?? $resident->state,
                                $resident->country_hindi ?? $resident->country,
                                $resident->pincode,
                            ])->filter()->implode(', ') ?: '—' }}
                        </span>
                    </td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h3 class="section-title">
                <span class="lang-en">Academic Information</span>
                <span class="lang-hi-inline section-title-hindi">{{ $h('Academic Information') }}</span>
            </h3>

            <table class="details-grid">
                <tr>
                    <td>
                        <span class="field-label lang-en">Institute</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Institute') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->institute) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $formatValue($resident->institute_hindi ?? $resident->institute) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Course</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Course') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->course) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $formatValue($resident->course_hindi ?? $resident->course) }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td>
                        <span class="field-label lang-en">Academic Year</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Academic Year') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->year) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->year) }}
                        </span>
                    </td>

                    <td>
                        <span class="field-label lang-en">Batch</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Batch') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->batch) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->batch) }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td colspan="2">
                        <span class="field-label lang-en">Roll Number</span>
                        <span class="field-label-hindi lang-hi-inline">{{ $h('Roll Number') }}</span>
                        <span class="field-value lang-en">
                            {{ $show($resident->roll_number) }}
                        </span>
                        <span class="field-value lang-hi-inline">
                            {{ $show($resident->roll_number) }}
                        </span>
                    </td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h3 class="section-title">
                <span class="lang-en">Parent Information</span>
                <span class="lang-hi-inline section-title-hindi">{{ $h('Parent Information') }}</span>
            </h3>

            <div class="subsection">
                <div class="subsection-title">
                    <span class="lang-en">Father Details</span>
                    <span class="lang-hi-inline subsection-title-hindi">{{ $h('Father Details') }}</span>
                </div>

                <table class="details-grid three-column">
                    <tr>
                        <td>
                            <span class="field-label lang-en">Name</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Name') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($resident->father_name) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($resident->father_name_hindi ?? $resident->father_name) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">Phone</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Phone') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($resident->father_phone) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($resident->father_phone) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">Email</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Email') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($resident->father_email) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($resident->father_email) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="subsection">
                <div class="subsection-title">
                    <span class="lang-en">Mother Details</span>
                    <span class="lang-hi-inline subsection-title-hindi">{{ $h('Mother Details') }}</span>
                </div>

                <table class="details-grid">
                    <tr>
                        <td>
                            <span class="field-label lang-en">Name</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Name') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($resident->mother_name) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($resident->mother_name_hindi ?? $resident->mother_name) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">Phone</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Phone') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($resident->mother_phone) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($resident->mother_phone) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </section>

        @if($application)
            {{-- Only application-specific fields are printed here. --}}
            <section class="section">
                <h3 class="section-title">
                    <span class="lang-en">Registration and Admission Information</span>
                    <span class="lang-hi-inline section-title-hindi">{{ $h('Registration and Admission Information') }}</span>
                </h3>

                <table class="details-grid three-column">
                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Application Number
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Application Number') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $application->application_no }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $application->application_no }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Application Status
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Application Status') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $application->status
                                    )
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $h(ucfirst(str_replace('_', ' ', $application->status))) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Application Date
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Application Date') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $formatDate($application->created_at) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatDate($application->created_at) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Age At Registration
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Age At Registration') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->age) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->age) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Course Duration
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Course Duration') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->course_duration) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->course_duration) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Requested Room Type
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Requested Room Type') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->room_type) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->room_type) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Requested Stay From
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Requested Stay From') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $formatDate(
                                    $application->stay_duration_from
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatDate(
                                    $application->stay_duration_from
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Requested Stay To
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Requested Stay To') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $formatDate(
                                    $application->stay_duration_to
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatDate(
                                    $application->stay_duration_to
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Current Address
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Current Address') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->current_address
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->current_address_hindi ?? $application->current_address) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="3">
                            <span class="field-label lang-en">
                                Institution Address
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Institution Address') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->institution_address
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->institution_address_hindi ?? $application->institution_address) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </section>

            <section class="section">
                <h3 class="section-title">
                    <span class="lang-en">Health and Additional Information</span>
                    <span class="lang-hi-inline section-title-hindi">{{ $h('Health and Additional Information') }}</span>
                </h3>

                <table class="details-grid">
                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Disease History
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Disease History') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->disease_history
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->disease_history_hindi ?? $application->disease_history) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Allergy Details
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Allergy Details') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->allergy_details
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->allergy_details_hindi ?? $application->allergy_details) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="2">
                            <span class="field-label lang-en">
                                Special Achievements
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Special Achievements') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->special_achievements
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->special_achievements_hindi ?? $application->special_achievements) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </section>

            <section class="section">
                <h3 class="section-title">
                    <span class="lang-en">Additional Guardians</span>
                    <span class="lang-hi-inline section-title-hindi">{{ $h('Additional Guardians') }}</span>
                </h3>

                <table class="details-grid">
                    <tr>
                        <td>
                            <span class="field-label lang-en">Guardian 1</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Guardian 1') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($application->guardian1_name) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian1_name_hindi ?? $application->guardian1_name) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Guardian 1 Mobile
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 1 Mobile') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->guardian1_mobile) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->guardian1_mobile) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Guardian 1 Occupation
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 1 Occupation') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->guardian1_occupation
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian1_occupation_hindi ?? $application->guardian1_occupation) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Guardian 1 Address
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 1 Address') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->guardian1_address
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian1_address_hindi ?? $application->guardian1_address) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">Guardian 2</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Guardian 2') }}</span>
                            <span class="field-value lang-en">
                                {{ $show($application->guardian2_name) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian2_name_hindi ?? $application->guardian2_name) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Guardian 2 Mobile
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 2 Mobile') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->guardian2_mobile) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->guardian2_mobile) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Guardian 2 Occupation
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 2 Occupation') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->guardian2_occupation
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian2_occupation_hindi ?? $application->guardian2_occupation) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Guardian 2 Address
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Guardian 2 Address') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->guardian2_address
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->guardian2_address_hindi ?? $application->guardian2_address) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </section>

            <section class="section">
                <h3 class="section-title">
                    <span class="lang-en">Vehicle Information</span>
                    <span class="lang-hi-inline section-title-hindi">{{ $h('Vehicle Information') }}</span>
                </h3>

                <table class="details-grid three-column">
                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Driving Licence
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Driving Licence') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $application->has_driving_license
                                    ? 'Yes'
                                    : 'No' }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $application->has_driving_license
                                    ? $h('Yes')
                                    : $h('No') }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Vehicle Type
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Vehicle Type') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->vehicle_type) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->vehicle_type) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Vehicle Number
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Vehicle Number') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show($application->vehicle_number) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show($application->vehicle_number) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </section>

            <section class="section">
                <h3 class="section-title">
                    <span class="lang-en">Registration Payment and Approval</span>
                    <span class="lang-hi-inline section-title-hindi">{{ $h('Registration Payment and Approval') }}</span>
                </h3>

                <table class="details-grid three-column">
                    <tr>
                        <td>
                            <span class="field-label lang-en">
                                Registration Fee
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Registration Fee') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $money(
                                    $application->registration_fee
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $money(
                                    $application->registration_fee
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Payment Method
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Payment Method') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ ucfirst(
                                    $show(
                                        $application->payment_method
                                    )
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $h(ucfirst($show($application->payment_method))) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">
                                Payment Status
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Payment Status') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $show(
                                            $application->payment_status
                                        )
                                    )
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $h(ucfirst(str_replace('_', ' ', $show($application->payment_status)))) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="field-label lang-en">Paid At</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Paid At') }}</span>
                            <span class="field-value lang-en">
                                {{ $formatDateTime(
                                    $application->paid_at
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatDateTime(
                                    $application->paid_at
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">Approved By</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Approved By') }}</span>
                            <span class="field-value lang-en">
                                {{ $show(
                                    optional(
                                        $application->approvedBy
                                    )->name
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $show(
                                    optional(
                                        $application->approvedBy
                                    )->name
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="field-label lang-en">Approved At</span>
                            <span class="field-label-hindi lang-hi-inline">{{ $h('Approved At') }}</span>
                            <span class="field-value lang-en">
                                {{ $formatDateTime(
                                    $application->approved_at
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatDateTime(
                                    $application->approved_at
                                ) }}
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="3">
                            <span class="field-label lang-en">
                                Administrative Remarks
                            </span>
                            <span class="field-label-hindi lang-hi-inline">
                                {{ $h('Administrative Remarks') }}
                            </span>

                            <span class="field-value lang-en">
                                {{ $show(
                                    $application->admin_remarks
                                ) }}
                            </span>
                            <span class="field-value lang-hi-inline">
                                {{ $formatValue($application->admin_remarks_hindi ?? $application->admin_remarks) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </section>

            @php
                $applicationImages = [
                    'Father Photograph' => $application->father_photo ? '/storage/' . $application->father_photo : null,
                    
                    'Mother Photograph' => $application->mother_photo ? '/storage/' . $application->mother_photo : null,

                    'Family Photograph 1' => $application->family_photo1 ? '/storage/' . $application->family_photo1 : null,

                    'Family Photograph 2' => $application->family_photo2 ? '/storage/' . $application->family_photo2 : null,

                    'Guardian Photograph' => $application->guardian_photo ? '/storage/' . $application->guardian_photo : null,

                ];

                $applicationImages = collect(
                    $applicationImages
                )->filter();
            @endphp

            @if($applicationImages->isNotEmpty())
                <section class="section">
                    <h3 class="section-title">
                        <span class="lang-en">Family and Guardian Photographs</span>
                        <span class="lang-hi-inline section-title-hindi">{{ $h('Family and Guardian Photographs') }}</span>
                    </h3>

                    <table class="image-grid">
                        @foreach(
                            $applicationImages->chunk(4)
                            as $imageRow
                        )
                            <tr>
                                @foreach($imageRow as $title => $path)
                                    <td>
                                        <img
                                            src="{{ asset($path) }}"
                                            class="application-image"
                                            alt="{{ $title }}"
                                        >

                                        <div class="image-title lang-en">
                                            {{ $title }}
                                        </div>
                                        <div class="image-title lang-hi-inline image-title-hindi">
                                            {{ $h($title) }}
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </table>
                </section>
            @endif
        @endif

        <section class="section">
            <h3 class="section-title">
                <span class="lang-en">Stay and Accommodation History</span>
                <span class="lang-hi-inline section-title-hindi">{{ $h('Stay and Accommodation History') }}</span>
            </h3>

            @if($stays->isNotEmpty())
                <table class="stay-table">
                    <thead>
                        <tr>
                            <th><span class="lang-en">#</span><span class="lang-hi-inline">{{ $h('#') }}</span></th>
                            <th><span class="lang-en">Accommodation</span><span class="lang-hi-inline">{{ $h('Accommodation') }}</span></th>
                            <th><span class="lang-en">Check-in</span><span class="lang-hi-inline">{{ $h('Check-in') }}</span></th>
                            <th><span class="lang-en">Expected Out</span><span class="lang-hi-inline">{{ $h('Expected Out') }}</span></th>
                            <th><span class="lang-en">Actual Out</span><span class="lang-hi-inline">{{ $h('Actual Out') }}</span></th>
                            <th><span class="lang-en">Billing</span><span class="lang-hi-inline">{{ $h('Billing') }}</span></th>
                            <th><span class="lang-en">Rent / Rate</span><span class="lang-hi-inline">{{ $h('Rent / Rate') }}</span></th>
                            <th><span class="lang-en">Deposit</span><span class="lang-hi-inline">{{ $h('Deposit') }}</span></th>
                            <th><span class="lang-en">Status</span><span class="lang-hi-inline">{{ $h('Status') }}</span></th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($stays as $index => $stay)
                            <tr>
                                <td>
                                    {{ $index + 1 }}
                                </td>

                                <td>
                                    {{ $show(
                                        optional($stay->building)->name
                                    ) }}<br>

                                    <span class="lang-en">Floor</span><span class="lang-hi-inline">{{ $h('Floor') }}:</span>
                                    {{ $show(
                                        optional($stay->floor)->name
                                            ?: optional($stay->floor)
                                                ->floor_number
                                    ) }}<br>

                                    <span class="lang-en">Room</span><span class="lang-hi-inline">{{ $h('Room') }}:</span>
                                    {{ $show(
                                        optional($stay->room)
                                            ->room_number
                                    ) }}

                                    / <span class="lang-en">Bed</span><span class="lang-hi-inline">{{ $h('Bed') }}:</span>
                                    {{ $show(
                                        optional($stay->bed)
                                            ->bed_number
                                    ) }}
                                </td>

                                <td>
                                    {{ $formatDate(
                                        $stay->check_in_date
                                    ) }}
                                </td>

                                <td>
                                    {{ $formatDate(
                                        $stay->expected_check_out_date
                                    ) }}
                                </td>

                                <td>
                                    {{ $formatDate(
                                        $stay->actual_check_out_date
                                    ) }}
                                </td>

                                <td>
                                    {{ ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $stay->billing_basis
                                                ?: $stay->bill_type
                                        )
                                    ) }}

                                    @if($stay->check_in_status)
                                        <br><span class="lang-en">Checked in</span><span class="lang-hi-inline">{{ $h('Checked in') }}:</span>
                                        {{ $formatDateTime(
                                            $stay->checked_in_at
                                        ) }}
                                    @endif
                                </td>

                                <td class="amount">
                                    @if(
                                        $stay->billing_basis === 'daily'
                                    )
                                        {{ $money($stay->daily_rate) }}
                                        / <span class="lang-en">day</span><span class="lang-hi-inline">{{ $h('day') }}</span>
                                    @else
                                        {{ $money($stay->rent_amount) }}
                                        / <span class="lang-en">month</span><span class="lang-hi-inline">{{ $h('month') }}</span>
                                    @endif
                                </td>

                                <td class="amount">
                                    {{ $money(
                                        $stay->deposit_amount
                                    ) }}
                                </td>

                                <td>
                                    {{ ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $stay->status
                                        )
                                    ) }}

                                    @if(
                                        $stay->checkout_status !==
                                        'not_requested'
                                    )
                                        <br>
                                        <span class="lang-en">Checkout</span><span class="lang-hi-inline">{{ $h('Checkout') }}:</span>
                                        {{ ucfirst(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $stay->checkout_status
                                            )
                                        ) }}
                                    @endif
                                </td>
                            </tr>

                            @if(
                                $stay->notes ||
                                $stay->checkout_notes
                            )
                                <tr>
                                    <td></td>

                                    <td colspan="9">
                                        @if($stay->notes)
                                            <strong><span class="lang-en">Stay Notes</span><span class="lang-hi-inline">{{ $h('Stay Notes') }}:</span></strong>
                                            {{ $stay->notes }}
                                        @endif

                                        @if(
                                            $stay->notes &&
                                            $stay->checkout_notes
                                        )
                                            <br>
                                        @endif

                                        @if($stay->checkout_notes)
                                            <strong><span class="lang-en">Checkout Notes</span><span class="lang-hi-inline">{{ $h('Checkout Notes') }}:</span></strong>
                                            {{ $stay->checkout_notes }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty">
                    {{ $h('No stay history is available for this resident.') }}
                </div>
            @endif
        </section>

        <div class="signature-grid">
            <div class="signature-cell">
                <div class="signature-line"></div>
                <span class="lang-en">Resident Signature</span>
                <span class="lang-hi-inline">{{ $h('Resident Signature') }}</span>
            </div>

            <div class="signature-cell">
                <div class="signature-line"></div>
                <span class="lang-en">Parent / Guardian</span>
                <span class="lang-hi-inline">{{ $h('Parent / Guardian') }}</span>
            </div>

            <div class="signature-cell">
                <div class="signature-line"></div>
                <span class="lang-en">Authorised Signatory</span>
                <span class="lang-hi-inline">{{ $h('Authorised Signatory') }}</span>
            </div>
        </div>

        <footer class="footer">
            <span class="lang-en">
                This document is generated from the hostel management
                system and contains the latest available resident,
                registration, and accommodation information.
            </span>
            <span class="lang-hi-inline footer-hindi">
                {{ $h('This document is generated from the hostel management system and contains the latest available resident, registration, and accommodation information.') }}
            </span>
        </footer>
    </main>

    <script>
        function switchLanguage(lang) {
            document.body.classList.toggle('hindi', lang === 'hi');
            
            document.getElementById('lang-en').classList.toggle('active', lang === 'en');
            document.getElementById('lang-hi').classList.toggle('active', lang === 'hi');
        }

        function printLanguage(lang) {
            // Switch to the language first
            switchLanguage(lang);
            
            // Small delay to allow CSS to apply
            setTimeout(() => {
                window.print();
            }, 100);
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                printLanguage('en');
            }
            if (e.ctrlKey && e.key === 'h') {
                e.preventDefault();
                printLanguage('hi');
            }
        });
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
</body>
</html>