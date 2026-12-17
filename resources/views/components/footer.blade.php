<footer class="p-16 text-white gap-16 bg-black flex justify-around items-center">
    <img src="{{asset('images/logo.png')}}" alt="" />
    <div>
        <h2 class="text-2xl font-bold mb-3">Quick Links</h2>
        <ul class="ml-3">
            <li><a href="{{ route('home') }}">Home</a></li>
            @guest
                <li><a href="{{ route('login') }}">Sign In</a></li>
            @endguest
        </ul>
    </div>
    <p>&copy; Copyright 2026. All rights Reserved Xlearn team.</p>
</footer>
