<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed, nextTick, watch } from "vue";

import {
    User,
    Phone,
    MapPin,
    GraduationCap,
    Home,
    Heart,
    Trophy,
    Shield,
    Camera,
    CreditCard,
    Banknote,
    ChevronLeft,
    ChevronRight,
    Check,
    AlertCircle,
    Upload,
    QrCode,
    X,
} from "lucide-vue-next";
import Modal from "@/Components/Modal.vue";

const props = defineProps({
    lang: { type: String, default: "en" },
    razorpayKey: String,
    registrationFee: { type: Number, default: 300 },
});

const currentStep = ref(1);
const totalSteps = 5;
const isProcessing = ref(false);
const paymentError = ref("");

const fieldSteps = {
    student_photo: 1,
    student_name: 1,
    father_name: 1,
    mother_name: 1,
    dob: 1,
    age: 1,
    student_mobile: 1,
    father_mobile: 1,
    mother_mobile: 1,
    email: 1,
    aadhar_number: 1,
    permanent_address: 1,
    // current_address: 1,
    father_photo: 1,
    mother_photo: 1,

    institution_name: 2,
    institution_address: 2,
    course_name: 2,
    course_duration: 2,
    room_type: 2,
    stay_duration_from: 2,
    stay_duration_to: 2,
    institution_contact1: 2,
    institution_contact2: 2,

    has_driving_license: 3,
    vehicle_type: 3,
    vehicle_number: 3,
    disease_history: 3,
    allergy_details: 3,
    special_achievements: 3,

    guardian1_name: 4,
    guardian1_mobile: 4,
    guardian1_occupation: 4,
    guardian1_address: 4,
    guardian2_name: 4,
    guardian2_mobile: 4,
    guardian2_occupation: 4,
    guardian2_address: 4,
    guardian_photo: 4,
    family_photo1: 4,
    family_photo2: 4,

    payment_method: 5,
    registration_payment_proof: 5,
};

const fieldLabels = computed(() => ({
    student_photo: t.value.studentPhoto.replace(" *", ""),
    student_name: t.value.studentName.replace(" *", ""),
    father_name: t.value.fatherName.replace(" *", ""),
    mother_name: t.value.motherName.replace(" *", ""),
    dob: t.value.dob.replace(" *", ""),
    age: t.value.age.replace(" *", ""),
    student_mobile: t.value.studentMobile.replace(" *", ""),
    father_mobile: t.value.fatherMobile.replace(" *", ""),
    mother_mobile: t.value.motherMobile,
    email: t.value.email.replace(" *", ""),
    aadhar_number: t.value.aadharNumber.replace(" *", ""),
    permanent_address: t.value.permanentAddress.replace(" *", ""),
    // current_address: t.value.currentAddress,
    father_photo: t.value.fatherPhoto,
    mother_photo: t.value.motherPhoto,

    institution_name: t.value.institutionName.replace(" *", ""),
    institution_address: t.value.institutionAddress,
    course_name: t.value.courseName.replace(" *", ""),
    course_duration: t.value.courseDuration.replace(" *", ""),
    room_type: t.value.roomType.replace(" *", ""),
    stay_duration_from: `${t.value.stayDuration} (${t.value.from})`,
    stay_duration_to: `${t.value.stayDuration} (${t.value.to})`,
    institution_contact1: t.value.contact1,
    institution_contact2: t.value.contact2,

    vehicle_type: t.value.vehicleType,
    vehicle_number: t.value.vehicleNumber,
    disease_history: t.value.diseaseHistory,
    allergy_details: t.value.allergyDetails,
    special_achievements: t.value.achievements,

    guardian1_name: `${t.value.guardianName} 1`,
    guardian1_mobile: `${t.value.guardianMobile} 1`,
    guardian1_occupation: `${t.value.guardianOccupation} 1`,
    guardian1_address: `${t.value.guardianAddress} 1`,
    guardian2_name: `${t.value.guardianName} 2`,
    guardian2_mobile: `${t.value.guardianMobile} 2`,
    guardian2_occupation: `${t.value.guardianOccupation} 2`,
    guardian2_address: `${t.value.guardianAddress} 2`,
    guardian_photo: t.value.guardianPhoto,
    family_photo1: `${t.value.familyPhotos} 1`,
    family_photo2: `${t.value.familyPhotos} 2`,

    payment_method: t.value.paymentMethod.replace(" *", ""),
}));

const validationSummary = computed(() =>
    Object.entries(form.errors)
        .map(([field, message]) => ({
            field,
            message,
            label: fieldLabels.value[field] ?? field.replaceAll("_", " "),
            step: fieldSteps[field] ?? 5,
        }))
        .sort((a, b) => a.step - b.step),
);

const stepErrors = computed(() => {
    const counts = {};

    validationSummary.value.forEach(({ step }) => {
        counts[step] = (counts[step] ?? 0) + 1;
    });

    return counts;
});

const validationTitle = computed(() =>
    props.lang === "hi"
        ? "आवेदन जमा करने से पहले इन त्रुटियों को सुधारें"
        : "Please correct these errors before submitting",
);

const validationHelp = computed(() =>
    props.lang === "hi"
        ? "किसी त्रुटि पर क्लिक करके संबंधित चरण और फील्ड पर जाएँ।"
        : "Click an error to open its step and focus the related field.",
);

const jumpToField = async (item) => {
    currentStep.value = item.step;
    await nextTick();

    const element = document.getElementById(item.field);
    if (!element) return;

    element.scrollIntoView({ behavior: "smooth", block: "center" });

    if (typeof element.focus === "function") {
        element.focus({ preventScroll: true });
    }
};

const showValidationSummary = async () => {
    currentStep.value = totalSteps;
    await nextTick();

    document.getElementById("validation-summary")?.scrollIntoView({
        behavior: "smooth",
        block: "start",
    });
};

const scrollToValidationSummary = () => {
    document.getElementById("validation-summary")?.scrollIntoView({
        behavior: "smooth",
        block: "start",
    });
};

