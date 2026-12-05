<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClinicalHomeController extends Controller
{
    public function __invoke(): RedirectResponse|View
    {
        $user = auth()->user();
        $user->loadMissing('assignedRoles');

        if (! $user->hasClinicalProduct()) {
            abort(403);
        }

        if ($user->needsClinicalChooser()) {
            return view('dashboards.clinical-chooser', [
                'destinations' => $user->clinicalDestinations(),
                'showHubLink' => $user->needsProductHub(),
            ]);
        }

        return redirect()->route($user->singleClinicalRoute() ?? 'dashboard');
    }
}
