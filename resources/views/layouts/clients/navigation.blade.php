<header class="fixed w-full z-50 top-0">
        <nav class="bg-white border-b border-gray-200 py-2.5">
            <div class="flex flex-wrap items-center justify-between max-w-screen-xl px-4 mx-auto">
                <a href="{{ route('welcome') }}" class="flex items-center">
                    <img src="{{ asset('images/logo-dark.svg') }}" class="h-6 sm:h-9" alt="Linkadi Logo" />
                </a>
                <div class="flex items-center lg:order-2">
                    @auth
                    
                   
                    <span class="inline-flex items-center text-sm font-medium text-red-800 bg-red-100 px-3 py-1.5 rounded-md">{{ ucfirst(strtolower(explode(' ', trim(Auth::user()->name))[0])) }}</span>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-800 hover:bg-gray-50 focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-4 lg:px-5 py-2 lg:py-2.5 sm:mr-2 focus:outline-none">Log in</a>
                        <a href="{{ route('register') }}" class="text-white bg-brand-600 hover:bg-brand-700 focus:ring-4 focus:ring-brand-200 font-medium rounded-lg text-sm px-4 lg:px-5 py-2 lg:py-2.5 sm:mr-2 lg:mr-0">Get started</a>
                    @endauth

                    <button id="toggleSidebarMobile" type="button" class="p-2 ml-1 text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 mr-2" aria-label="Toggle sidebar">
                    <svg id="toggleSidebarMobileHamburger" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                    <svg id="toggleSidebarMobileClose" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
                 
                </div>
              
        </div>
    </nav>
    </header>