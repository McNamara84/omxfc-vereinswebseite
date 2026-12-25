<?php

namespace App\Http\Controllers;

use App\Models\ThreeDModel;
use App\Services\RewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ThreeDModelController extends Controller
{
    public function __construct(
        private readonly RewardService $rewardService,
    ) {}

    /**
     * 3D-Datei herunterladen (Reward-geschützt).
     */
    public function download(ThreeDModel $threeDModel): StreamedResponse|RedirectResponse
    {
        $threeDModel->loadMissing('reward');

        if ($threeDModel->reward && ! $this->rewardService->hasUnlockedRewardId(Auth::user(), $threeDModel->reward->id)) {
            return redirect()->route('3d-modelle.show', $threeDModel)
                ->withErrors(['reward' => 'Du musst dieses 3D-Modell zuerst freischalten.']);
        }

        if (! Storage::disk('private')->exists($threeDModel->file_path)) {
            return redirect()->route('3d-modelle.show', $threeDModel)
                ->withErrors(['reward' => 'Die 3D-Datei existiert nicht mehr.']);
        }

        $filename = Str::slug($threeDModel->name, '-').'.'.$threeDModel->file_format;

        return Storage::disk('private')->download($threeDModel->file_path, $filename, [
            'Content-Type' => $this->getMimeType($threeDModel->file_format),
        ]);
    }

    /**
     * 3D-Datei für Three.js Viewer streamen (Reward-geschützt).
     */
    public function preview(ThreeDModel $threeDModel): StreamedResponse|RedirectResponse
    {
        $threeDModel->loadMissing('reward');

        if ($threeDModel->reward && ! $this->rewardService->hasUnlockedRewardId(Auth::user(), $threeDModel->reward->id)) {
            return redirect()->route('3d-modelle.show', $threeDModel)
                ->withErrors(['reward' => 'Du musst dieses 3D-Modell zuerst freischalten.']);
        }

        if (! Storage::disk('private')->exists($threeDModel->file_path)) {
            abort(404, 'Die 3D-Datei existiert nicht mehr.');
        }

        return Storage::disk('private')->response($threeDModel->file_path, null, [
            'Content-Type' => $this->getMimeType($threeDModel->file_format),
        ]);
    }

    /**
     * MIME-Type für 3D-Dateiformate ermitteln.
     */
    private function getMimeType(string $format): string
    {
        return match ($format) {
            'stl' => 'model/stl',
            'obj' => 'text/plain',
            'fbx' => 'application/octet-stream',
            default => 'application/octet-stream',
        };
    }
}
