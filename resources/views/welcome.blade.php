@php
    // Guests sign up; signed-in users go straight to their courses
    $startUrl = auth()->check() ? route('dashboard') : route('register');
@endphp

<x-layout :footer="true">
    {{-- Hero; on desktop the picture and cards follow the mouse at different depths --}}
    <section class="relative grid items-center gap-12 py-12 lg:grid-cols-2 lg:py-20"
             x-data="{
                 mx: 0, my: 0,
                 move(e) {
                     if (!matchMedia('(min-width: 1024px) and (prefers-reduced-motion: no-preference)').matches) return;
                     const r = this.$el.getBoundingClientRect();
                     this.mx = (e.clientX - r.left) / r.width - 0.5;
                     this.my = (e.clientY - r.top) / r.height - 0.5;
                 },
             }"
             @mousemove="move($event)"
             @mouseleave="mx = 0; my = 0">
        {{-- Soft background shapes --}}
        <div class="pointer-events-none absolute -left-24 top-10 h-72 w-72 rounded-full bg-white/50 blur-3xl motion-safe:lg:animate-drift"></div>
        <div class="pointer-events-none absolute right-10 top-0 h-80 w-80 rounded-full bg-golden/20 blur-3xl motion-safe:lg:animate-drift motion-safe:lg:[animation-delay:-8s]"></div>

        <div class="relative">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/70 px-4 py-1.5 text-sm font-bold text-primary shadow-sm motion-safe:animate-fade-up">
                <i class="fas fa-graduation-cap text-golden"></i> Online courses, at your own pace
            </span>

            <h1 class="mt-6 font-extrabold leading-none text-primary">
                <span class="block text-4xl motion-safe:animate-fade-up motion-safe:[animation-delay:120ms] lg:text-5xl">Learn now,</span>
                <span class="mt-2 block text-5xl text-golden motion-safe:animate-fade-up motion-safe:[animation-delay:240ms] sm:text-6xl lg:text-8xl">
                    <span class="relative isolate inline-block whitespace-nowrap">
                        benefit later
                        <span class="absolute bottom-0 left-0 -z-10 h-3 w-full origin-left rounded-full bg-golden/20 motion-safe:animate-grow-x motion-safe:[animation-delay:900ms] lg:h-4"></span>
                    </span>
                </span>
                <span class="mt-3 block text-4xl motion-safe:animate-fade-up motion-safe:[animation-delay:360ms] lg:text-5xl">from anywhere.</span>
            </h1>

            <p class="mt-8 max-w-xl text-lg leading-8 text-primary/80 motion-safe:animate-fade-up motion-safe:[animation-delay:480ms]">
                Courses from real instructors, with lessons, hands-on assignments and feedback on your work.
                Start today and pick up where you left off, whenever suits you.
            </p>

            <div class="mt-10 flex flex-wrap items-center gap-4 motion-safe:animate-fade-up motion-safe:[animation-delay:600ms]">
                <a href="{{ $startUrl }}" class="group inline-flex items-center gap-2 rounded-full bg-primary px-8 py-4 font-bold text-white shadow-lg shadow-primary/20 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-primary/30">
                    Get started <i class="fas fa-arrow-right-long transition-transform duration-300 group-hover:translate-x-1"></i>
                </a>
                <a href="#how-it-works" class="inline-flex items-center gap-2 rounded-full border-2 border-primary px-8 py-3.5 font-bold text-primary transition duration-300 hover:-translate-y-0.5 hover:bg-primary hover:text-white">
                    How it works
                </a>
            </div>

            <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-primary/80 motion-safe:animate-fade-up motion-safe:[animation-delay:720ms]">
                <li><i class="fas fa-circle-check mr-1.5 text-golden"></i>Learn at your own pace</li>
                <li><i class="fas fa-circle-check mr-1.5 text-golden"></i>Graded assignments</li>
                <li><i class="fas fa-circle-check mr-1.5 text-golden"></i>Message your instructor</li>
            </ul>
        </div>

        {{-- Picture in a morphing blob, with two floating feature cards --}}
        <div class="relative mx-auto w-full max-w-lg motion-safe:animate-pop-in motion-safe:[animation-delay:300ms]">
            <div class="absolute inset-0 transition-[translate] duration-700 ease-out" :style="`translate: ${mx * -24}px ${my * -24}px`">
                <div class="h-full w-full translate-x-3 translate-y-3 sm:translate-x-6 sm:translate-y-6 rounded-[42%_58%_63%_37%/45%_42%_58%_55%] bg-golden/25 motion-safe:lg:animate-morph motion-safe:lg:[animation-delay:-5s]"></div>
            </div>
            <div class="relative transition-[translate] duration-700 ease-out" :style="`translate: ${mx * 16}px ${my * 16}px`">
                <div class="aspect-square overflow-hidden rounded-[42%_58%_63%_37%/45%_42%_58%_55%] border-8 border-white/70 bg-white/60 shadow-2xl shadow-primary/10 motion-safe:lg:animate-morph">
                    @if($heroImage)
                        <img src="{{ asset($heroImage) }}" alt="A student learning online" class="h-full w-full object-cover">
                    @else
                        <img src="{{ asset('images/hero.svg') }}" alt="" class="h-full w-full object-contain p-16">
                    @endif
                </div>
            </div>

            <div class="absolute -left-4 top-12 transition-[translate] duration-700 ease-out sm:-left-6" :style="`translate: ${mx * 40}px ${my * 40}px`">
                <div class="motion-safe:animate-pop-in motion-safe:[animation-delay:1000ms]">
                    <div class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl motion-safe:lg:animate-float">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-tea-green text-primary"><i class="fas fa-clipboard-check"></i></span>
                        <div>
                            <p class="text-xs text-gray-500">Assignment graded</p>
                            <p class="text-sm font-bold text-primary">Feedback is in</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="absolute -right-2 bottom-14 transition-[translate] duration-700 ease-out sm:-right-4" :style="`translate: ${mx * 32}px ${my * 32}px`">
                <div class="motion-safe:animate-pop-in motion-safe:[animation-delay:1200ms]">
                    <div class="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl motion-safe:lg:animate-float motion-safe:lg:[animation-delay:-3s]">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-golden/15 text-golden"><i class="fas fa-comment-dots"></i></span>
                        <div>
                            <p class="text-xs text-gray-500">Your instructor</p>
                            <p class="text-sm font-bold text-primary">replied to you</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Real courses --}}
    @if($courses->isNotEmpty())
        <section class="py-16">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-golden">Courses</p>
                    <h2 class="mt-2 text-4xl font-extrabold text-primary">Start learning today</h2>
                </div>
                <a href="{{ route('courses.index') }}" class="group font-bold text-primary hover:underline">See all courses <i class="fas fa-arrow-right-long ml-1 transition-transform duration-300 group-hover:translate-x-1"></i></a>
            </div>

            <div class="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach($courses as $course)
                    <div data-reveal style="--reveal-delay: {{ $loop->index * 120 }}ms">
                        <a href="{{ route('courses.show', $course->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-3xl border border-white bg-white shadow-sm transition duration-300 hover:-translate-y-2 hover:shadow-2xl hover:shadow-primary/10">
                            <div class="flex h-44 items-center justify-center overflow-hidden bg-primary/5 transition-colors duration-300 group-hover:bg-golden/10">
                                <img src="{{ $course->thumbnail ? asset('storage/'.$course->thumbnail) : asset('images/logo.png') }}"
                                     onerror="this.onerror = null; this.src = '{{ asset('images/logo.png') }}'"
                                     alt="" class="max-h-28 rounded-2xl object-contain transition duration-500 group-hover:-rotate-2 group-hover:scale-110">
                            </div>
                            <div class="flex grow flex-col p-6">
                                <h3 class="text-xl font-bold leading-tight text-primary">{{ $course->name }}</h3>
                                <p class="mt-2 text-sm text-gray-500"><i class="fas fa-user-tie mr-1.5 text-gray-400"></i>{{ $course->owner->fullName() }}</p>
                                <div class="mt-auto flex items-center justify-between pt-6">
                                    <span class="text-sm text-gray-500"><i class="fas fa-users mr-1.5 text-gray-400"></i>{{ $course->students_count }} {{ Str::plural('student', $course->students_count) }}</span>
                                    <span class="text-lg font-black text-golden">${{ number_format((float) $course->price, 2) }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- What the platform does --}}
    <section id="how-it-works" class="scroll-mt-8 py-16">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            <p class="text-sm font-bold uppercase tracking-widest text-golden">How it works</p>
            <h2 class="mt-2 text-4xl font-extrabold text-primary">Everything you need to finish a course</h2>
            <p class="mt-4 text-lg text-primary/70">Not just videos. Practise what you learn, and hear back from the person teaching it.</p>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['icon' => 'fa-route', 'title' => 'Learn at your pace', 'body' => 'Work through lessons in order, mark them done, and watch your progress fill up as you go.'],
                ['icon' => 'fa-file-pen', 'title' => 'Practise with assignments', 'body' => 'Upload your work before the due date. We remind you a day ahead so nothing slips.'],
                ['icon' => 'fa-clipboard-check', 'title' => 'Get real feedback', 'body' => 'Your instructor grades every submission and tells you what to improve next time.'],
                ['icon' => 'fa-comments', 'title' => 'Talk to your instructor', 'body' => 'Stuck? Message your instructor directly and get notified the moment they reply.'],
            ] as $feature)
                <div data-reveal style="--reveal-delay: {{ $loop->index * 120 }}ms">
                    <div class="group h-full rounded-3xl bg-white/70 p-8 shadow-sm transition duration-300 hover:-translate-y-2 hover:bg-white hover:shadow-xl hover:shadow-primary/10">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary text-xl text-tea-green transition duration-300 group-hover:-rotate-6 group-hover:scale-110 group-hover:bg-golden group-hover:text-white">
                            <i class="fas {{ $feature['icon'] }}"></i>
                        </span>
                        <h3 class="mt-6 text-xl font-bold text-primary">{{ $feature['title'] }}</h3>
                        <p class="mt-3 leading-7 text-gray-600">{{ $feature['body'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- For instructors --}}
    <section class="py-16">
        <div class="grid items-center gap-10 overflow-hidden rounded-[2.5rem] bg-white/70 p-8 shadow-sm sm:p-10 lg:grid-cols-2 lg:p-16" data-reveal="zoom">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-golden">For instructors</p>
                <h2 class="mt-2 text-4xl font-extrabold text-primary">Teach what you know</h2>
                <p class="mt-4 text-lg leading-8 text-primary/70">
                    Build a course section by section, set assignments with due dates, and grade submissions in one place.
                    Your students' progress and questions are right there on your dashboard.
                </p>
                <a href="{{ $startUrl }}" class="group mt-8 inline-flex items-center gap-2 rounded-full bg-golden px-8 py-4 font-bold text-white shadow-lg shadow-golden/20 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-golden/30">
                    Start teaching <i class="fas fa-arrow-right-long transition-transform duration-300 group-hover:translate-x-1"></i>
                </a>
            </div>
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach([
                    ['icon' => 'fa-layer-group', 'text' => 'Sections, lessons and files'],
                    ['icon' => 'fa-calendar-check', 'text' => 'Assignments with due dates'],
                    ['icon' => 'fa-chart-line', 'text' => 'Track student progress'],
                    ['icon' => 'fa-star', 'text' => 'Reviews build your rating'],
                ] as $item)
                    <li data-reveal="right" style="--reveal-delay: {{ 200 + $loop->index * 120 }}ms">
                        <div class="group flex h-full items-center gap-4 rounded-2xl bg-tea-green/60 p-5 font-bold text-primary transition duration-300 hover:-translate-y-1 hover:bg-tea-green hover:shadow-md">
                            <i class="fas {{ $item['icon'] }} text-xl text-golden transition-transform duration-300 group-hover:scale-125"></i>{{ $item['text'] }}
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Closing call to action --}}
    <section class="pb-20 pt-8">
        <div class="relative overflow-hidden rounded-[2.5rem] bg-primary px-6 py-16 text-center sm:px-10 lg:py-20" data-reveal="zoom">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-golden/30 blur-3xl motion-safe:lg:animate-glow"></div>
            <div class="pointer-events-none absolute -bottom-20 -left-10 h-64 w-64 rounded-full bg-tea-green/20 blur-3xl motion-safe:lg:animate-glow motion-safe:lg:[animation-delay:-3.5s]"></div>
            <h2 class="relative text-4xl font-extrabold text-white lg:text-5xl">Your next skill is one course away</h2>
            <p class="relative mx-auto mt-4 max-w-xl text-lg text-white/70">Create a free account, pick a course and start your first lesson in minutes.</p>
            <a href="{{ $startUrl }}" class="group relative mt-10 inline-flex items-center gap-2 rounded-full bg-golden px-10 py-4 font-bold text-white shadow-lg transition duration-300 hover:-translate-y-0.5 hover:scale-105 hover:shadow-2xl">
                {{ auth()->check() ? 'Go to your courses' : 'Create your free account' }} <i class="fas fa-arrow-right-long transition-transform duration-300 group-hover:translate-x-1"></i>
            </a>
        </div>
    </section>
</x-layout>
