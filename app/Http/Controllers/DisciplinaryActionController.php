<?php

namespace App\Http\Controllers;

use App\Models\DisciplinaryAction;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DisciplinaryActionController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $actions = DisciplinaryAction::with('resident')->orderByDesc('incident_date')->paginate(20);

        $stats = [
            'open' => DisciplinaryAction::where('status', 'open')->count(),
            'resolved' => DisciplinaryAction::where('status', 'resolved')->count(),
        ];

        return Inertia::render('Disciplinary/Index', [
            'actions' => $actions,
            'stats' => $stats,
            'residents' => Resident::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'resident_code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => 'required|exists:residents,id',
            'incident_date' => 'required|date',
            'description' => 'required|string',
            'warning_level' => 'required|in:verbal,written,final,suspension,expulsion',
            'action_taken' => 'nullable|string',
            'incident_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        if ($request->hasFile('incident_proof')) {
            $validated['incident_proof'] = $request->file('incident_proof')->store('disciplinary-proofs', 'public');
        }

        $validated['status'] = 'open';
        $validated['created_by'] = $request->user()?->id;

        DisciplinaryAction::create($validated);

        return back()->with('success', 'Disciplinary record created.');
    }

    public function update(Request $request, DisciplinaryAction $disciplinaryAction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:open,resolved,closed',
            'incident_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        // Only update incident_proof if a new file was uploaded
        if ($request->hasFile('incident_proof')) {
            // Delete old proof if exists
            if ($disciplinaryAction->incident_proof && Storage::disk('public')->exists($disciplinaryAction->incident_proof)) {
                Storage::disk('public')->delete($disciplinaryAction->incident_proof);
            }
            $validated['incident_proof'] = $request->file('incident_proof')->store('disciplinary-proofs', 'public');
        } else {
            // Remove incident_proof from validated data to prevent clearing existing proof
            unset($validated['incident_proof']);
        }

        $disciplinaryAction->update($validated);

        return back()->with('success', 'Record updated.');
    }

    public function downloadProof(DisciplinaryAction $disciplinaryAction): RedirectResponse|BinaryFileResponse
    {
        if (!$disciplinaryAction->incident_proof || !Storage::disk('public')->exists($disciplinaryAction->incident_proof)) {
            return back()->with('error', 'No proof file found.');
        }

        return response()->download(
            Storage::disk('public')->path($disciplinaryAction->incident_proof),
            basename($disciplinaryAction->incident_proof)
        );
    }
}