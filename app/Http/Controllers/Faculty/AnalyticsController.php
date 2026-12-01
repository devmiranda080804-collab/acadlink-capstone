<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Support\AcademicTerm;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics)
    {
        $facultyId = auth()->id();
        $program = auth()->user()->programCodes();
        $schoolYear = $request->query('school_year') ?: AcademicTerm::currentSchoolYear();
        $semester = $request->query('semester') ?: AcademicTerm::currentSemester();

        // Only the shared courses this faculty member teaches.
        $coordination = $analytics->courseCoordinationStatusReport($program, $schoolYear, $semester);
        $coordination['courses'] = array_values(array_filter($coordination['courses'], fn ($c) => in_array(auth()->user()->name, $c['faculty'], true)));

        return view('faculty.analytics', [
            'schoolYear'  => $schoolYear,
            'semester'    => $semester,
            'schoolYears' => AcademicTerm::selectableSchoolYears(),
            'semesters'   => AcademicTerm::semesters(),
            'compliance'   => $analytics->complianceReport($program, $facultyId, $schoolYear, $semester),
            'coverage'     => $analytics->assessmentCoverageReport($program, $facultyId, $schoolYear, $semester),
            'trends'       => $analytics->monthlyTrends($program, $facultyId, $schoolYear, $semester),
            'filing'       => $analytics->courseFilingStatus($program, $facultyId, $schoolYear, $semester),
            'counts'       => $analytics->termCounts($program, $facultyId, $schoolYear, $semester),
            'coordination' => $coordination,
            'activity'     => $analytics->facultyActivitySummary($program, $facultyId, $schoolYear, $semester),
        ]);
    }
}
