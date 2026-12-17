<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // A few real courses for the landing page; the section hides when there are none
        $courses = Course::published()
            ->with('owner')
            ->withCount('students')
            ->latest()
            ->take(3)
            ->get();

        // Drop a photo at public/images/landing-hero.jpg to replace the illustration
        $heroImage = file_exists(public_path('images/landing-hero.jpg')) ? 'images/landing-hero.jpg' : null;

        return view('welcome', compact('courses', 'heroImage'));
    }
}
