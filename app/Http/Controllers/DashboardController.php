<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): RedirectResponse|View
    {
        $user = auth()->user();
        $user->loadMissing('assignedRoles');

        if ($user->needsProductHub()) {
            return view('dashboards.product-hub', [
                'clinicalRoute' => $user->clinicalHomeRoute(),
                'hasCourses' => $user->hasCoursesProduct(),
                'hasClinical' => $user->hasClinicalProduct(),
            ]);
        }

        if ($user->hasCoursesProduct() && ! $user->hasClinicalProduct()) {
            return redirect()->route('courses.index');
        }

        if ($user->hasClinicalProduct()) {
            if ($user->needsClinicalChooser()) {
                return redirect()->route('clinical.home');
            }

            return redirect()->route($user->singleClinicalRoute());
        }

        abort(403, 'No portal Role is assigned to this account.');
    }
}
