<x-layout>
    <div class="py-12 px-4 sm:px-6 lg:px-8 min-h-[calc(100vh-140px)]">
        <div class="max-w-4xl mx-auto">
            <div class="text-center mb-10">
                <h1 class="text-3xl font-bold text-gray-800">Checkout</h1>
                <p class="text-gray-500 mt-2">Complete your enrollment for <strong>{{ $course->name }}</strong></p>
            </div>

            @if(session('error'))
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-lg shadow-sm">
                    <p class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        {{ session('error') }}
                    </p>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Course Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden sticky top-8">
                        @if($course->thumbnail)
                            <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->name }}" class="w-full h-48 object-cover">
                        @else
                            <div class="w-full h-48 bg-gray-100 flex items-center justify-center">
                                <i class="fas fa-book text-gray-300 text-5xl"></i>
                            </div>
                        @endif
                        <div class="p-6">
                            <div class="mb-4">
                                <span class="px-3 py-1 bg-tea-green text-primary text-xs font-bold rounded-full uppercase tracking-wider">
                                    {{ $course->course_code }}
                                </span>
                            </div>
                            <h2 class="text-xl font-bold text-gray-800 mb-2 leading-tight">{{ $course->name }}</h2>
                            <p class="text-gray-600 text-sm mb-6 line-clamp-3">{{ $course->description }}</p>

                            <div class="space-x-3 text-lg flex items-center my-3">
                                <i class="fas fa-user-circle text-primary"></i>
                                <p class="font-bold">{{ $course->owner->fullName() }}</p>
                            </div>

                            <div class="space-y-3 pt-4 border-t border-gray-100">
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Course Price</span>
                                    <span class="text-gray-800 font-semibold">${{ number_format((float)$course->price, 2) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-lg pt-2">
                                    <span class="text-gray-800 font-bold">Total</span>
                                    <span class="text-2xl font-black text-primary">${{ number_format((float)$course->price, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment -->
                <div class="lg:col-span-2">
                    @php($free = (float) $course->price <= 0)
                    <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-8">
                        <div class="flex items-center mb-8 pb-4 border-b border-gray-50">
                            <div class="w-12 h-12 bg-tea-green rounded-2xl flex items-center justify-center text-primary mr-4">
                                <i class="fas {{ $free ? 'fa-gift' : 'fa-credit-card' }} text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-2xl font-bold text-gray-800">{{ $free ? 'Free course' : 'Payment' }}</h2>
                                <p class="text-gray-500 text-sm">
                                    {{ $free ? 'No payment needed, enroll and start learning.' : 'You\'ll pay on Stripe\'s secure page and come straight back.' }}
                                </p>
                            </div>
                        </div>

                        <form action="{{ route('courses.checkout', $course) }}" method="POST">
                            @csrf

                            <button type="submit"
                                    class="w-full bg-primary text-white font-bold py-4 rounded-2xl hover:opacity-90 transition duration-300 shadow-lg flex items-center justify-center space-x-2 group">
                                <span>{{ $free ? 'Enroll for free' : 'Pay $'.number_format((float) $course->price, 2).' with Stripe' }}</span>
                                <i class="fas fa-chevron-right text-xs group-hover:translate-x-1 transition-transform"></i>
                            </button>

                            @unless($free)
                                <div class="mt-6 flex items-center justify-center space-x-6 text-gray-400 text-2xl">
                                    <i class="fab fa-cc-visa"></i>
                                    <i class="fab fa-cc-mastercard"></i>
                                    <i class="fab fa-cc-stripe"></i>
                                    <i class="fab fa-cc-apple-pay"></i>
                                </div>

                                <p class="text-center text-gray-400 text-xs mt-6 flex items-center justify-center">
                                    <i class="fas fa-lock mr-2"></i>
                                    Card details go to Stripe and are never stored by xlearn.
                                </p>
                            @endunless
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
