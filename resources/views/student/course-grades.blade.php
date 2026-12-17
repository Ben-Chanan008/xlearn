<x-layout :footer="false">
    <x-student-course-tab :course="$course" />

    <div class="mx-8">

        <div class="bg-primary text-white my-8 p-3 px-8 rounded-lg shadow-md">
            <div class="flex justify-between items-center">
                <div>
                    <x-header class="text-lg">My Grades</x-header>
                    <p class="text-sm"><i class="fas fa-circle-info mr-2"></i>Grades will be available here once they are released by your instructor.</p>
                </div>
                <p class="text-sm font-semibold"><i class="fas fa-book"></i> COURSE / <span class="text-golden font-bold">{{ $course->course_code }}</span></p>
            </div>

            <div class="">
                @forelse ($gradeable as $idx => $section)
                    <section class="py-4 flex flex-col items-center">
                        <div class="flex w-[90%] flex-col items-center">
                            <p class="uppercase font-bold text-2xl self-start my-4">Section {{ $idx + 1 }}:  {{ $section->section_name }}</p>
                            <table class="w-full">
                                <thead class="mt-4 bg-black">
                                    <tr class="">
                                        <th class="text-left pl-4 py-8 rounded-tl-2xl" row-span="4">Assignment</th>
                                        <th class="text-center ml-4 py-8">Grade</th>
                                        <th class="text-center ml-4 py-8 rounded-tr-2xl">Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($section->sectionContents as $content)
                                        @php
                                            $submission = $content->assignments->first();
                                            $gradeItem = null;
                                            if ($submission && $submission->grade !== null) {
                                                $gradeItem = collect($legend)->first(fn($item) => (float)$item['value'] === (float)$submission->grade);
                                            }
                                        @endphp
                                        @if($content->content_type === 'assignment')
                                            <tr class="border-b border-b-gray-400 last:border-0">
                                                <td class="p-4 text-xl">
                                                    {{ $content->content_name }}
                                                    @if($submission && $submission->feedback)
                                                        <div class="mt-2 text-sm text-gray-300 italic">
                                                            <i class="fas fa-comment-dots mr-1"></i> {{ $submission->feedback }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="p-4 font-bold text-center">
                                                    @if($gradeItem)
                                                        <span style="color: {{ $gradeItem['color'] }}">{{ $gradeItem['label'] }}</span>
                                                    @elseif($submission && $submission->grade !== null)
                                                        {{ (float) $submission->grade }}
                                                    @else
                                                        <span class="text-gray-400">—</span>
                                                    @endif
                                                    @if($submission?->isMissed())
                                                        <span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">Missed</span>
                                                    @endif
                                                </td>
                                                <td class="p-4 font-bold text-center">
                                                    @if($submission && $submission->grade !== null)
                                                        {{ $submission->grade }}%
                                                    @else
                                                        <span class="text-gray-400">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @empty
                    <div class="p-8 flex items-center gap-3 flex-col">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p>Instructor is still building the course.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
