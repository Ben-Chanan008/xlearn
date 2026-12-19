<x-layout :footer="true">
    <div class="py-12">
        <div class="mb-10">
            <p class="text-sm font-bold uppercase tracking-widest text-golden">Courses</p>
            <h1 class="mt-2 text-4xl font-extrabold text-gray-900">Find your next course</h1>
            <p class="mt-2 text-gray-600">
                Browse everything on xlearn.
                @guest
                    <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Sign in</a> when you're ready to enroll.
                @endguest
            </p>
        </div>

        <x-live-search placeholder="Search courses..." />

        <x-course-list :courses="$courses" />
    </div>
</x-layout>