const t = computed(() => ({
    // Page Title
    title: props.lang === "hi" ? "आवेदन-पत्र" : "Application Form",
    subtitle:
        props.lang === "hi"
            ? "प्रतिभा-प्रतीक्षा छात्रावास - आवेदन पत्र"
            : "Pratibha-Pratiksha Hostel - Application Form",

    // Steps
    steps:
        props.lang === "hi"
            ? [
                  "व्यक्तिगत जानकारी",
                  "शैक्षणिक विवरण",
                  "स्वास्थ्य और वाहन",
                  "संरक्षक विवरण",
                  "भुगतान",
              ]
            : [
                  "Personal Details",
                  "Education Details",
                  "Health & Vehicle",
                  "Guardian Details",
                  "Payment",
              ],

    // Personal Details
    studentName:
        props.lang === "hi" ? "छात्र/छात्रा का नाम *" : "Student Name *",
    fatherName: props.lang === "hi" ? "पिता का नाम *" : "Father's Name *",
    motherName: props.lang === "hi" ? "माता का नाम *" : "Mother's Name *",
    dob: props.lang === "hi" ? "जन्म तिथि *" : "Date of Birth *",
    age: props.lang === "hi" ? "उम्र *" : "Age *",
    bloodGroup: props.lang === "hi" ? "रक्त समूह" : "Blood Group",
    studentMobile:
        props.lang === "hi" ? "छात्र का मोबाइल नंबर *" : "Student Mobile No. *",
    fatherMobile:
        props.lang === "hi" ? "पिता का मोबाइल नंबर *" : "Father's Mobile No. *",
    motherMobile:
        props.lang === "hi" ? "माता का मोबाइल नंबर" : "Mother's Mobile No.",
    email: props.lang === "hi" ? "ईमेल *" : "Email *",
    aadharNumber: props.lang === "hi" ? "आधार नंबर *" : "Aadhar Number *",
    permanentAddress:
        props.lang === "hi" ? "स्थायी पता *" : "Permanent Address *",
    // currentAddress: props.lang === "hi" ? "वर्तमान पता" : "Current Address",
    studentPhoto:
        props.lang === "hi" ? "छात्र/छात्रा का फोटो *" : "Student Photo *",
    fatherPhoto: props.lang === "hi" ? "पिता का फोटो" : "Father's Photo",
    motherPhoto: props.lang === "hi" ? "माता का फोटो" : "Mother's Photo",

    // Education
    institutionName:
        props.lang === "hi" ? "संस्थान का नाम *" : "Institution Name *",
    institutionAddress:
        props.lang === "hi" ? "संस्थान का पता" : "Institution Address",
    courseName: props.lang === "hi" ? "पाठ्यक्रम का नाम *" : "Course Name *",
    courseDuration:
        props.lang === "hi" ? "पाठ्यक्रम की अवधि *" : "Course Duration *",
    roomType: props.lang === "hi" ? "कमरे का प्रकार *" : "Room Type *",
    stayDuration:
        props.lang === "hi"
            ? "छात्रावास में रुकने की अवधि"
            : "Hostel Stay Duration",
    from: props.lang === "hi" ? "से" : "From",
    to: props.lang === "hi" ? "तक" : "To",
    contact1:
        props.lang === "hi"
            ? "शैक्षणिक संस्थान का संपर्क सूत्र 1"
            : "Institution Contact 1",
    contact2:
        props.lang === "hi"
            ? "शैक्षणिक संस्थान का संपर्क सूत्र 2"
            : "Institution Contact 2",

    // Room types
    twoSeater: props.lang === "hi" ? "2 सीटर" : "2-Seater",
    threeSeater: props.lang === "hi" ? "3 सीटर" : "3-Seater",
    fourSeater: props.lang === "hi" ? "4 सीटर" : "4-Seater",

    // Health & Vehicle
    drivingLicense:
        props.lang === "hi"
            ? "क्या आपके पास ड्राइविंग लाइसेंस है?"
            : "Do you have a Driving License?",
    yes: props.lang === "hi" ? "हाँ" : "Yes",
    no: props.lang === "hi" ? "नहीं" : "No",
    vehicleType: props.lang === "hi" ? "वाहन का प्रकार" : "Vehicle Type",
    vehicleNumber: props.lang === "hi" ? "वाहन नंबर" : "Vehicle Number",
    twoWheeler: props.lang === "hi" ? "टू-व्हीलर" : "Two Wheeler",
    fourWheeler: props.lang === "hi" ? "फोर-व्हीलर" : "Four Wheeler",
    diseaseHistory:
        props.lang === "hi"
            ? "यदि किसी गंभीर बीमारी से पीड़ित हों तो विवरण दें"
            : "Any serious disease history",
    allergyDetails:
        props.lang === "hi"
            ? "यदि किसी चीज से एलर्जी हो तो विवरण दें"
            : "Any allergy details",
    achievements:
        props.lang === "hi"
            ? "शैक्षणिक, खेलकूद आदि में विशेष उपलब्धियाँ"
            : "Special achievements in education, sports etc.",

    // Guardians
    guardianDetails:
        props.lang === "hi"
            ? "स्थानीय संरक्षक का विवरण"
            : "Local Guardian Details",
    guardianName: props.lang === "hi" ? "संरक्षक का नाम" : "Guardian Name",
    guardianMobile: props.lang === "hi" ? "मोबाइल नंबर" : "Mobile No.",
    guardianOccupation: props.lang === "hi" ? "व्यवसाय" : "Occupation",
    guardianAddress: props.lang === "hi" ? "पूरा पता" : "Full Address",
    guardianPhoto: props.lang === "hi" ? "संरक्षक का फोटो" : "Guardian Photo",
    familyPhotos:
        props.lang === "hi"
            ? "परिवार के सदस्यों के फोटो"
            : "Family Members Photos",

    // Payment
    paymentMethod:
        props.lang === "hi" ? "भुगतान का तरीका *" : "Payment Method *",
    onlinePayment:
        props.lang === "hi"
            ? "ऑनलाइन भुगतान (Razorpay)"
            : "Online Payment (Razorpay)",

    cashPayment: props.lang === "hi" ? "नकद भुगतान" : "Cash Payment",

    cashPaymentDescription:
        props.lang === "hi"
            ? "छात्रावास कार्यालय में नकद भुगतान करें"
            : "Pay cash at the hostel office",

    upiPayment: props.lang === "hi" ? "यूपीआई भुगतान" : "UPI Payment",

    upiPaymentDescription:
        props.lang === "hi"
            ? "कार्यालय के QR कोड या UPI ID पर भुगतान करें"
            : "Pay using the hostel QR code or UPI ID",

    paymentProof: props.lang === "hi" ? "भुगतान प्रमाण" : "Payment Proof",

    paymentProofRequired:
        props.lang === "hi"
            ? "UPI भुगतान के लिए स्क्रीनशॉट या रसीद अनिवार्य है।"
            : "A payment screenshot or receipt is mandatory for UPI payment.",

    paymentProofOptional:
        props.lang === "hi"
            ? "नकद भुगतान के लिए रसीद उपलब्ध हो तो अपलोड करें।"
            : "Upload a receipt for cash payment if available.",
    registrationFee: props.lang === "hi" ? "पंजीकरण शुल्क" : "Registration Fee",
    payNow: props.lang === "hi" ? "अब भुगतान करें" : "Pay Now",
    submitApplication:
        props.lang === "hi" ? "आवेदन जमा करें" : "Submit Application",

    // Declaration
    declaration:
        props.lang === "hi"
            ? "हम शपथपूर्वक वचन देते हैं कि उपरोक्त संपूर्ण जानकारी हमारे द्वारा प्रदान की गई है और वह पूर्णरूपेण सत्य है। हमने विद्यागुरू नियमावली तथा आपके द्वारा निर्धारित समस्त शर्तों एवं नियमों का अध्ययन कर लिया है और उन्हें पूर्णतः स्वीकार करते हैं। भविष्य में छात्रावास प्रबंधन द्वारा निर्धारित किए जाने वाले नियम एवं शर्तें भी हमें मान्य रहेंगे। यदि हमारे द्वारा छात्रावास के नियमों का उल्लंघन या अनुशासनहीनता की जाती है तो छात्रावास प्रबंधन हमें बिना सूचना तथा बिना अमानत राशि वापस किए छात्रावास से निष्कासित कर सकता है। छात्रावास छोड़ने के एक माह पूर्व हम लिखित सूचना देंगे, अन्यथा हम जमा वापसी योग्य राशि प्राप्त करने के अधिकारी नहीं रहेंगे।"
            : "I solemnly declare that all the information provided by me is true and correct. I confirm that I have read, understood, and accepted the VidyaGuru Rules & Regulations mentioned below. I agree to comply with all hostel rules and conditions and understand that disciplinary action, including removal from the hostel, may be taken in case of any violation. I also understand that I must provide one month's prior written notice before leaving the hostel; otherwise, I may not be eligible for the refund of the applicable refundable deposit.",

    // Navigation
    next: props.lang === "hi" ? "आगे" : "Next",
    previous: props.lang === "hi" ? "पीछे" : "Previous",
    submit: props.lang === "hi" ? "जमा करें" : "Submit",

    // Errors
    required:
        props.lang === "hi" ? "यह फील्ड आवश्यक है" : "This field is required",
}));

const policyModalOpen = ref(false);

const form = useForm({
    // Personal
    student_name: "",
    father_name: "",
    mother_name: "",
    dob: "",
    age: "",
    blood_group: "",
    student_mobile: "",
    father_mobile: "",
    mother_mobile: "",
    email: "",
    aadhar_number: "",
    permanent_address: "",
    // current_address: "",

    // Education
    institution_name: "",
    institution_address: "",
    course_name: "",
    course_duration: "",
    room_type: "2-seater",
    stay_duration_from: "",
    stay_duration_to: "",
    institution_contact1: "",
    institution_contact2: "",

    // Health & Vehicle
    has_driving_license: false,
    vehicle_type: "",
    vehicle_number: "",
    disease_history: "",
    allergy_details: "",
    special_achievements: "",

    // Guardians
    guardian1_name: "",
    guardian1_mobile: "",
    guardian1_occupation: "",
    guardian1_address: "",
    guardian2_name: "",
    guardian2_mobile: "",
    guardian2_occupation: "",
    guardian2_address: "",

    // Files
    student_photo: null,
    father_photo: null,
    mother_photo: null,
    family_photo1: null,
    family_photo2: null,
    guardian_photo: null,

    // Payment
    payment_method: "cash",
    razorpay_order_id: "",
    razorpay_payment_id: "",
    razorpay_signature: "",
    registration_payment_proof: null,
});

const courses = ref([
    "B.Tech",
    "B.A.",
    "B.A. Psychology",
    "B.A. Yoga",
    "B.A. LL.B.",
    "B.A. + B.Ed.",
    "B.A. LL.B. (Hons.)",
    "B.B.A.",
    "B.Com.",
    "B.Com. with ACCA",
    "B.P.T.",
    "B.Pharm.",
    "B.Sc.",
    "BCA",
    "Banking",
    "CA Internship/AUDIT",
    "CA Foundation",
    "CA Intermediate",
    "CA Final",
    "CAF",
    "CAT",
    "CMAT",
    "CS",
    "CS Training",
    "Data Analyst",
    "INTERIOR Designing",
    "Fashion Designing",
    "Fine Art Coaching",
    "CMA",
    "JEE",
    "Job",
    "MBA",
    "MCA",
    "MPPSC",
    "NEET",
    "NEET PG",
    "Product Design",
    "SSC",
    "UPSC",
    "Digital Marketing",
]);

