<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Weapon;
use App\Services\Revista\RevistaAcceptanceService;
use App\Services\RevistaArmasScopeService;
use App\Services\WeaponPhotoStagingService;
use Illuminate\Http\Request;

class RevistaPhotoReviewController extends Controller
{
    public function __construct(
        private readonly WeaponPhotoStagingService $stagingService,
        private readonly RevistaArmasScopeService $scopeService,
        private readonly RevistaAcceptanceService $acceptance,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function approve(Request $request, Weapon $weapon, User $fieldUser)
    {
        $this->assertReview($request->user(), $weapon, $fieldUser);
        $report = $this->acceptance->acceptOne($request->user(), $fieldUser, $weapon);
        $message = __('Fotos aceptadas. Se generó el informe.');

        if ($request->expectsJson()) {
            session()->flash('status', $message);
            session()->flash('revista_reports', [$report->id]);

            return response()->json(['ok' => true, 'message' => $message, 'report_id' => $report->id]);
        }

        return back()->with('status', $message)->with('revista_reports', [$report->id]);
    }

    public function reject(Request $request, Weapon $weapon, User $fieldUser)
    {
        $this->assertReview($request->user(), $weapon, $fieldUser);
        $this->stagingService->reject($request->user(), $fieldUser, $weapon);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('Fotos en revisión eliminadas.')]);
        }

        return back()->with('status', __('Fotos en revisión eliminadas.'));
    }

    private function assertReview(User $actor, Weapon $weapon, User $fieldUser): void
    {
        abort_unless($fieldUser->isField(), 404);

        if (! $this->scopeService->canStaffManageWeapon($actor, $weapon)) {
            abort(403);
        }

        abort_unless($fieldUser->fieldWeapons()->where('weapons.id', $weapon->id)->exists(), 404);
    }
}
