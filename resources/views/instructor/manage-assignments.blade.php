<x-layout :footer="true">
    <div class="py-12 px-4 sm:px-6 lg:px-16">
        <x-back-link :href="route('instructor.courses.manage', $course)" class="mb-6 inline-flex" />

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
            <div>
                <div class="flex items-center gap-4 mb-2">
                    <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-2xl shadow-sm">
                        <i class="fas fa-file-signature"></i>
                    </div>
                    <x-header class="my-0">Assignments</x-header>
                </div>
                <div class="flex items-center gap-2">
                    <span class="bg-primary/5 text-primary text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                        Course Code: #{{ $course->coursej_code }}
                    </span>
                    <span class="text-gray-400">·</span>
                    <p class="text-gray-600 font-medium">{{ $course->name }}</p>
                </div>
            </div>

            <div class="flex gap-3">
                <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl bg-tea-green/30 text-green-600 flex items-center justify-center">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-tight">Total Submitted</p>
                        <p class="text-xl font-extrabold text-gray-900">{{ $totalSubmitted }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            @if($assignments->count() > 0)
                <div class="grid grid-cols-12 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gray-400">
                    <div class="col-span-12 md:col-span-6">Assignment Details</div>
                    <div class="hidden md:block md:col-span-3 text-center">Submissions</div>
                    <div class="hidden md:block md:col-span-3 text-right">Actions</div>
                </div>

                @foreach($assignments as $assignment)
                    <div class="group bg-white rounded-3xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition duration-300">
                        <div class="grid grid-cols-12 items-center gap-4">
                            <div class="col-span-12 md:col-span-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-primary/5 text-primary flex items-center justify-center shrink-0">
                                        <i class="fas fa-file-alt text-xl"></i>
                                    </div>
                                    <div>
                                        <p class="text-lg font-extrabold text-gray-900 group-hover:text-primary transition-colors">
                                            {{ $assignment->content_name }}
                                        </p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <p class="text-sm text-gray-500 line-clamp-1">{{ $assignment->content_information }}</p>
                                            @if($assignment->due_at && $assignment->due_at->isPast())
                                                <span class="shrink-0 bg-red-50 text-red-600 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider border border-red-100">
                                                    Closed for submission
                                                </span>
                                            @else
                                                <span class="shrink-0 bg-red-200/15 text-green-500 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider">
                                                    Open for submission
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-span-6 md:col-span-3 text-center">
                                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-gray-50 text-gray-700 text-sm font-bold border border-gray-100">
                                    <i class="fas fa-users text-gray-400"></i>
                                    {{ $assignment->assignments_count }} Submissions
                                </div>
                            </div>

                            <div class="col-span-6 md:col-span-3 flex justify-end">
                                <a href="{{ route('instructor.courses.assignment.students', [$course, $assignment]) }}" class="hover:cursor-pointer px-6 py-2.5 rounded-xl bg-primary text-white font-bold text-sm hover:opacity-90 shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2 group-hover:scale-105">
                                    <i class="fas fa-user-graduate text-xs"></i>
                                    View Students
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="mt-8">
                    {{ $assignments->links() }}
                </div>
            @else
                <div class="py-20 text-center bg-white rounded-3xl border border-dashed border-gray-200">
                    <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-inbox text-3xl text-gray-300"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">No assignments created</h3>
                    <p class="text-gray-500 max-w-xs mx-auto">Assignments added to course sections will appear here.</p>
                </div>
            @endif
        </div>
    </div>
</x-layout>