const showOtherCourse = ref(false);
const courseOther = ref("");

const selectCourse = () => {
    if (form.course_name === "__OTHER__") {
        showOtherCourse.value = true;
        form.course_name = "";
    } else {
        showOtherCourse.value = false;
        courseOther.value = "";
    }
};

const addOtherCourse = () => {
    const value = courseOther.value.trim();

    if (!value) {
        form.course_name = "";
        return;
    }

    // Add custom course to dropdown if it doesn't already exist
    if (!courses.value.includes(value)) {
        courses.value.push(value);
    }

    // Select the newly added course
    form.course_name = value;

    // Hide custom input
    showOtherCourse.value = false;
};

let convertTimer = null;

const convertToHindi = (field) => {
    clearTimeout(convertTimer);

    convertTimer = setTimeout(async () => {
        const textToConvert = form[field];

        if (!textToConvert || !textToConvert.trim()) return;

        try {
            // Split address by comma
            const parts = textToConvert.split(",");

            const convertedParts = await Promise.all(
                parts.map(async (part) => {
                    const trimmedPart = part.trim();

                    // If the complete part is numeric, don't convert it
                    if (/^\d+$/.test(trimmedPart)) {
                        return trimmedPart;
                    }

                    // Otherwise convert the part to Hindi
                    try {
                        const response = await fetch(
                            `https://inputtools.google.com/request?text=${encodeURIComponent(trimmedPart)}&itc=hi-t-i0-und&num=5&cp=0&cs=1&ie=utf-8&oe=utf-8&app=test`,
                        );

                        const data = await response.json();

                        if (
                            data &&
                            data[0] === "SUCCESS" &&
                            data[1]?.[0]?.[1]?.[0]
                        ) {
                            return data[1][0][1][0];
                        }
                    } catch (error) {
                        console.error(
                            `Failed to transliterate "${trimmedPart}":`,
                            error,
                        );
                    }

                    // If API fails, keep original text
                    return trimmedPart;
                }),
            );

            // Join all parts back with comma + space
            form[field] = convertedParts.join(", ");
        } catch (error) {
            console.error("Transliteration failed:", error);
        }
    }, 500);
};

const photoPreviews = ref({
    student_photo: null,
    father_photo: null,
    mother_photo: null,
    family_photo1: null,
    family_photo2: null,
    guardian_photo: null,
});

const handlePhotoChange = (field, event) => {
    const file = event.target.files[0];
    if (file) {
        form[field] = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            photoPreviews.value[field] = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

const calculateAge = () => {
    if (form.dob) {
        const birthDate = new Date(form.dob);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (
            monthDiff < 0 ||
            (monthDiff === 0 && today.getDate() < birthDate.getDate())
        ) {
            age--;
        }
        form.age = age;
    }
};

const nextStep = () => {
    if (currentStep.value < totalSteps) currentStep.value++;
};

const prevStep = () => {
    if (currentStep.value > 1) currentStep.value--;
};

const validateBeforeSubmit = () => {
    form.clearErrors();

    const requiredFields = {
        student_photo: form.student_photo,
        student_name: form.student_name,
        email: form.email,
        father_name: form.father_name,
        father_mobile: form.father_mobile,
        mother_name: form.mother_name,
        dob: form.dob,
        age: form.age,
        student_mobile: form.student_mobile,
        aadhar_number: form.aadhar_number,
        permanent_address: form.permanent_address,
        institution_name: form.institution_name,
        course_name: form.course_name,
        course_duration: form.course_duration,
        room_type: form.room_type,
        payment_method: form.payment_method,
    };

    Object.entries(requiredFields).forEach(([field, value]) => {
        if (
            value === null ||
            value === undefined ||
            String(value).trim() === ""
        ) {
            form.setError(field, t.value.required);
        }
    });

    if (form.email) {
        form.email = form.email.trim();

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(form.email)) {
            form.setError(
                "email",
                props.lang === "hi"
                    ? "कृपया वैध ईमेल दर्ज करें"
                    : "Please enter a valid email address",
            );
        }
    }

    if (
        form.stay_duration_from &&
        form.stay_duration_to &&
        new Date(`${form.stay_duration_to}T00:00:00`) <=
            new Date(`${form.stay_duration_from}T00:00:00`)
    ) {
        form.setError(
            "stay_duration_to",
            props.lang === "hi"
                ? "समाप्ति तिथि प्रारंभ तिथि के बाद होनी चाहिए"
                : "The end date must be after the start date",
        );
    }

    if (form.has_driving_license && !form.vehicle_type) {
        form.setError(
            "vehicle_type",
            props.lang === "hi"
                ? "वाहन का प्रकार चुनें"
                : "Please select a vehicle type",
        );
    }

    if (form.has_driving_license && !form.vehicle_number?.trim()) {
        form.setError(
            "vehicle_number",
            props.lang === "hi"
                ? "वाहन नंबर दर्ज करें"
                : "Please enter the vehicle number",
        );
    }

    if (form.payment_method === "upi" && !form.registration_payment_proof) {
        form.setError(
            "registration_payment_proof",
            props.lang === "hi"
                ? "UPI भुगतान के लिए भुगतान प्रमाण अपलोड करना अनिवार्य है।"
                : "Payment proof is required for UPI payment.",
        );
    }

    return !form.hasErrors;
};

const initRazorpay = async () => {
    isProcessing.value = true;
    paymentError.value = "";

    try {
        // Create order
        const response = await fetch(route("razorpay.order"), {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector(
                    'meta[name="csrf-token"]',
                ).content,
            },
            body: JSON.stringify({ amount: props.registrationFee }),
        });

        const orderData = await response.json();

        if (!orderData.success) {
            throw new Error(orderData.message);
        }

        const options = {
            key: props.razorpayKey,
            amount: orderData.amount,
            currency: orderData.currency,
            name: "Pratibha-Pratiksha Hostel",
            description: "Registration Fee",
            order_id: orderData.order_id,
            handler: function (response) {
                form.razorpay_order_id = response.razorpay_order_id;
                form.razorpay_payment_id = response.razorpay_payment_id;
                form.razorpay_signature = response.razorpay_signature;
                submitForm();
            },
            prefill: {
                name: form.student_name,
                email: form.email,
                contact: form.student_mobile,
            },
            theme: {
                color: "#4f46e5",
            },
            modal: {
                ondismiss: function () {
                    isProcessing.value = false;
                },
            },
        };

        const rzp = new Razorpay(options);
        rzp.open();

        rzp.on("payment.failed", function (response) {
            paymentError.value = response.error.description;
            isProcessing.value = false;
        });
    } catch (error) {
        paymentError.value = error.message;
        isProcessing.value = false;
    }
};

const submitForm = () => {
    form.post(route("register.store"), {
        onSuccess: () => {
            isProcessing.value = false;
        },
        onError: async () => {
            isProcessing.value = false;
            await showValidationSummary();
        },
    });
};

const handleSubmit = async () => {
    if (isProcessing.value) return;
    paymentError.value = "";

    if (!validateBeforeSubmit()) {
        await showValidationSummary();
        return;
    }

    isProcessing.value = true;

    if (form.payment_method === "razorpay") {
        initRazorpay();
    } else {
        submitForm();
    }
};

watch(
    () => form.payment_method,
    (newMethod, oldMethod) => {
        form.clearErrors("registration_payment_proof");

        /*
         * Do not silently keep a UPI screenshot if the
         * resident switches to Razorpay.
         */
        if (newMethod === "razorpay" && oldMethod !== "razorpay") {
            form.registration_payment_proof = null;
        }
    },
);

const paymentProofInput = ref(null);
const paymentProofName = ref("");

const handlePaymentProofChange = (event) => {
    const file = event.target.files?.[0] || null;

    form.registration_payment_proof = file;
    paymentProofName.value = file?.name || "";

    form.clearErrors("registration_payment_proof");
};

const removePaymentProof = () => {
    form.registration_payment_proof = null;
    paymentProofName.value = "";

    if (paymentProofInput.value) {
        paymentProofInput.value.value = "";
    }
};

