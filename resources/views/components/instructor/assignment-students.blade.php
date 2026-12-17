@push('scripts')
    <style>
        #gradingModal {
            opacity: 0;
            transform: scale(0.95);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: block; /* Override default dialog display to allow transitions */
            pointer-events: none;
            visibility: hidden;
            position: fixed;
            top: 50%;
            left: 50%;
            translate: -50% -50%;
        }

        #gradingModal[open] {
            opacity: 1;
            transform: scale(1);
            pointer-events: auto;
            visibility: visible;
        }

        #gradingModal::backdrop {
            opacity: 0;
            transition: opacity 0.3s ease;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(4px);
        }

        #gradingModal[open]::backdrop {
            opacity: 1;
        }
    </style>
    <script>
{{--        {{dd($legends)}}--}}
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('gradingModal');
            const studentNameEl = document.getElementById('modalStudentName');
            const submissionsListEl = document.getElementById('submissionsList');
            const downloadAllZipEl = document.getElementById('downloadAllZip');
            const gradingForm = document.getElementById('gradingForm');
            const gradeSelect = document.getElementById('gradeSelect');
            const gradeValueInput = document.getElementById('gradeValueInput');
            const feedbackInput = document.getElementById('feedbackInput');

            // Map grades to labels
            const legend = {{Js::from($legends)}};

            function updateGradeValue() {
                const selectedLabel = gradeSelect.value;
                const item = legend.find(l => l.label === selectedLabel);
                if (item) {
                    gradeValueInput.value = item.value;
                }
            }

            gradeSelect.addEventListener('change', updateGradeValue);

            function transitions(element, action) {
                if (action === 'open') {
                    element.showModal();
                    // Small delay to allow browser to register the showModal for backdrop transition
                    requestAnimationFrame(() => {
                        element.style.opacity = '1';
                        // element.style.transform = 'scale(1)';
                    });
                } else if (action === 'close') {
                    element.style.opacity = '0';
                    // element.style.transform = 'scale(0.95)';

                    // Wait for transition to finish before closing the dialog
                    const onTransitionEnd = (e) => {
                        if (e.propertyName === 'opacity') {
                            element.close();
                            element.removeEventListener('transitionend', onTransitionEnd);
                        }
                    };
                    element.addEventListener('transitionend', onTransitionEnd);
                }
            }

            // Handle opening modal
            document.querySelectorAll('.grade-button').forEach(button => {
                button.addEventListener('click', () => {
                    const student = JSON.parse(button.dataset.student);
                    const submissions = JSON.parse(button.dataset.submissions);
                    const firstSubmission = submissions[0] || {};

                    // Legend / Student Name
                    studentNameEl.textContent = `${student.first_name} ${student.last_name}`;

                    // Populate Files
                    submissionsListEl.innerHTML = '';
                    // Missed rows have no file to list
                    if (submissions.every(sub => !sub.assignment_file)) {
                        submissionsListEl.innerHTML = '<p class="p-4 bg-red-50 rounded-2xl border border-red-100 text-sm font-bold text-red-700"><i class="fas fa-ban mr-2"></i>Missed: nothing was submitted before the due date.</p>';
                    }
                    submissions.filter(sub => sub.assignment_file).forEach((sub, index) => {
                        const fileName = sub.assignment_file.split('/').pop();
                        // Encode each folder so characters like # or ? can't cut the URL short
                        const fileUrl = '/storage/' + sub.assignment_file.split('/').map(encodeURIComponent).join('/');

                        const fileDiv = document.createElement('div');
                        fileDiv.className = 'flex items-center justify-between p-4 bg-gray-50 rounded-2xl border border-gray-100 group/file hover:bg-white hover:shadow-sm transition-all';
                        fileDiv.innerHTML = `
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center text-primary shadow-sm">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900">${fileName}</p>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-widest font-bold">Submission #${index + 1}</p>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <a href="${fileUrl}" target="_blank" class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-gray-400 hover:text-primary hover:shadow-sm transition-all">
                                    <i class="fas fa-eye text-xs"></i>
                                </a>
                                <a href="${fileUrl}" download class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-gray-400 hover:text-primary hover:shadow-sm transition-all">
                                    <i class="fas fa-download text-xs"></i>
                                </a>
                            </div>
                        `;
                        submissionsListEl.appendChild(fileDiv);
                    });

                    // ZIP Download Link
                    if (submissions.length > 1) {
                        const zipUrl = `{{ route('instructor.submissions.download-zip', [$course, $assignment, ':studentId']) }}`.replace(':studentId', student.id);
                        downloadAllZipEl.href = zipUrl;
                        downloadAllZipEl.classList.remove('hidden');
                    } else {
                        downloadAllZipEl.classList.add('hidden');
                    }

                    // Form Setup
                    if (firstSubmission.id) {
                        console.log(firstSubmission);
                        const actionUrl = `{{ route('instructor.submissions.grade', [$course, ':submissionId']) }}`.replace(':submissionId', firstSubmission.id);
                        gradingForm.setAttribute('action', actionUrl);

                        if (firstSubmission.grade !== null) {
                            // Find the label matching the value
                            const item = legend.find(l => parseFloat(l.value) === parseFloat(firstSubmission.grade));
                            if (item) {
                                gradeSelect.value = item.label;
                                gradeValueInput.value = item.value;
                            } else {
                                gradeSelect.value = '';
                                gradeValueInput.value = firstSubmission.grade;
                            }
                        } else {
                            gradeSelect.selectedIndex = 0;
                            updateGradeValue();
                        }

                        feedbackInput.value = firstSubmission.feedback || '';
                    }

                    transitions(modal, 'open');
                });
            });

            // Handle closing modal
            document.querySelectorAll('.modal-close').forEach(button => {
                button.addEventListener('click', () => {
                    transitions(modal, 'close');
                });
            });

            // Close on clicking backdrop
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    transitions(modal, 'close');
                }
            });
        });
    </script>
