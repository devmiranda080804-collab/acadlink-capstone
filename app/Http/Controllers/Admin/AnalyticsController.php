<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\AnalyticsService;
use App\Support\AcademicTerm;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics)
    {
        $program = $request->query('program') ?: null;
        $programs = Course::query()->select('program')->distinct()->orderBy('program')->pluck('program');
        $schoolYear = $request->query('school_year') ?: AcademicTerm::currentSchoolYear();
        $semester = $request->query('semester') ?: AcademicTerm::currentSemester();

        return view('admin.analytics', [
            'programs'     => $programs,
            'selectedProgram' => $program,
            'schoolYear'  => $schoolYear,
            'semester'    => $semester,
            'schoolYears' => AcademicTerm::selectableSchoolYears(),
            'semesters'   => AcademicTerm::semesters(),
            'compliance'   => $analytics->complianceReport($program, null, $schoolYear, $semester),
            'coverage'     => $analytics->assessmentCoverageReport($program, null, $schoolYear, $semester),
            'trends'       => $analytics->monthlyTrends($program, null, $schoolYear, $semester),
            'filing'       => $analytics->courseFilingStatus($program, null, $schoolYear, $semester),
            'activity'     => $analytics->facultyActivitySummary($program, null, $schoolYear, $semester),
            'coordination' => $analytics->courseCoordinationStatusReport($program, $schoolYear, $semester),
        ]);
    }
}
