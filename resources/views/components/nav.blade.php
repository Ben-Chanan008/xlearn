<nav>
    <div class="flex items-center justify-between gap-4 px-5 py-5 sm:px-8 lg:grid lg:grid-cols-3 lg:px-16 lg:py-8">
        <a href="{{ route('home') }}" class="shrink-0">
            <img src="{{ asset('images/logo.png') }}" alt="xlearn" class="w-28 sm:w-40 lg:w-50"/>
        </a>

        {{-- On phones the logo goes home and the account menu has Dashboard --}}
        <ul class="hidden items-center justify-center space-x-8 font-semibold lg:flex">
            <li><a href="{{ route('home') }}" class="text-xl">Home</a></li>
            @auth
                <li><a href="{{ route('dashboard') }}" class="text-xl">Dashboard</a></li>
            @else
                <li><a href="{{ route('courses.index') }}" class="text-xl">Courses</a></li>
            @endauth
        </ul>

        @auth
            <div class="relative flex items-center space-x-3 lg:mx-auto" x-data="{ open: false }">
                <button @click="open = !open" class="flex items-center space-x-3 focus:outline-none cursor-pointer">
                    @if(auth()->user()->avatarUrl())
                        <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->fullName() }}" class="h-11 w-11 rounded-full object-cover border border-gray-100 shadow-sm sm:h-15 sm:w-15">
                    @else
                        <div class="flex h-11 w-11 items-center justify-center rounded-full border border-gray-100 bg-gray-50 shadow-sm sm:h-15 sm:w-15">
                            <i class="fas fa-user text-gray-400 sm:text-2xl"></i>
                        </div>
                    @endif
                    <div class="hidden text-left sm:block">
                        <p class="text-xs text-gray-500 leading-none">Hello,</p>
                        <p class="font-bold text-gray-800">{{ auth()->user()->fullName()}} <i class="fas fa-chevron-down ml-1 text-xs transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i></p>
                    </div>
                </button>

                {{-- Dropdown Menu --}}
                <div x-show="open"
                     @click.away="open = false"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 top-full mt-2 w-48 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50"
                     style="display: none;">
                    <a href="{{ route('dashboard') }}" class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition duration-200">
                        <i class="fas fa-columns w-5 text-gray-400"></i>
                        <span class="ml-2">Dashboard</span>
                    </a>
                    @if(auth()->user()->isInstructor())
                        <a href="{{ route('instructors.show', auth()->user()) }}" class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition duration-200">
                            <i class="fas fa-id-badge w-5 text-gray-400"></i>
                            <span class="ml-2">My profile</span>
                        </a>
                    @endif
                    <hr class="my-1 border-gray-100">
                    {{-- POST, so another site can't log you out with a link or an image --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full cursor-pointer items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition duration-200">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span class="ml-2 font-semibold">Logout</span>
                        </button>
                    </form>
                </div>
                <x-notification-bell />
            </div>
        @else
            <div class="flex items-center justify-end space-x-2 sm:space-x-3 lg:justify-center">
                <a href="{{ route('register') }}" class="rounded-xl bg-primary px-3 py-2 text-sm font-bold text-white sm:p-3 sm:text-base">Get Started <i class="fas fa-circle-play hidden sm:inline"></i></a>
                <a href="{{ route('login') }}" class="rounded-xl bg-primary px-3 py-2 text-sm font-bold text-white sm:p-3 sm:text-base">Sign In <i class="fas fa-lock hidden sm:inline"></i></a>
            </div>
        @endauth
    </div>
</nav>