// Add this method to your component's script section
const copyToClipboard = (text) => {
    navigator.clipboard
        .writeText(text)
        .then(() => {
            // Optional: Show toast notification
            alert("UPI ID copied to clipboard!");
            // Or use a toast library for better UX:
            // $toast.success('UPI ID copied!', { duration: 2000 });
        })
        .catch(() => {
            alert("Failed to copy UPI ID");
        });
};
</script>

<template>
    <Head :title="t.title" />

    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="bg-white border-b border-gray-200 sticky top-0 z-10">
            <div class="max-w-4xl mx-auto px-4 py-4">
                <div class="flex items-center justify-between">
                    <div class="min-w-0">
                        <h1
                            class="text-lg sm:text-xl font-bold text-gray-900 truncate"
                        >
                            {{ t.title }}
                        </h1>
                        <p class="text-xs sm:text-sm text-gray-700 truncate">
                            {{ t.subtitle }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 ml-3">
                        <a
                            :href="
                                route('register.form', {
                                    lang: lang === 'en' ? 'hi' : 'en',
                                })
                            "
                            class="px-3 py-1.5 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors"
                        >
                            {{ lang === "en" ? "हिंदी" : "English" }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 py-6 sm:py-8">
            <!-- Progress Steps -->
            <div class="mb-6 sm:mb-8 overflow-x-auto p-2">
                <div class="min-w-[280px]">
                    <div class="flex items-center justify-between">
                        <div
                            v-for="step in totalSteps"
                            :key="step"
                            class="flex items-center"
                        >
                            <button
                                type="button"
                                class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition-colors"
                                :class="[
                                    step <= currentStep
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-200 text-gray-700',
                                    stepErrors[step]
                                        ? 'ring-2 ring-red-300 ring-offset-2'
                                        : '',
                                ]"
                                @click="currentStep = step"
                            >
                                <Check
                                    v-if="
                                        step < currentStep && !stepErrors[step]
                                    "
                                    class="h-4 w-4"
                                />
                                <span v-else>{{ step }}</span>

                                <span
                                    v-if="stepErrors[step]"
                                    class="absolute -right-1.5 -top-1.5 flex h-4 w-4 sm:h-5 sm:w-5 sm:min-w-5 items-center justify-center rounded-full bg-red-600 px-0.5 sm:px-1 text-[9px] sm:text-[10px] font-bold text-white"
                                >
                                    {{ stepErrors[step] }}
                                </span>
                            </button>
                            <div
                                v-if="step < totalSteps"
                                class="h-0.5 mx-1 sm:mx-2"
                                :class="[
                                    step < currentStep
                                        ? 'bg-indigo-600'
                                        : 'bg-gray-200',
                                    'w-3 sm:w-8 md:w-16',
                                ]"
                            />
                        </div>
                    </div>
                    <div class="flex justify-between mt-2">
                        <span
                            v-for="(label, idx) in t.steps"
                            :key="idx"
                            class="text-[10px] sm:text-xs text-center w-12 sm:w-20 leading-tight"
                            :class="
                                idx + 1 === currentStep
                                    ? 'text-indigo-600 font-medium'
                                    : 'text-gray-600'
                            "
                        >
                            {{ label }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Global validation summary: visible from every step -->
            <div
                v-if="validationSummary.length"
                id="validation-summary"
                class="mb-6 scroll-mt-28 rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100"
                    >
                        <AlertCircle class="h-5 w-5 text-red-600" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <h2 class="text-sm font-semibold text-red-800">
                                    {{ validationTitle }}
                                </h2>
                                <p class="mt-0.5 text-xs text-red-600">
                                    {{ validationHelp }}
                                </p>
                            </div>

                            <span
                                class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-semibold text-white shrink-0"
                            >
                                {{ validationSummary.length }}
                                {{
                                    lang === "hi"
                                        ? "त्रुटि"
                                        : validationSummary.length === 1
                                          ? "error"
                                          : "errors"
                                }}
                            </span>
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <button
                                v-for="item in validationSummary"
                                :key="item.field"
                                type="button"
                                class="flex min-w-0 items-start gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-left transition hover:border-red-300 hover:bg-red-100"
                                @click="jumpToField(item)"
                            >
                                <span
                                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-100 text-[10px] font-bold text-red-700"
                                >
                                    {{ item.step }}
                                </span>
                                <span class="min-w-0">
                                    <span
                                        class="block truncate text-xs font-semibold text-red-800"
                                    >
                                        {{ t.steps[item.step - 1] }} ·
                                        {{ item.label }}
                                    </span>
                                    <span
                                        class="mt-0.5 block text-xs text-red-600"
                                    >
                                        {{ item.message }}
                                    </span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="mb-2 mx-auto bg-yellow-100 border border-yellow-400 rounded-lg p-4 shadow-md"
            >
                <p
                    class="text-red-600 font-bold text-lg font-[Noto_Sans_Devanagari]"
                >
                    नोट: कृपया नाम, माता-पिता का नाम, पता, शहर सभी हिंदी में
                    भरें।
                </p>
            </div>

            <form @submit.prevent="handleSubmit" class="space-y-6" novalidate>
                <!-- Step 1: Personal Details -->
                <div
                    v-show="currentStep === 1"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 space-y-6"
                >
                    <div
                        class="flex items-center gap-2 pb-4 border-b border-gray-100"
                    >
                        <User class="w-5 h-5 text-indigo-600 shrink-0" />
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ t.steps[0] }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Student Photo -->
                        <div class="md:col-span-2 flex justify-center">
                            <div class="text-center">
                                <div
                                    class="relative w-28 h-36 sm:w-32 sm:h-40 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                                >
                                    <img
                                        v-if="photoPreviews.student_photo"
                                        :src="photoPreviews.student_photo"
                                        class="w-full h-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex flex-col items-center justify-center h-full text-gray-600"
                                    >
                                        <Camera class="w-8 h-8 mb-1" />
                                        <span class="text-xs">Photo</span>
                                    </div>
                                </div>
                                <label class="cursor-pointer">
                                    <span
                                        class="text-sm text-indigo-600 hover:text-indigo-700 font-medium"
                                        >{{ t.studentPhoto }}</span
                                    >
                                    <input
                                        id="student_photo"
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        @change="
                                            (e) =>
                                                handlePhotoChange(
                                                    'student_photo',
                                                    e,
                                                )
                                        "
                                    />
                                </label>
                                <p
                                    v-if="form.errors.student_photo"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.student_photo }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.studentName }}</label
                            >
                            <input
                                id="student_name"
                                v-model="form.student_name"
                                @input="convertToHindi('student_name')"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.student_name"
                                class="text-xs text-red-500 mt-1"
                            >
                                {{ form.errors.student_name }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.fatherName }}</label
                            >
                            <input
                                id="father_name"
                                v-model="form.father_name"
                                @input="convertToHindi('father_name')"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.father_name"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.father_name }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.motherName }}</label
                            >
                            <input
                                id="mother_name"
                                v-model="form.mother_name"
                                @input="convertToHindi('mother_name')"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.mother_name"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.mother_name }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.dob }}</label
                            >
                            <input
                                id="dob"
                                v-model="form.dob"
                                type="date"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                                @change="calculateAge"
                            />
                            <p
                                v-if="form.errors.dob"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.dob }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.age }}</label
                            >
                            <input
                                id="age"
                                v-model="form.age"
                                type="number"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                                readonly
                            />
                            <p
                                v-if="form.errors.age"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.age }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.bloodGroup }}</label
                            >
                            <select
                                id="blood_group"
                                v-model="form.blood_group"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Select</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.studentMobile }}</label
                            >
                            <input
                                id="student_mobile"
                                v-model="form.student_mobile"
                                type="tel"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.student_mobile"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.student_mobile }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.fatherMobile }}</label
                            >
                            <input
                                id="father_mobile"
                                v-model="form.father_mobile"
                                type="tel"
                                required
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.motherMobile }}</label
                            >
                            <input
                                id="mother_mobile"
                                v-model="form.mother_mobile"
                                type="tel"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.aadharNumber }}</label
                            >
                            <input
                                id="aadhar_number"
                                v-model="form.aadhar_number"
                                type="tel"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.email }}</label
                            >
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >{{ t.permanentAddress }}</label
                        >
                        <textarea
                            id="permanent_address"
                            v-model="form.permanent_address"
                            @input="convertToHindi('permanent_address')"
                            rows="3"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        ></textarea>
                        <p
                            v-if="form.errors.permanent_address"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.permanent_address }}
                        </p>
                    </div>

                    <!-- <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >{{ t.currentAddress }}</label
                        >
                        <textarea
                            id="current_address"
                            v-model="form.current_address"
                            rows="3"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                        ></textarea>
                    </div> -->

                    <!-- Parent Photos -->
                    <div
                        class="grid grid-cols-2 gap-4 pt-4 border-t border-gray-100"
                    >
                        <div class="text-center">
                            <div
                                class="relative w-20 h-28 sm:w-24 sm:h-32 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                            >
                                <img
                                    v-if="photoPreviews.father_photo"
                                    :src="photoPreviews.father_photo"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center h-full text-gray-600"
                                >
                                    <Camera class="w-6 h-6" />
                                </div>
                            </div>
                            <label class="cursor-pointer">
                                <span
                                    class="text-xs text-indigo-600 hover:text-indigo-700"
                                    >{{ t.fatherPhoto }}</span
                                >
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    id="father_photo"
                                    @change="
                                        (e) =>
                                            handlePhotoChange('father_photo', e)
                                    "
                                />
                            </label>
                        </div>
                        <div class="text-center">
                            <div
                                class="relative w-20 h-28 sm:w-24 sm:h-32 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                            >
                                <img
                                    v-if="photoPreviews.mother_photo"
                                    :src="photoPreviews.mother_photo"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center h-full text-gray-600"
                                >
                                    <Camera class="w-6 h-6" />
                                </div>
                            </div>
                            <label class="cursor-pointer">
                                <span
                                    class="text-xs text-indigo-600 hover:text-indigo-700"
                                    >{{ t.motherPhoto }}</span
                                >
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    id="mother_photo"
                                    @change="
                                        (e) =>
                                            handlePhotoChange('mother_photo', e)
                                    "
                                />
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Education Details -->
                <div
                    v-show="currentStep === 2"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 space-y-6"
                >
                    <div
                        class="flex items-center gap-2 pb-4 border-b border-gray-100"
                    >
                        <GraduationCap
                            class="w-5 h-5 text-indigo-600 shrink-0"
                        />
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ t.steps[1] }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.institutionName }}</label
                            >
                            <input
                                id="institution_name"
                                v-model="form.institution_name"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.institution_name"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.institution_name }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.institutionAddress }}</label
                            >
                            <textarea
                                id="institution_address"
                                v-model="form.institution_address"
                                @input="convertToHindi('institution_address')"
                                rows="2"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                        </div>
