<x-layout :footer="true">
    <div class="py-12 px-4 sm:px-6 lg:px-16">
        <x-back-link :href="route('instructor.courses.assignments', $course)" class="mb-6 inline-flex" />

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
            <div>
                <div class="flex items-center gap-4 mb-2">
                    <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-2xl shadow-sm">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <x-header class="my-0">Student Submissions</x-header>
                </div>
                <div class="flex items-center gap-2">
                    <span class="bg-primary/5 text-primary text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                        Assignment: {{ $assignment->content_name }}
                    </span>
                    <span class="text-gray-400">·</span>
                    <p class="text-gray-600 font-medium">{{ $course->name }}</p>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            @if($students->count() > 0)
                <div class="grid grid-cols-12 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gray-400">
                    <div class="col-span-12 md:col-span-5">Student Information</div>
                    <div class="hidden md:block md:col-span-2 text-center">Submitted</div>
                    <div class="hidden md:block md:col-span-2 text-center">Status</div>
                    <div class="hidden md:block md:col-span-3 text-right">Actions</div>
                </div>

                @foreach($students as $student)
                    @php
                        $submission = $student->assignmentSubmissions->first();
                    @endphp
                    <div class="group bg-white rounded-3xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition duration-300">
                        <div class="grid grid-cols-12 items-center gap-4">
                            <div class="col-span-12 md:col-span-5">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 shrink-0">
                                        <i class="fas fa-user text-xl"></i>
                                    </div>
                                    <div>
                                        <p class="text-lg font-extrabold text-gray-900 group-hover:text-primary transition-colors">
                                            {{ $student->first_name }} {{ $student->last_name }}
                                        </p>
                                        <p class="text-sm text-gray-500">{{ $student->email }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-span-6 md:col-span-2 text-center">
                                @if($submission)
                                    <p class="text-sm font-bold text-gray-900">{{ $submission->created_at->format('M d, Y') }}</p>
                                    <p class="text-xs text-gray-400">{{ $submission->created_at->format('h:i A') }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-300">—</p>
                                @endif
                            </div>

                            <div class="col-span-6 md:col-span-2 flex justify-center">
                                @if($submission)
                                    @if($submission->grade)
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-tea-green text-green-700 text-xs font-bold shadow-sm">
                                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                                            Graded
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold shadow-sm border border-amber-100">
                                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                                            Pending
                                        </div>
                                    @endif
                                @else
                                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gray-50 text-gray-400 text-xs font-bold border border-gray-100">
                                        Not Submitted
                                    </div>
                                @endif
                            </div>

                            <div class="col-span-12 md:col-span-3 flex justify-end gap-2">
                                @if($submission)
                                    <button class="hover:cursor-pointer flex-1 md:flex-none px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-bold text-sm hover:bg-gray-50 transition-colors flex items-center justify-center gap-2">
                                        <i class="fas fa-eye text-xs text-gray-400"></i>
                                        View
                                    </button>
                                    <button class="hover:cursor-pointer flex-1 md:flex-none px-6 py-2.5 rounded-xl bg-primary text-white font-bold text-sm hover:opacity-90 shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2 group-hover:scale-105">
                                        <i class="fas fa-pen-nib text-xs"></i>
                                        {{ $submission->grade ? 'Re-grade' : 'Grade' }}
                                    </button>
                                @else
                                    <button disabled class="opacity-50 cursor-not-allowed flex-1 md:flex-none px-6 py-2.5 rounded-xl bg-gray-100 text-gray-400 font-bold text-sm flex items-center justify-center gap-2">
                                        <i class="fas fa-clock text-xs"></i>
                                        Awaiting
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="mt-8">
                    {{ $students->links() }}
                </div>
            @else
                <div class="py-20 text-center bg-white rounded-3xl border border-dashed border-gray-200">
                    <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-users text-3xl text-gray-300"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">No students enrolled</h3>
                    <p class="text-gray-500 max-w-xs mx-auto">Students enrolled in this course will appear here.</p>
                </div>
            @endif
        </div>
    </div>
</x-layout>
