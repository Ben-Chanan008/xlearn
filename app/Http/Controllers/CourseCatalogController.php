<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseCatalogController extends Controller
{
    /**
     * Published courses for anyone, signed in or not.
     */
    public function __invoke(Request $request)
    {
        $courses = Course::published()
            ->when($request->query('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->with('owner')
            ->withCount('students')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('course.index', compact('courses'));
    }
}
