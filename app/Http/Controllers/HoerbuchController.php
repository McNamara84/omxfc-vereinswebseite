<?php

namespace App\Http\Controllers;

use App\Http\Requests\AudiobookPreviousSpeakerRequest;
use App\Models\AudiobookRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;

class HoerbuchController extends Controller
{
    private function latestSpeakersForNames($names): array
    {
        $names = collect($names)->filter()->unique();
        if ($names->isEmpty()) {
            return [];
        }

        return AudiobookRole::useIndex('audiobook_roles_name_user_speaker_index')
            ->whereIn('name', $names)
            ->where(fn ($q) => $q->whereNotNull('user_id')->orWhereNotNull('speaker_name'))
            ->with('user')
            ->orderByDesc('id')
            ->orderBy('name')
            ->get()
            ->groupBy('name')
            ->map(fn ($r) => $r->first()->user?->name ?? $r->first()->speaker_name)
            ->toArray();
    }

    /**
     * Gibt den bisherigen Sprecher einer Rolle zurück.
     */
    #[Middleware('hoerbuch-manage')]
    public function previousSpeaker(AudiobookPreviousSpeakerRequest $request): JsonResponse
    {
        $name = $request->validated()['name'];
        $speakers = $this->latestSpeakersForNames([$name]);

        return response()->json([
            'speaker' => $speakers[$name] ?? null,
        ]);
    }

    /**
     * Aktualisiert den Upload-Status einer Rolle.
     */
    #[Middleware('hoerbuch-manage')]
    public function updateRoleUploaded(Request $request, AudiobookRole $role): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'uploaded' => ['required', 'boolean'],
        ]);

        $role->update(['uploaded' => (bool) $validated['uploaded']]);

        if ($request->wantsJson()) {
            return response()->json([
                'uploaded' => $role->uploaded,
            ]);
        }

        return back()->with('status', 'Upload-Status wurde aktualisiert.');
    }
}
