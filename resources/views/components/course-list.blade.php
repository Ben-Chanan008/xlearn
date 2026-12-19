{{-- The course grid and its pages, shared by the dashboard and the public course list; live search swaps this block --}}
@props(['courses'])

<div data-search-results>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-16">
        @forelse($courses as $course)
            <a href="{{ route('courses.show', $course->slug) }}" class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition duration-300 flex flex-col group">
                <div class="p-8 grow">
                    <div class="flex items-start justify-between mb-6">
                        <div class="w-14 h-14 flex items-center justify-center text-2xl group-hover:scale-110 transition duration-300">
                            <img
                                src="{{$course->thumbnail ? asset('storage/'. $course->thumbnail) : asset('images/logo.png')}}"
                                alt="{{$course->slug}}"
                                class="rounded-2xl"
                            >
                        </div>
                        @if($course->created_at->gt(now()->subDays(7)))
                            <span class="bg-tea-green text-primary text-xs font-bold px-3 py-1 rounded-full">New</span>
                        @endif
                    </div>

                    <h3 class="text-xl font-bold text-gray-800 mb-2 leading-tight group-hover:text-primary transition duration-300">{{ $course->name }}</h3>

                    <div class="space-y-3 mb-6">
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-user-tie w-5 text-gray-400"></i>
                            <span class="ml-2">By <span class="font-semibold text-gray-700">{{ $course->owner->fullName() }}</span></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-users w-5 text-gray-400"></i>
                            <span class="ml-2"><span class="font-semibold text-gray-700">{{ $course->students_count }}</span> students enrolled</span>
                        </div>
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-tag w-5 text-gray-400"></i>
                            <span class="ml-2 font-semibold text-gray-700">{{ (float) $course->price > 0 ? '$'.number_format((float) $course->price, 2) : 'Free' }}</span>
                        </div>
                        <div class="flex space-x-1">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                            <p class="text-gray-700 text-sm">Created: {{ ($course->created_at->diffForHumans())  }}</p>
                        </div>
                    </div>
                </div>

                <div class="px-8 pb-8 pt-0 mt-auto">
                    <div class="w-full bg-primary text-white font-bold py-3.5 rounded-2xl hover:opacity-90 transition duration-300 shadow-lg flex items-center justify-center space-x-2">
                        <span>View Details</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </div>
                </div>
            </a>
        @empty
            @if(request('search'))
            <div class="col-span-full py-12 text-center bg-white rounded-3xl border border-dashed border-gray-300">
                <i class="fas fa-search text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">No courses match "{{ request('search') }}"</h3>
                <a href="{{ url()->current() }}" class="mt-4 inline-block text-sm font-bold text-primary hover:opacity-75">Clear search</a>
            </div>
            @else
            <div class="col-span-full py-12 text-center bg-white rounded-3xl border border-dashed border-gray-300">
                <i class="fas fa-book-open text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">No courses available yet</h3>
                <p class="text-gray-500">Check back later for new learning opportunities.</p>
            </div>
            @endif
        @endforelse
    </div>
    <div>
        {{ $courses->links() }}
    </div>
</div>
