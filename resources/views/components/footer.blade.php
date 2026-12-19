<footer class="flex flex-col items-center gap-8 bg-black p-8 text-center text-white md:flex-row md:justify-around md:gap-16 md:p-16 md:text-left">
    <img src="{{asset('images/logo.png')}}" alt="xlearn" class="w-48 md:w-auto" />
    <div>
        <h2 class="text-2xl font-bold mb-3">Quick Links</h2>
        <ul class="space-y-1 md:ml-3">
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('courses.index') }}">Courses</a></li>
            @guest
                <li><a href="{{ route('login') }}">Sign In</a></li>
            @endguest
        </ul>
    </div>
    <p>&copy; Copyright 2026. All rights Reserved Xlearn team.</p>
</footer>
