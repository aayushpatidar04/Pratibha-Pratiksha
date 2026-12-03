<?php
// app/Http/Controllers/RegistrationController.php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\FeeInvoice;
use App\Models\Floor;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RegistrationApplication;
use App\Models\Resident;
use App\Models\ResidentStay;
use App\Models\Room;
use App\Models\Vehicle;
use App\Services\NotificationService;
use App\Services\RoomAllotmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Razorpay\Api\Api;

class RegistrationController extends Controller
{
    /**
     * Show QR Code page for scanning
     */
    public function showQR()
    {
        $registrationUrl = route('register.form');

        // Generate QR code using simple-qrcode package
        // composer require simplesoftwareio/simple-qrcode
        $qrCode = null;
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)
                ->generate($registrationUrl);
        }

        return Inertia::render('Registration/QRCode', [
            'qrCode' => $qrCode ? base64_encode($qrCode) : null,
            'registrationUrl' => $registrationUrl,
        ]);
    }

    /**
     * Show the bilingual registration form
     */
    public function showForm(Request $request)
    {
        $lang = $request->get('lang', 'en');

        return Inertia::render('Registration/Form', [
            'lang' => in_array($lang, ['en', 'hi']) ? $lang : 'en',
            'razorpayKey' => config('services.razorpay.key'),
            'registrationFee' => (int) config('services.razorpay.registration_fee', 300),
        ]);
    }

    /**
     * Store registration application
     */
    public function store(Request $request, NotificationService $notificationService)
    {
        $validated = $request->validate([
            'student_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('registration_applications')
                    ->where('student_mobile', $request->student_mobile)
                    ->whereNull('deleted_at')
                    ->whereNot('status', 'rejected'),
            ],
            'father_name' => 'required|string|max:255',
            'mother_name' => 'required|string|max:255',
            'dob' => 'required|date|before:today',
            'age' => 'required|integer|min:10|max:100',
            'blood_group' => 'nullable|string|max:10',
            'student_mobile' => 'required|string|max:10',
            'father_mobile' => 'required|string|max:10',
            'mother_mobile' => 'nullable|string|max:15',
            'email' => 'required|email|max:255',
            'aadhar_number' => 'required|string|max:12',
            'permanent_address' => 'required|string',
            'current_address' => 'nullable|string',
            'institution_name' => 'required|string|max:255',
            'institution_address' => 'nullable|string',
            'course_name' => 'required|string|max:255',
            'course_duration' => 'required|string|max:100',
            'room_type' => 'required|in:2-seater,3-seater,4-seater',
            'stay_duration_from' => 'nullable|date',
            'stay_duration_to' => 'nullable|date|after:stay_duration_from',
            'has_driving_license' => 'boolean',
            'vehicle_type' => 'nullable|in:two_wheeler,four_wheeler',
            'vehicle_number' => 'nullable|string|max:20',
            'disease_history' => 'nullable|string',
            'allergy_details' => 'nullable|string',
            'special_achievements' => 'nullable|string',
            'guardian1_name' => 'nullable|string|max:255',
            'guardian1_mobile' => 'nullable|string|max:15',
            'guardian1_occupation' => 'nullable|string|max:100',
            'guardian1_address' => 'nullable|string',
            'guardian2_name' => 'nullable|string|max:255',
            'guardian2_mobile' => 'nullable|string|max:15',
            'guardian2_occupation' => 'nullable|string|max:100',
            'guardian2_address' => 'nullable|string',
            'payment_method' => 'required|in:razorpay,cash,upi',
            'razorpay_order_id' => 'nullable|string',
            'razorpay_payment_id' => 'nullable|string',
            'razorpay_signature' => 'nullable|string',
            'registration_payment_proof' => ['nullable', 'required_if:payment_method,upi', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        // Handle file uploads
        $files = ['student_photo', 'father_photo', 'mother_photo', 'family_photo1', 'family_photo2', 'guardian_photo'];
        foreach ($files as $file) {
            if ($request->hasFile($file)) {
                $validated[$file] = $request->file($file)->store('registration-photos', 'public');
            }
        }

        // Calculate age from DOB if not provided
        if (empty($validated['age']) && !empty($validated['dob'])) {
            $validated['age'] = now()->diffInYears($validated['dob']);
        }

        $validated['registration_fee'] = (int) config('services.razorpay.registration_fee', 300);

        if ($request->hasFile('registration_payment_proof')) {

            $validated['registration_payment_proof'] =
                $request->file('registration_payment_proof')
                    ->store(
                        'registration-payment-proofs',
                        'public'
                    );
        }

        $application = RegistrationApplication::create($validated);
        $this->notifyAdminsOfNewRegistration($application, $notificationService);

        // If cash payment, mark as pending admin approval
        if (in_array($validated['payment_method'], ['cash', 'upi'], true)) {
            $application->update([
                'status' => 'pending',
                'payment_status' => 'pending_verification',
            ]);

            $message = $validated['payment_method'] === 'upi'
                ? 'Application submitted. Your UPI payment is awaiting verification.'
                : 'Application submitted. Please pay the registration fee at the hostel office.';

            return redirect()->route('register.success', $application)
                ->with('message', $message);
        }

        // For Razorpay, verify payment
        if ($validated['payment_method'] === 'razorpay') {
            try {
                $api = new Api(
                    config('services.razorpay.key'),
                    config('services.razorpay.secret')
                );

                $attributes = [
                    'razorpay_order_id' => $validated['razorpay_order_id'],
                    'razorpay_payment_id' => $validated['razorpay_payment_id'],
                    'razorpay_signature' => $validated['razorpay_signature'],
                ];

                $api->utility->verifyPaymentSignature($attributes);

                $application->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_status' => 'paid',
                ]);

                $this->createRegistrationFeeReceipt($application);

                return redirect()->route('register.success', $application)
                    ->with('message', 'Registration successful! Your application number is: ' . $application->application_no);

            } catch (\Exception $e) {
                $application->delete(); // Rollback on failure
                return back()->withErrors(['payment' => 'Payment verification failed: ' . $e->getMessage()]);
            }
        }

        return redirect()->route('register.success', $application);
    }

    /**
     * Success page after registration
     */
    public function success(RegistrationApplication $application)
    {
        return Inertia::render('Registration/Success', [
            'application' => $application,
        ]);
    }

    /**
     * Admin: List all registrations
     */
    public function index(Request $request): Response
    {
        $query = RegistrationApplication::query()->latest()->with('approvedBy');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                    ->orWhere('application_no', 'like', "%{$search}%")
                    ->orWhere('student_mobile', 'like', "%{$search}%")
                    ->orWhere('father_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $applications = $query->paginate(20)->withQueryString();

        $stats = [
            'pending' => RegistrationApplication::where('status', 'pending')->count(),
            'paid' => RegistrationApplication::where('status', 'paid')->count(),
            'approved' => RegistrationApplication::where('status', 'approved')->count(),
            'cash_pending' => RegistrationApplication::where('payment_method', 'cash')
                ->where('payment_status', 'pending_verification')->count(),
        ];

        return Inertia::render('Admin/Registrations/Index', [
            'applications' => $applications,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', 'all'),
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Admin: Show single registration, plus everything needed to allot a room
     * right from this screen (buildings/floors/rooms/beds with amenities).
     */
    public function show(RegistrationApplication $application): Response
    {
        $application->load([
            'approvedBy',
            'resident',
            'allottedBuilding',
            'allottedRoom',
            'allottedBed',
            'resident.invoices' => fn($q) => $q->where('fee_type', 'registration_fee')->with('payments'),
        ]);

        $registrationFeePayment = $application->resident?->invoices
            ->first()?->payments->first() ?? $application->invoices->first()?->payments->first();
        return Inertia::render('Admin/Registrations/Show', [
            'application' => $application,
            'registrationFeePaymentId' => $registrationFeePayment?->id,
            'buildings' => Building::orderBy('name')->get(['id', 'name']),
            'floors' => Floor::orderBy('floor_number')->get(['id', 'name', 'building_id']),
            'rooms' => Room::with('beds')->orderBy('room_number')->get([
                'id',
                'room_number',
                'room_type',
                'building_id',
                'floor_id',
                'capacity',
                'occupied_beds',
                'monthly_rent_per_bed',
            ]),
        ]);
    }

    /**
     * Admin: Approve registration — allots a real bed AND creates the Resident +
     * ResidentStay records from the application data, all in one transaction.
     * Can be called from pending, paid, OR rejected (a rejection isn't final —
     * re-approving afterwards is allowed).
     */
    public function approve(Request $request, RegistrationApplication $application): RedirectResponse
    {
        if ($application->status === 'approved') {
            return back()->with('error', 'This application has already been approved.');
        }

        $validated = $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'floor_id' => 'required|exists:floors,id',
            'room_id' => 'required|exists:rooms,id',
            'bed_id' => 'required|exists:beds,id',
            'check_in_date' => 'nullable|date',
            'rent_amount' => 'nullable|numeric',
            'deposit_amount' => 'nullable|numeric',
            'remarks' => 'nullable|string',
            'billing_basis' => ['required', 'in:monthly,daily'],
            'daily_rate' => ['nullable', 'numeric', 'min:0', 'required_if:billing_basis,daily'],
        ]);

        try {
            DB::transaction(function () use ($application, $validated, $request) {
                // Reuse the resident if this application was somehow approved
                // once already (defensive — normally resident_id is null here).
                $resident = $application->resident;

                if (!$resident) {
                    [$firstName, $lastName] = $this->splitName($application->student_name);

                    $year = now()->year;

                    // Find the max sequence already used for this year
                    $lastCode = Resident::whereYear('created_at', $year)
                        ->orderBy('resident_code', 'desc')
                        ->value('resident_code');

                    if ($lastCode) {
                        // Extract the numeric part after the year
                        preg_match('/PP-' . $year . '-(\d+)/', $lastCode, $matches);
                        $seq = isset($matches[1]) ? (int) $matches[1] + 1 : 1;
                    } else {
                        $seq = 1;
                    }

                    $resident = Resident::create([
                        'resident_code' => sprintf('PP-%d-%04d', $year, $seq),
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $application->email,
                        'phone' => $application->student_mobile,
                        'whatsapp_number' => $application->student_mobile,
                        'date_of_birth' => $application->dob,
                        'aadhar_number' => $application->aadhar_number,
                        'gender' => 'female',
                        'blood_group' => $application->blood_group,
                        'address' => $application->permanent_address,
                        'country' => 'India',
                        'course' => $application->course_name,
                        'institute' => $application->institution_name,
                        'father_name' => $application->father_name,
                        'father_phone' => $application->father_mobile,
                        'mother_name' => $application->mother_name,
                        'mother_phone' => $application->mother_mobile,
                        'status' => 'upcoming',
                        'photo_url' => $application->student_photo,
                        'created_by' => $request->user()?->id,
                    ]);
                }

                $stay = RoomAllotmentService::allot($resident, [
                    'building_id' => $validated['building_id'],
                    'floor_id' => $validated['floor_id'],
                    'room_id' => $validated['room_id'],
                    'bed_id' => $validated['bed_id'],
                    'check_in_date' => $validated['check_in_date'] ?? $application->stay_duration_from,
                    'expected_check_out_date' => $application->stay_duration_to,
                    'rent_amount' => $validated['rent_amount'] ?? null,
                    'deposit_amount' => $validated['deposit_amount'] ?? null,
                    'billing_basis' => $validated['billing_basis'] ?? null,
                    'daily_rate' => $validated['daily_rate'] ?? null,
                ]);

                if ($application->vehicle_number) {
                    $validVehicleTypes = ['two_wheeler', 'four_wheeler', 'bicycle', 'other'];
                    $vehicleType = in_array($application->vehicle_type, $validVehicleTypes, true)
                        ? $application->vehicle_type
                        : 'other';

                    Vehicle::firstOrCreate(
                        ['resident_id' => $resident->id, 'vehicle_number' => $application->vehicle_number],
                        ['vehicle_type' => $vehicleType]
                    );
                }

                // The registration fee was collected (or is at least owed) at
                // application time — turn it into a real invoice + receipt now that
                // there's a resident/stay to attach it to, whichever way it was paid.
                // $this->createRegistrationFeeReceipt($application, $resident, $stay);

                FeeInvoice::where('application_id', $application->id)
                    ->update([
                        'resident_id' => $resident->id,
                        'stay_id' => $stay->id,
                    ]);

                Payment::where('application_id', $application->id)
                    ->update([
                        'resident_id' => $resident->id,
                    ]);

                $application->update([
                    'status' => 'approved',
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                    'admin_remarks' => $validated['remarks'] ?? $application->admin_remarks,
                    'resident_id' => $resident->id,
                    'allotted_building_id' => $validated['building_id'],
                    'allotted_floor_id' => $validated['floor_id'],
                    'allotted_room_id' => $validated['room_id'],
                    'allotted_bed_id' => $validated['bed_id'],
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Application approved, resident created, room allotted, and receipt generated.');
    }

    /**
     * Admin: Reject registration. Not allowed once already approved (a resident
     * record and room allotment exist by then — undo that from the Residents
     * module instead, not by rejecting the application).
     */
    public function reject(Request $request, RegistrationApplication $application): RedirectResponse
    {
        if ($application->status === 'approved') {
            return back()->with('error', "This application is already approved and has a resident record — reject isn't available anymore.");
        }

        $validated = $request->validate(['remarks' => 'nullable|string']);

        $application->update([
            'status' => 'rejected',
            'admin_remarks' => $validated['remarks'] ?? $application->admin_remarks,
        ]);

        return back()->with('success', 'Application rejected.');
    }

    /**
     * Admin: Mark a cash payment as received. Only meaningful for cash applications
     * still awaiting verification.
     */
    public function markCashPaid(Request $request, RegistrationApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'proofs' => ['nullable', 'array'],
            'proofs.*' => ['image', 'max:5120'],
        ]);

        if (
            !in_array(
                $application->payment_method,
                ['cash', 'upi'],
                true
            )
        ) {
            return back()->with(
                'error',
                'Only cash or UPI registration payments can be verified manually.'
            );
        }

        if (
            $application->payment_method === 'upi'
            && !$application->registration_payment_proof
        ) {
            return back()->with(
                'error',
                'UPI payment cannot be verified because no payment proof was uploaded.'
            );
        }

        $application->update([
            'status' => $application->status === 'pending' ? 'paid' : $application->status,
            'payment_status' => 'paid',
            'paid_at' => $validated['payment_date'],
        ]);

        $this->createRegistrationFeeReceipt($application, $validated, $request);

        return back()->with('success', 'Cash payment marked as received.');
    }

    protected function createRegistrationFeeReceipt(RegistrationApplication $application, array $data = [], ?Request $request = null): ?FeeInvoice
    {
        if (!$application->registration_fee || $application->registration_fee <= 0) {
            return null;
        }

        $isPaid = $application->payment_status === 'paid';

        $invoice = FeeInvoice::updateOrCreate(

            [
                'application_id' => $application->id,
                'fee_type' => 'registration_fee',
            ],
            [
                'resident_id' => $application->resident_id,
                'stay_id' => optional($application->resident)?->activeStay?->id,
                'invoice_number' => $this->generateInvoiceNumber(),
                'amount' => $application->registration_fee,
                'paid_amount' => $application->registration_fee,
                'status' => 'paid',
                'due_date' => $application->paid_at,
                'description' => "Registration Fee - {$application->application_no}",

            ]

        );

        $invoice->items()->updateOrCreate(
            [
                'item_type' => 'registration_fee',
            ],
            [
                'amenity_type' => null,
                'title' => 'Registration Fee',
                'amount' => $application->registration_fee,
                'description' => "Application registration fee for {$application->application_no}",
                'is_late_fee' => false,
            ]
        );

        if ($isPaid) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'application_id' => $application->id,
                'resident_id' => $application->resident_id,
                'amount' => $application->registration_fee,

                'payment_mode' => $application->payment_method === 'razorpay'
                    ? 'card'
                    : 'cash',

                'transaction_id' => $application->razorpay_payment_id,

                'payment_date' => $data['payment_date']
                    ?? $application->paid_at
                    ?? now(),

                'notes' => $data['notes']
                    ?? "Registration fee payment",

                'receipt_number' => 'RCPT-'
                    . now()->format('Ymd')
                    . '-'
                    . str_pad(
                        Payment::count() + 1,
                        5,
                        '0',
                        STR_PAD_LEFT
                    ),
            ]);

            if (
                $application->registration_payment_proof
            ) {
                PaymentProof::create([
                    'payment_id' => $payment->id,
                    'file_path' => $application->registration_payment_proof,
                    'file_type' => pathinfo(
                        $application->registration_payment_proof,
                        PATHINFO_EXTENSION
                    ),
                    'original_name' => basename(
                        $application->registration_payment_proof
                    ),
                ]);
            }

            if ($request && $request->hasFile('proofs')) {

                foreach ($request->file('proofs') as $file) {

                    $path = $file->store(
                        'payment_proofs',
                        'public'
                    );

                    PaymentProof::create([
                        'payment_id' => $payment->id,
                        'file_path' => $path,
                        'file_type' => $file->getClientOriginalExtension(),
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }
            }
        }

        return $invoice;
    }

    protected function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);

        return [$parts[0] ?? $fullName, $parts[1] ?? ''];
    }

    private function generateInvoiceNumber(): string
    {
        // Get the latest invoice including trashed ones
        $lastInvoice = FeeInvoice::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        // Default start number
        $nextNumber = 1;

        if ($lastInvoice) {
            // Extract the numeric part from invoice_number
            // Assuming format: INV-YYYYMM-00001
            $parts = explode('-', $lastInvoice->invoice_number);
            $lastNumeric = isset($parts[2]) ? (int)$parts[2] : 0;

            $nextNumber = $lastNumeric + 1;
        }

        return 'INV-' . now()->format('Ym') . '-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }

    private function notifyAdminsOfNewRegistration(
        RegistrationApplication $application,
        NotificationService $notificationService
    ): void {
        $paymentMethod = $application->payment_method;

        $title = 'New Registration: ' . $application->student_name;

        $body = match ($paymentMethod) {
            'cash' => "New registration application from {$application->student_name} (Cash — awaiting payment verification).",
            'upi' => "New registration application from {$application->student_name} (UPI payment proof submitted — awaiting verification).",
            default => "New registration application from {$application->student_name} (Online payment verified).",
        };

        $notificationService->send(
            [
                'title' => $title,
                'body' => $body,
                'type' => 'registration_created',
                'payload' => [
                    'application_id' => $application->id,
                    'application_no' => $application->application_no,
                    'studentName' => $application->student_name,
                    'room_type' => $application->room_type,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $application->payment_status,
                    'status' => $application->status,
                    'createdAt' => $application->created_at?->toDateString(),
                ],
                'action_url' => '/registrations/' . $application->id,
                'action_label' => 'View Application',
            ],
            $notificationService->recipientsForModule('registrations'),
            $application // polymorphic actionable
        );
    }
}