<div>
    <label
        for="course_name"
        class="block text-sm font-medium text-gray-700 mb-1"
    >
        {{ t.courseName }}
    </label>

    <select
        id="course_name"
        v-model="form.course_name"
        @change="selectCourse"
        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        required
    >
        <option value="" disabled>
            Select Course
        </option>

        <option
            v-for="course in courses"
            :key="course"
            :value="course"
        >
            {{ course }}
        </option>

        <option value="__OTHER__">
            Others
        </option>
    </select>

    <!-- Custom course input -->
    <div
        v-if="showOtherCourse"
        class="mt-2 flex gap-2"
    >
        <input
            v-model="courseOther"
            type="text"
            placeholder="Enter course name"
            class="flex-1 rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        />

        <button
            type="button"
            @click="addOtherCourse"
            class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700"
        >
            Add
        </button>
    </div>

    <p
        v-if="form.errors.course_name"
        class="mt-1 text-xs text-red-500"
    >
        {{ form.errors.course_name }}
    </p>
</div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.courseDuration }}</label
                            >
                            <input
                                id="course_duration"
                                v-model="form.course_duration"
                                type="text"
                                placeholder="e.g., 4 Years"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />
                            <p
                                v-if="form.errors.course_duration"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.course_duration }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.roomType }}</label
                            >
                            <select
                                id="room_type"
                                v-model="form.room_type"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="2-seater">
                                    {{ t.twoSeater }}
                                </option>
                                <option value="3-seater">
                                    {{ t.threeSeater }}
                                </option>
                                <option value="4-seater">
                                    {{ t.fourSeater }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.room_type"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.room_type }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.stayDuration }}</label
                            >
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <span class="text-xs text-gray-700">{{
                                        t.from
                                    }}</span>
                                    <input
                                        id="stay_duration_from"
                                        v-model="form.stay_duration_from"
                                        type="date"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <span class="text-xs text-gray-700">{{
                                        t.to
                                    }}</span>
                                    <input
                                        id="stay_duration_to"
                                        v-model="form.stay_duration_to"
                                        type="date"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.contact1 }}</label
                            >
                            <input
                                id="institution_contact1"
                                v-model="form.institution_contact1"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.contact2 }}</label
                            >
                            <input
                                id="institution_contact2"
                                v-model="form.institution_contact2"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>

                <!-- Step 3: Health & Vehicle -->
                <div
                    v-show="currentStep === 3"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 space-y-6"
                >
                    <div
                        class="flex items-center gap-2 pb-4 border-b border-gray-100"
                    >
                        <Heart class="w-5 h-5 text-indigo-600 shrink-0" />
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ t.steps[2] }}
                        </h2>
                    </div>

                    <div class="space-y-5">
                        <!-- Driving License -->
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-2"
                                >{{ t.drivingLicense }}</label
                            >
                            <div class="flex gap-4">
                                <label
                                    class="flex items-center gap-2 cursor-pointer"
                                >
                                    <input
                                        v-model="form.has_driving_license"
                                        type="radio"
                                        :value="true"
                                        class="text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span class="text-sm text-gray-700">{{
                                        t.yes
                                    }}</span>
                                </label>
                                <label
                                    class="flex items-center gap-2 cursor-pointer"
                                >
                                    <input
                                        v-model="form.has_driving_license"
                                        type="radio"
                                        :value="false"
                                        class="text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span class="text-sm text-gray-700">{{
                                        t.no
                                    }}</span>
                                </label>
                            </div>
                        </div>

                        <!-- Vehicle Details (conditional) -->
                        <div
                            v-if="form.has_driving_license"
                            class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 bg-gray-50 rounded-xl"
                        >
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.vehicleType }}</label
                                >
                                <select
                                    id="vehicle_type"
                                    v-model="form.vehicle_type"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select</option>
                                    <option value="two_wheeler">
                                        {{ t.twoWheeler }}
                                    </option>
                                    <option value="four_wheeler">
                                        {{ t.fourWheeler }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.vehicle_type"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.vehicle_type }}
                                </p>
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.vehicleNumber }}</label
                                >
                                <input
                                    id="vehicle_number"
                                    v-model="form.vehicle_number"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p
                                    v-if="form.errors.vehicle_number"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.vehicle_number }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.diseaseHistory }}</label
                            >
                            <textarea
                                id="disease_history"
                                v-model="form.disease_history"
                                rows="2"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="If any..."
                            ></textarea>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.allergyDetails }}</label
                            >
                            <textarea
                                id="allergy_details"
                                v-model="form.allergy_details"
                                rows="2"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="If any..."
                            ></textarea>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >{{ t.achievements }}</label
                            >
                            <textarea
                                id="special_achievements"
                                v-model="form.special_achievements"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Education, sports, etc."
                            ></textarea>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Guardian Details -->
                <div
                    v-show="currentStep === 4"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 space-y-6"
                >
                    <div
                        class="flex items-center gap-2 pb-4 border-b border-gray-100"
                    >
                        <Shield class="w-5 h-5 text-indigo-600 shrink-0" />
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ t.steps[3] }}
                        </h2>
                    </div>

                    <!-- Guardian 1 -->
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold text-gray-900">
                            {{ t.guardianDetails }} - 1
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianName }}</label
                                >
                                <input
                                    id="guardian1_name"
                                    v-model="form.guardian1_name"
                                    @input="convertToHindi('guardian1_name')"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianMobile }}</label
                                >
                                <input
                                    id="guardian1_mobile"
                                    v-model="form.guardian1_mobile"
                                    type="tel"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianOccupation }}</label
                                >
                                <input
                                    id="guardian1_occupation"
                                    v-model="form.guardian1_occupation"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianAddress }}</label
                                >
                                <textarea
                                    id="guardian1_address"
                                    v-model="form.guardian1_address"
                                    @input="convertToHindi('guardian1_address')"
                                    rows="2"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Guardian 2 -->
                    <div class="space-y-4 pt-4 border-t border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-900">
                            {{ t.guardianDetails }} - 2
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianName }}</label
                                >
                                <input
                                    id="guardian2_name"
                                    v-model="form.guardian2_name"
                                    @input="convertToHindi('guardian2_name')"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianMobile }}</label
                                >
                                <input
                                    id="guardian2_mobile"
                                    v-model="form.guardian2_mobile"
                                    type="tel"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianOccupation }}</label
                                >
                                <input
                                    id="guardian2_occupation"
                                    v-model="form.guardian2_occupation"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >{{ t.guardianAddress }}</label
                                >
                                <textarea
                                    id="guardian2_address"
                                    v-model="form.guardian2_address"
                                    @input="convertToHindi('guardian2_address')"
                                    rows="2"
                                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Guardian Photo -->
                    <div class="pt-4 border-t border-gray-100">
                        <div class="text-center">
                            <div
                                class="relative w-20 h-28 sm:w-24 sm:h-32 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                            >
                                <img
                                    v-if="photoPreviews.guardian_photo"
                                    :src="photoPreviews.guardian_photo"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center h-full text-gray-600"
                                >
                                    <Camera class="w-6 h-6" />
                                </div>
                            </div>
                            <label class="cursor-pointer">
                                <span
                                    class="text-xs text-indigo-600 hover:text-indigo-700"
                                    >{{ t.guardianPhoto }}</span
                                >
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    id="guardian_photo"
                                    @change="
                                        (e) =>
                                            handlePhotoChange(
                                                'guardian_photo',
                                                e,
                                            )
                                    "
                                />
                            </label>
                        </div>
                    </div>

                    <!-- Family Photos -->
                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-900 mb-3">
                            {{ t.familyPhotos }}
                        </h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center">
                                <div
                                    class="relative w-20 h-28 sm:w-24 sm:h-32 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                                >
                                    <img
                                        v-if="photoPreviews.family_photo1"
                                        :src="photoPreviews.family_photo1"
                                        class="w-full h-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex flex-col items-center justify-center h-full text-gray-600"
                                    >
                                        <Camera class="w-6 h-6" />
                                    </div>
                                </div>
                                <label class="cursor-pointer">
                                    <span
                                        class="text-xs text-indigo-600 hover:text-indigo-700"
                                        >Photo 1</span
                                    >
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        id="family_photo1"
                                        @change="
                                            (e) =>
                                                handlePhotoChange(
                                                    'family_photo1',
                                                    e,
                                                )
                                        "
                                    />
                                </label>
                            </div>
                            <div class="text-center">
                                <div
                                    class="relative w-20 h-28 sm:w-24 sm:h-32 mx-auto mb-2 border-2 border-dashed border-gray-300 rounded-xl overflow-hidden bg-gray-50"
                                >
                                    <img
                                        v-if="photoPreviews.family_photo2"
                                        :src="photoPreviews.family_photo2"
                                        class="w-full h-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex flex-col items-center justify-center h-full text-gray-600"
                                    >
                                        <Camera class="w-6 h-6" />
                                    </div>
                                </div>
                                <label class="cursor-pointer">
                                    <span
                                        class="text-xs text-indigo-600 hover:text-indigo-700"
                                        >Photo 2</span
                                    >
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        id="family_photo2"
                                        @change="
                                            (e) =>
                                                handlePhotoChange(
                                                    'family_photo2',
                                                    e,
                                                )
                                        "
                                    />
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 5: Payment -->
                <div
                    v-show="currentStep === 5"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 space-y-6"
                >
                    <div
                        class="flex items-center gap-2 pb-4 border-b border-gray-100"
                    >
                        <CreditCard class="w-5 h-5 text-indigo-600 shrink-0" />
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ t.steps[4] }}
                        </h2>
                    </div>

                    <!-- Fee Display -->
                    <div class="bg-indigo-50 rounded-xl p-4 sm:p-6 text-center">
                        <p class="text-sm text-indigo-600 mb-1">
                            {{ t.registrationFee }}
                        </p>
                        <p
                            class="text-2xl sm:text-3xl font-bold text-indigo-900"
                        >
                            ₹{{ registrationFee }}
                        </p>
                    </div>

                    <!-- Payment Method -->
                    <div class="space-y-3">
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            {{ t.paymentMethod }}
                        </label>

                        <!-- Razorpay -->
                        <!-- <label
                            class="flex cursor-pointer items-center gap-3 sm:gap-4 rounded-xl border-2 p-3 sm:p-4 transition-colors"
                            :class="
                                form.payment_method === 'razorpay'
                                    ? 'border-indigo-500 bg-indigo-50'
                                    : 'border-gray-200 hover:border-gray-300'
                            "
                        >
                            <input
                                v-model="form.payment_method"
                                type="radio"
                                value="razorpay"
                                class="sr-only"
                            />

                            <div
                                class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm"
                            >
                                <CreditCard class="h-5 w-5 text-indigo-600" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p
                                    class="font-medium text-gray-900 text-sm sm:text-base"
                                >
                                    {{ t.onlinePayment }}
                                </p>

                                <p class="text-xs text-gray-600">
                                    UPI, card or net banking through Razorpay
                                </p>
                            </div>

                            <div
                                v-if="form.payment_method === 'razorpay'"
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 shrink-0"
                            >
                                <Check class="h-3 w-3 text-white" />
                            </div>
                        </label> -->

                        <!-- UPI -->
                        <label
                            class="flex cursor-pointer items-center gap-3 sm:gap-4 rounded-xl border-2 p-3 sm:p-4 transition-colors"
                            :class="
                                form.payment_method === 'upi'
                                    ? 'border-indigo-500 bg-indigo-50'
                                    : 'border-gray-200 hover:border-gray-300'
                            "
                        >
                            <input
                                v-model="form.payment_method"
                                type="radio"
                                value="upi"
                                class="sr-only"
                            />

                            <div
                                class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm"
                            >
                                <QrCode class="h-5 w-5 text-purple-600" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p
                                    class="font-medium text-gray-900 text-sm sm:text-base"
                                >
                                    {{ t.upiPayment }}
                                </p>

                                <p class="text-xs text-gray-600">
                                    {{ t.upiPaymentDescription }}
                                </p>
                            </div>

                            <div
                                v-if="form.payment_method === 'upi'"
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 shrink-0"
                            >
                                <Check class="h-3 w-3 text-white" />
                            </div>
                        </label>

                        <!-- UPI Details Box -->
                        <div
                            v-if="form.payment_method === 'upi'"
                            class="space-y-4 bg-blue-50 rounded-lg p-3 sm:p-4 border border-blue-200"
                        >
                            <div class="flex flex-col items-center gap-4">
                                <!-- QR Code Image -->
                                <div class="flex justify-center">
                                    <img
                                        src="/assets/images/Pratibha QR.jpeg"
                                        alt="UPI Payment QR Code"
                                        class="w-36 h-36 sm:w-48 sm:h-48 border-2 border-blue-300 rounded-lg shadow-md max-w-full"
                                    />
                                </div>

                                <!-- UPI ID Display -->
                                <div
                                    class="w-full bg-white rounded-lg p-3 border border-gray-200"
                                >
                                    <p
                                        class="text-xs text-gray-600 mb-1 text-center sm:text-left"
                                    >
                                        UPI ID
                                    </p>
                                    <div
                                        class="flex flex-col sm:flex-row items-center justify-between gap-2"
                                    >
                                        <p
                                            class="text-xs sm:text-sm font-mono font-semibold text-gray-900 break-all text-center sm:text-left"
                                        >
                                            pratibhamandalnyas.82235785@hdfcbank
                                        </p>
                                        <button
                                            type="button"
                                            @click="
                                                copyToClipboard(
                                                    'pratibhamandalnyas.82235785@hdfcbank',
                                                )
                                            "
                                            class="inline-flex items-center gap-1 px-2 py-1 text-xs rounded bg-blue-100 text-brand-blue-700 hover:bg-blue-200 font-medium shrink-0"
                                            title="Copy UPI ID"
                                        >
                                            📋 Copy
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Status Note -->
                            <p
                                class="text-xs text-brand-blue-700 mt-2 flex items-center justify-center gap-1 text-center"
                            >
                                <span>ℹ️</span>
                                <span
                                    >Payment will be verified after transaction
                                    ID is recorded</span
                                >
                            </p>
                        </div>

                        <!-- Cash -->
                        <label
                            class="flex cursor-pointer items-center gap-3 sm:gap-4 rounded-xl border-2 p-3 sm:p-4 transition-colors"
                            :class="
                                form.payment_method === 'cash'
                                    ? 'border-indigo-500 bg-indigo-50'
                                    : 'border-gray-200 hover:border-gray-300'
                            "
                        >
                            <input
                                v-model="form.payment_method"
                                type="radio"
                                value="cash"
                                class="sr-only"
                            />

                            <div
                                class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm"
                            >
                                <Banknote class="h-5 w-5 text-green-600" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p
                                    class="font-medium text-gray-900 text-sm sm:text-base"
                                >
                                    {{ t.cashPayment }}
                                </p>

                                <p class="text-xs text-gray-600">
                                    {{ t.cashPaymentDescription }}
                                </p>
                            </div>

                            <div
                                v-if="form.payment_method === 'cash'"
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 shrink-0"
                            >
                                <Check class="h-3 w-3 text-white" />
                            </div>
                        </label>

                        <p
                            v-if="form.errors.payment_method"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.payment_method }}
                        </p>
                    </div>

                    <!-- Manual payment proof -->
                    <div
                        v-if="['cash', 'upi'].includes(form.payment_method)"
                        class="rounded-2xl border p-4 sm:p-5"
                        :class="
                            form.payment_method === 'upi'
                                ? 'border-purple-200 bg-purple-50'
                                : 'border-green-200 bg-green-50'
                        "
                    >
                        <div
                            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <Upload
                                        class="h-5 w-5 shrink-0"
                                        :class="
                                            form.payment_method === 'upi'
                                                ? 'text-purple-700'
                                                : 'text-green-700'
                                        "
                                    />

                                    <h3
                                        class="text-sm font-semibold"
                                        :class="
                                            form.payment_method === 'upi'
                                                ? 'text-purple-900'
                                                : 'text-green-900'
                                        "
                                    >
                                        {{ t.paymentProof }}

                                        <span
                                            v-if="form.payment_method === 'upi'"
                                            class="text-red-600"
                                        >
                                            *
                                        </span>

                                        <span
                                            v-else
                                            class="font-normal text-gray-500"
                                        >
                                            (Optional)
                                        </span>
                                    </h3>
                                </div>

                                <p
                                    class="mt-1 text-xs leading-5"
                                    :class="
                                        form.payment_method === 'upi'
                                            ? 'text-purple-700'
                                            : 'text-green-700'
                                    "
                                >
                                    {{
                                        form.payment_method === "upi"
                                            ? t.paymentProofRequired
                                            : t.paymentProofOptional
                                    }}
                                </p>
                            </div>
                        </div>

                        <label
                            class="mt-4 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed bg-white p-4 sm:p-6 text-center transition"
                            :class="
                                form.errors.registration_payment_proof
                                    ? 'border-red-400'
                                    : form.payment_method === 'upi'
                                      ? 'border-purple-300 hover:border-purple-500'
                                      : 'border-green-300 hover:border-green-500'
                            "
                        >
                            <Upload
                                class="h-7 w-7"
                                :class="
                                    form.payment_method === 'upi'
                                        ? 'text-purple-500'
                                        : 'text-green-500'
                                "
                            />

                            <p class="mt-2 text-sm font-semibold text-gray-800">
                                {{
                                    paymentProofName ||
                                    (lang === "hi"
                                        ? "फाइल चुनें"
                                        : "Choose payment proof")
                                }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                JPG, JPEG, PNG, WEBP or PDF · Maximum 5 MB
                            </p>

                            <input
                                id="registration_payment_proof"
                                ref="paymentProofInput"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                class="sr-only"
                                @change="handlePaymentProofChange"
                            />
                        </label>

                        <div
                            v-if="form.registration_payment_proof"
                            class="mt-3 flex items-center justify-between rounded-xl border border-gray-200 bg-white px-3 sm:px-4 py-3 gap-2"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <Upload
                                    class="h-5 w-5 shrink-0 text-indigo-600"
                                />

                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm font-medium text-gray-800"
                                    >
                                        {{
                                            form.registration_payment_proof.name
                                        }}
                                    </p>

                                    <p class="text-[10px] text-gray-500">
                                        {{
                                            (
                                                form.registration_payment_proof
                                                    .size /
                                                1024 /
                                                1024
                                            ).toFixed(2)
                                        }}
                                        MB
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="rounded-lg p-2 text-red-500 hover:bg-red-50 shrink-0"
                                @click="removePaymentProof"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p
                            v-if="form.errors.registration_payment_proof"
                            class="mt-2 text-xs font-medium text-red-600"
                        >
                            {{ form.errors.registration_payment_proof }}
                        </p>
                    </div>

                    <!-- Declaration -->
                    <div
                        class="p-3 sm:p-4 bg-amber-50 rounded-xl border border-amber-100"
                    >
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                required
                                class="mt-1 text-indigo-600 focus:ring-indigo-500 rounded shrink-0"
                            />

                            <div>
                                <p
                                    class="text-xs sm:text-sm text-gray-700 leading-relaxed"
                                >
                                    {{ t.declaration }}
                                </p>

                                <button
                                    type="button"
                                    class="mt-2 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-800 underline underline-offset-2"
                                    @click.stop.prevent="policyModalOpen = true"
                                >
                                    {{
                                        props.lang === "hi"
                                            ? "विद्यागुरू नियमावली पढ़ें"
                                            : "Read VidyaGuru Rules & Regulations"
                                    }}
                                </button>
                            </div>
                        </label>
                    </div>

                    <!-- Payment Error -->
                    <div
                        v-if="paymentError"
                        class="p-3 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2"
                    >
                        <AlertCircle
                            class="w-4 h-4 text-red-500 flex-shrink-0"
                        />
                        <p class="text-sm text-red-600">{{ paymentError }}</p>
                    </div>
                </div>

                <!-- Persistent footer error notice -->
                <button
                    v-if="validationSummary.length"
                    type="button"
                    class="sticky bottom-3 z-10 flex w-full items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-3 sm:px-4 py-3 text-left shadow-lg"
                    @click="scrollToValidationSummary"
                >
                    <span class="flex min-w-0 items-center gap-2">
                        <AlertCircle class="h-5 w-5 shrink-0 text-red-600" />
                        <span class="min-w-0">
                            <span
                                class="block text-sm font-semibold text-red-800"
                            >
                                {{ validationSummary.length }}
                                {{
                                    lang === "hi"
                                        ? "त्रुटियाँ बाकी हैं"
                                        : validationSummary.length === 1
                                          ? "error remains"
                                          : "errors remain"
                                }}
                            </span>
                            <span class="block truncate text-xs text-red-600">
                                {{ validationSummary[0]?.label }}:
                                {{ validationSummary[0]?.message }}
                            </span>
                        </span>
                    </span>
                    <span class="shrink-0 text-xs font-semibold text-red-700">
                        {{ lang === "hi" ? "सभी देखें" : "View all" }}
                    </span>
                </button>

                <!-- Navigation Buttons -->
                <div
                    class="flex items-center justify-between pt-2 sm:pt-4 gap-3"
                >
                    <button
                        v-if="currentStep > 1"
                        type="button"
                        @click="prevStep"
                        class="flex items-center gap-2 px-4 sm:px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                    >
                        <ChevronLeft class="w-4 h-4" />
                        <span class="hidden sm:inline">{{ t.previous }}</span>
                    </button>
                    <div v-else></div>

                    <button
                        v-if="currentStep < totalSteps"
                        type="button"
                        @click="nextStep"
                        class="flex items-center gap-2 px-4 sm:px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors"
                    >
                        <span class="hidden sm:inline">{{ t.next }}</span>
                        <ChevronRight class="w-4 h-4" />
                    </button>

                    <button
                        v-else
                        type="submit"
                        :disabled="isProcessing"
                        class="flex items-center gap-2 px-5 sm:px-6 py-2.5 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span v-if="isProcessing">Processing...</span>
                        <span v-else>
                            <span v-if="form.payment_method === 'razorpay'">
                                {{ t.payNow }}
                            </span>

                            <span v-else-if="form.payment_method === 'upi'">
                                {{
                                    lang === "hi"
                                        ? "UPI भुगतान जमा करें"
                                        : "Submit UPI Payment"
                                }}
                            </span>

                            <span v-else>
                                {{ t.submitApplication }}
                            </span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <Modal
        :show="policyModalOpen"
        max-width="2xl"
        @close="policyModalOpen = false"
    >
        <div class="max-h-[85vh] flex flex-col">
            <!-- Header -->
            <div
                class="flex items-center justify-between gap-4 px-5 py-4 border-b border-gray-200"
            >
                <div>
                    <h2 class="text-lg font-bold text-gray-900">
                        {{
                            props.lang === "hi"
                                ? "विद्यागुरू नियमावली"
                                : "VidyaGuru Rules & Regulations"
                        }}
                    </h2>

                    <p class="text-xs text-gray-500 mt-1">
                        {{
                            props.lang === "hi"
                                ? "छात्रावास में रहने वाले सभी छात्राओं के लिए नियम एवं शर्तें"
                                : "Rules and conditions applicable to all hostel residents"
                        }}
                    </p>
                </div>

                <button
                    type="button"
                    class="text-gray-400 hover:text-gray-700 text-xl"
                    @click="policyModalOpen = false"
                >
                    ×
                </button>
            </div>

            <!-- Policy Content -->
            <div class="overflow-y-auto p-5">
                <!-- Hindi Policy -->
                <div>
                    <p class="text-sm text-gray-700 leading-relaxed mb-5">
                        प्रिय छात्रा,<br /><br />
                        यह छात्रावास, घर से दूर आपका घर विद्यागुरु मंदिर है।
                    </p>

                    <ul class="space-y-4 text-sm text-gray-700 leading-relaxed">
                        <li>
                            छात्रावास में अनुशासन एवं स्वच्छता बनाए रखना
                            अनिवार्य है।
                        </li>

                        <li>
                            जब भी छात्रा बाहर जाए या छात्रावास में वापस आए,
                            बायोमेट्रिक मशीन पर थंब लगाना अनिवार्य है।
                        </li>

                        <li>
                            प्रत्येक छात्रा को रात्रि 8:30 बजे तक छात्रावास में
                            प्रवेश कर रजिस्टर पर एंट्री करना अनिवार्य है। विशेष
                            परिस्थिति में छात्रावास प्रबंधक की अनुमति से रात्रि
                            9:00 बजे तक प्रवेश किया जा सकेगा।
                        </li>

                        <li>
                            प्रत्येक छात्रा को सूर्यास्त के पूर्व भोजन करना
                            होगा। केवल वही छात्राएं सूर्यास्त के बाद भोजन कर
                            सकती हैं जो कोचिंग या कॉलेज से देर से आती हैं।
                            मार्केट आदि कार्य से बाहर जाने पर सूर्यास्त के बाद
                            भोजन उपलब्ध नहीं होगा।
                        </li>

                        <li>
                            छात्रा अपने कक्ष में हीटर, प्रेस, केटल, म्यूजिक
                            सिस्टम या किसी भी अन्य इलेक्ट्रॉनिक वस्तु का उपयोग
                            नहीं करेगी। ऐसा करने पर ₹1,000 का दण्ड लगाया जाएगा
                            तथा उपकरण जब्त कर लिया जाएगा। गलती दोबारा होने पर
                            छात्रावास से निष्कासित किया जा सकता है।
                        </li>

                        <li>
                            कक्ष में अभिभावक, मित्र या अन्य किसी व्यक्ति को जाने
                            या ठहरने की अनुमति नहीं है।
                        </li>

                        <li>
                            ऑनलाइन भोजन, पिज्जा, नूडल्स आदि छात्रावास में
                            मंगवाना और खाना पूर्णतः वर्जित है।
                        </li>

                        <li>
                            लहसुन, प्याज और आलू से बनी प्रतिबंधित खाद्य सामग्री
                            छात्रावास में लाना या खाना वर्जित है। ऐसी वस्तु
                            मिलने पर ₹300 प्रति नग या पैकेट का दण्ड लगाया जा
                            सकता है।
                        </li>

                        <li>
                            भोजनशाला से कमरे में खाद्य सामग्री या बर्तन ले जाने
                            की अनुमति नहीं है। बर्तन पाए जाने पर ₹50 प्रति बर्तन
                            दण्ड लगाया जाएगा।
                        </li>

                        <li>
                            प्रत्येक छात्रा को संध्या कालीन कक्षा में उपस्थित
                            होना अनिवार्य है। विशेष कारण होने पर छात्रावास
                            प्रबंधक से पूर्व अनुमति लेना आवश्यक है।
                        </li>

                        <li>
                            रविवार के दिन सामूहिक पूजन अनिवार्य है। पूजन के लिए
                            सुबह 9:00 बजे से 9:15 बजे तक मंदिर पहुंचना आवश्यक
                            है।
                        </li>

                        <li>
                            प्रत्येक छात्रा को VIP नियमावली का पालन करना
                            अनिवार्य है।
                        </li>

                        <li>
                            छात्रावास छोड़ने के एक माह पूर्व लिखित रूप में सूचना
                            देना अनिवार्य है। अन्यथा वापसी योग्य जमा राशि (कॉशन
                            मनी) देय नहीं होगी।
                        </li>

                        <li>
                            छात्रावास शुल्क प्रत्येक माह की 1 से 5 तारीख के बीच
                            जमा करना अनिवार्य है। 6 तारीख से ₹50 विलम्ब शुल्क
                            लगाया जाएगा।
                        </li>

                        <li>
                            यदि कोई छात्रा शाम का भोजन बाहर करती है तो उसकी
                            सूचना उसी दिन दोपहर 3 बजे तक देना आवश्यक है।
                        </li>

                        <li>
                            छात्रावास परिसर में शराब, ड्रग्स, मांसाहारी भोजन,
                            सिगरेट, तंबाकू या अन्य किसी निषिद्ध उत्पाद का सेवन
                            पूर्णतः वर्जित है। ऐसा पाए जाने पर छात्रा को बिना
                            सूचना और बिना वापसी योग्य राशि दिए तत्काल छात्रावास
                            से निष्कासित किया जा सकता है।
                        </li>

                        <li>
                            रैगिंग, मारपीट, छेड़छाड़ या किसी भी व्यक्ति के साथ
                            दुर्व्यवहार की गतिविधि में संलग्न होने की शिकायत
                            मिलने पर अनुशासनात्मक कार्रवाई की जाएगी तथा
                            छात्रावास प्रभारी द्वारा उचित निर्णय लिया जाएगा।
                        </li>

                        <li>
                            छात्रावास परिसर के बाहर छात्रा के साथ किसी भी
                            दुर्घटना, दुराचरण, मेल-मिलाप या शैक्षणिक संस्था में
                            अनुपस्थित रहने आदि की जिम्मेदारी छात्रावास प्रबंधन
                            की नहीं होगी। ऐसी स्थिति में छात्रा अथवा उसके
                            अभिभावक स्वयं जिम्मेदार होंगे।
                        </li>

                        <li>
                            किसी भी पिछली बीमारी या चोट के बारे में छात्रावास
                            प्रबंधन को सूचित करना अनिवार्य है।
                        </li>

                        <li>
                            छात्रावास छोड़ने पर छात्रावास द्वारा प्रदान की गई
                            सभी वस्तुएं उचित स्थिति में वापस करनी होंगी, अन्यथा
                            उनका मूल्य छात्रा द्वारा वहन किया जाएगा।
                        </li>

                        <li>
                            अपने निजी सामान की देखभाल करना छात्रा की स्वयं की
                            जिम्मेदारी है। किसी भी नुकसान के लिए छात्रावास
                            प्रबंधक जिम्मेदार नहीं होगा।
                        </li>

                        <li>
                            छात्रावास कर्मचारियों के साथ उचित व्यवहार करना
                            अनिवार्य है। अन्यथा अनुशासनात्मक कार्रवाई की जा सकती
                            है।
                        </li>

                        <li>
                            छात्रा अपने कमरे में ताला नहीं लगा सकती है। बाहर
                            जाते समय अपनी व्यक्तिगत अलमारी में ताला लगाया जा
                            सकता है।
                        </li>

                        <li>
                            छात्रा अपने कक्ष की दीवारों पर किसी भी प्रकार की
                            तस्वीरें या पोस्टर नहीं लगा सकती है।
                        </li>

                        <li>
                            छात्रावास प्रबंधक किसी भी समय किसी भी छात्रा के
                            सामान की जांच कर सकते हैं।
                        </li>

                        <li>
                            छात्रावास प्रबंधक को नियमावली में परिवर्तन करने का
                            पूर्ण अधिकार है।
                        </li>

                        <li>
                            नियमों का पालन न करने या अनुशासनहीनता बढ़ने पर
                            छात्रावास प्रबंधक के निर्देशानुसार छात्रा को तत्काल
                            छात्रावास खाली करना होगा।
                        </li>
                    </ul>

                    <div
                        class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-xl"
                    >
                        <p
                            class="text-sm font-medium text-gray-800 leading-relaxed"
                        >
                            मैंने बिना किसी दबाव के सभी नियमों और नियमावली को
                            अपने पूर्ण मनोयोग से पढ़ा है और मैं उन्हें हृदय से
                            स्वीकार करती हूं।
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-5 py-4 border-t border-gray-200 flex justify-end">
                <button
                    type="button"
                    class="px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 text-white hover:bg-indigo-700"
                    @click="policyModalOpen = false"
                >
                    {{ props.lang === "hi" ? "समझ गया" : "I Understand" }}
                </button>
            </div>
        </div>
    </Modal>
</template>
