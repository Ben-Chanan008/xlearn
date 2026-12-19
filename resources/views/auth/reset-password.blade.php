<x-layout :footer="false">
    <div class="flex items-center justify-center min-h-[calc(100vh-140px)] py-8">
        <div class="w-full max-w-md p-6 sm:p-10 bg-white rounded-3xl shadow-xl border border-gray-100">
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-tea-green rounded-full mb-4">
                    <i class="fas fa-lock text-primary text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800">Choose a New Password</h1>
                <p class="text-gray-500 mt-2">Pick something you haven't used here before.</p>
            </div>

            <form action="{{ route('password.update') }}" method="POST" class="space-y-6">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" id="email" required value="{{ old('email', $email) }}"
                               class="w-full pl-11 pr-4 py-3.5 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition duration-200 bg-gray-50 focus:bg-white"
                               placeholder="you@example.com">
                    </div>
                    @error('email')
                        <p class="text-red-500 text-sm mt-1 px-1">
                            {{ $message }}
                            <a href="{{ route('password.request') }}" class="font-bold underline">Request a new link</a>
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" name="password" id="password" required autocomplete="new-password"
                               class="w-full pl-11 pr-4 py-3.5 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition duration-200 bg-gray-50 focus:bg-white"
                               placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="text-red-500 text-sm mt-1 px-1">{{ $message }}</p>
                    @else
                        <p class="text-gray-400 text-xs mt-1 px-1">8 to 16 characters, with upper and lower case letters and a symbol.</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                               class="w-full pl-11 pr-4 py-3.5 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition duration-200 bg-gray-50 focus:bg-white"
                               placeholder="••••••••">
                    </div>
                </div>

                <button type="submit"
                        class="w-full bg-primary text-white font-bold py-4 rounded-2xl hover:opacity-90 transition duration-300 shadow-lg flex items-center justify-center space-x-2 cursor-pointer">
                    <span>Reset Password</span>
                    <i class="fas fa-check text-sm"></i>
                </button>
            </form>
        </div>
    </div>
</x-layout>