@endpush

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
                    <div class="col-span-12 md:col-span-3">Student Information</div>
                    <div class="hidden md:block md:col-span-2 text-center">Due Date</div>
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
                            <div class="col-span-12 md:col-span-3">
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

                            <div class="col-span-4 md:col-span-2 text-center">
                                @if($assignment->due_at)
                                    <p class="text-sm font-bold text-primary"><i class="fas fa-calendar-day mr-1 text-xs"></i>{{ $assignment->due_at->format('M d, Y') }}</p>
                                    <p class="text-xs font-semibold text-primary/60">{{ $assignment->due_at->format('h:i A') }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-300">No due date</p>
                                @endif
                            </div>

                            <div class="col-span-4 md:col-span-2 text-center">
                                @if($submission && ! $submission->isMissed())
                                    <p class="text-sm font-bold text-gray-900">{{ $submission->created_at->format('M d, Y') }}</p>
                                    <p class="text-xs text-gray-400">{{ $submission->created_at->format('h:i A') }}</p>
                                @else
                                    <p class="text-sm font-bold text-gray-300">—</p>
                                @endif
                            </div>

                            <div class="col-span-4 md:col-span-2 flex justify-center">
                                @if($submission)
                                    @if($submission->isMissed())
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold shadow-sm border border-red-100">
                                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                            Missed · {{ (float) $submission->grade }}
                                        </div>
                                    @elseif($submission->grade !== null)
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
                                    @unless($submission->isMissed())
                                    <button
                                        class="grade-button hover:cursor-pointer flex-1 md:flex-none px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-bold text-sm hover:bg-gray-50 transition-colors flex items-center justify-center gap-2"
                                        data-student="{{ json_encode($student) }}"
                                        data-submissions="{{ json_encode($student->assignmentSubmissions) }}"
                                    >
                                        <i class="fas fa-eye text-xs text-gray-400"></i>
                                        View
                                    </button>
                                    @endunless
                                    <button
                                        class="grade-button hover:cursor-pointer flex-1 md:flex-none px-6 py-2.5 rounded-xl bg-primary text-white font-bold text-sm hover:opacity-90 shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2 group-hover:scale-105"
                                        data-student="{{ json_encode($student) }}"
                                        data-submissions="{{ json_encode($student->assignmentSubmissions) }}"
                                    >
                                        <i class="fas fa-pen-nib text-xs"></i>
                                        {{ $submission->grade !== null ? 'Re-grade' : 'Grade' }}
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

    <!-- Grading Modal -->
    <dialog
        id="gradingModal"
        class="relative w-full max-w-2xl bg-white rounded-[2.5rem] shadow-2xl overflow-hidden my-auto mx-auto p-0 backdrop:bg-gray-900/60 backdrop:backdrop-blur-sm"
    >
        <div class="p-8">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-black text-gray-900">Grade Submission</h2>
                    <p id="modalStudentName" class="text-gray-500 font-medium"></p>
                </div>
                <button type="button" class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center text-gray-400 hover:bg-gray-100 transition-colors modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="space-y-6">
                <!-- File Section -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-gray-400">Submitted Files</h3>
                        <a id="downloadAllZip" href="#" class="hidden text-xs font-bold text-primary hover:underline flex items-center gap-1">
                            <i class="fas fa-file-archive"></i>
                            Download All (ZIP)
                        </a>
                    </div>
                    <div id="submissionsList" class="space-y-2">
                        <!-- Files will be injected here via JS -->
                    </div>
                </div>

            {{--       Legend box         --}}
                <div>
                    <div class="mb-3">
                        <div class="flex justify-between">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-gray-400">Legend</h3>
                        </div>
                        <div class="shadow-lg border-2 overflow-x-auto min-w-full shrink-0 rounded-xl py-4 mt-4 space-x-3 flex flex-row items-left px-8 gap-2">
                            @foreach($legend as $item)
                                <div class="flex items-center shrink-0">
                                    <span class="font-bold text-xl" style="color: {{ $item['color'] }}"> {{ $item['label'] }} <i class="fas text-sm  fa-arrow-right-long"></i></span>
                                    <span class="font-bold text-shadow-2xs ml-3"> {{ $item['value'] }} </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Grading Form -->
                <form id="gradingForm" method="POST" class="space-y-4" action="#">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Grade</label>
                        <div class="relative">
                            <select
                                name="grade_label"
                                id="gradeSelect"
                                required
                                class="w-full px-5 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-primary/20 font-bold text-gray-900 appearance-none"
                            >
                                @foreach($legend as $item)
                                    <option value="{{ $item['label'] }}">{{ $item['label'] }} ({{ $item['value'] }})</option>
                                @endforeach
                            </select>
                            <div class="absolute right-5 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        <input type="hidden" name="grade" id="gradeValueInput">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Feedback</label>
                        <textarea
                            name="feedback"
                            id="feedbackInput"
                            rows="4"
                            class="w-full px-5 py-4 rounded-2xl bg-gray-50 border-none focus:ring-2 focus:ring-primary/20 font-medium text-gray-900"
                            placeholder="Provide feedback to the student..."
                        ></textarea>
                    </div>
                    <div class="pt-4 flex gap-3">
                        <button type="button" class="flex-1 py-4 rounded-2xl bg-gray-100 text-gray-600 font-bold hover:bg-gray-200 transition-colors modal-close">
                            Cancel
                        </button>
                        <button type="submit" class="flex-[2] py-4 rounded-2xl bg-primary text-white font-bold hover:opacity-90 shadow-xl shadow-primary/20 transition-all">
                            Save Grade
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </dialog>
</x-layout>
