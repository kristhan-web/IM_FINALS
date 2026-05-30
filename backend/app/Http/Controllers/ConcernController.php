<?php

namespace App\Http\Controllers;

use App\Models\Concern;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConcernController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/concerns
    //
    // Query params:
    //   ?staffId={id}   → concerns assigned to that staff member (staff dashboard)
    //   ?studentId={id} → concerns submitted by that student
    //   ?role=admin     → all concerns (admin dashboard)
    //   ?role=teacher   → all concerns (teacher dashboard)
    // ─────────────────────────────────────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $query = Concern::query()->with(['user', 'assignedStaff']);

        // Staff: only their assigned concerns
        if ($request->filled('staffId')) {
            $query->where('assigned_to', $request->staffId);
        }

        // Student: only their own submitted concerns
        elseif ($request->filled('studentId')) {
            $query->where('user_id', $request->studentId);
        }

        // Admin / Teacher: all concerns
        elseif (in_array($request->role, ['admin', 'teacher'])) {
            // no filter — return all
        }

        // Fallback: scope to the authenticated user's role
        else {
            $user = Auth::user();
            if ($user?->role === 'staff') {
                $query->where('assigned_to', $user->id);
            } elseif ($user?->role === 'student') {
                $query->where('user_id', $user->id);
            }
        }

        $concerns = $query->orderByDesc('created_at')->get();

        // Summary counts
        $summary = [
            'total'       => $concerns->count(),
            'pending'     => $concerns->whereIn('status', ['pending', 'assigned'])->count(),
            'in_progress' => $concerns->where('status', 'in_progress')->count(),
            'resolved'    => $concerns->where('status', 'resolved')->count(),
        ];

        return response()->json([
            'concerns' => $concerns->map(fn ($c) => $this->formatConcern($c)),
            'summary'  => $summary,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/concerns
    //
    // Student or teacher submits a new concern.
    // ─────────────────────────────────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category'    => 'nullable|string|max:100',
            'description' => 'required|string',
            'priority'    => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'attachment'  => 'nullable|string',
        ]);

        $concern = Concern::create([
            'user_id'     => Auth::id(),
            'title'       => $validated['title'],
            'category'    => $validated['category'] ?? null,
            'description' => $validated['description'],
            'priority'    => $validated['priority'] ?? 'medium',
            'attachment'  => $validated['attachment'] ?? null,
            'status'      => 'pending',
        ]);

        return response()->json([
            'message' => 'Concern submitted successfully.',
            'concern' => $this->formatConcern($concern->load('user')),
        ], 201);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PATCH /api/concerns
    //
    // Used by:
    //   Staff  → update status and/or remarks         { id, status, remarks }
    //   Admin  → assign staff, update status          { id, assignedTo }
    // ─────────────────────────────────────────────────────────────────────────
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'         => 'required|integer|exists:concerns,id',
            'status'     => ['nullable', Rule::in(['pending', 'assigned', 'in_progress', 'resolved', 'rejected'])],
            'remarks'    => 'nullable|string',
            'assignedTo' => 'nullable|integer|exists:users,id',
        ]);

        $concern = Concern::findOrFail($validated['id']);

        // Update status if provided
        if ($request->filled('status')) {
            $concern->status = $validated['status'];
        }

        // Update remarks if provided (including empty string to clear remarks)
        if ($request->has('remarks')) {
            $concern->remarks = $validated['remarks'];
        }

        // Assign or unassign staff (admin action)
        if ($request->has('assignedTo')) {
            $concern->assigned_to = $validated['assignedTo'] ?: null;

            // Auto-update status when assigning/unassigning
            if ($validated['assignedTo'] && ! $request->filled('status')) {
                $concern->status = 'in_progress';
            } elseif (! $validated['assignedTo'] && ! $request->filled('status')) {
                $concern->status = 'pending';
            }
        }

        $concern->save();

        return response()->json([
            'message' => 'Concern updated successfully.',
            'concern' => $this->formatConcern($concern->load(['user', 'assignedStaff'])),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/concerns/{id}
    //
    // Single concern detail view.
    // ─────────────────────────────────────────────────────────────────────────
    public function show(int $id): JsonResponse
    {
        $concern = Concern::with(['user', 'assignedStaff'])
            ->findOrFail($id);

        return response()->json([
            'concern' => $this->formatConcern($concern),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helper — shapes the Concern model into the JSON the frontend
    // expects. Matches the TypeScript Concern interface in page.tsx exactly.
    // ─────────────────────────────────────────────────────────────────────────
    private function formatConcern(Concern $concern): array
    {
        return [
            // Use string "C-{id}" format so frontend concern_id stays consistent
            'concern_id'   => 'C-' . $concern->id,
            'id'           => $concern->id,
            'title'        => $concern->title,
            'category'     => $concern->category ?? '',
            'description'  => $concern->description,
            'status'       => $concern->status,
            'priority'     => $concern->priority,
            'remarks'      => $concern->remarks ?? '',
            'attachment'   => $concern->attachment ?? null,
            'student_name' => $concern->user?->name ?? 'Unknown',
            'course'       => $concern->user?->course ?? '',
            'section'      => $concern->user?->section ?? '',
            'created_at'   => $concern->created_at?->toISOString(),
            'assignedTo'   => $concern->assigned_to,
        ];
    }
}