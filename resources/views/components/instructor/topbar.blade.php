<header class="bg-white border-b border-gray-200 px-4 lg:px-6 py-3.5 lg:py-4 flex items-center justify-between gap-3 sticky top-0 z-10">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" @click="sidebarOpen = !sidebarOpen" aria-label="Buka menu navigasi"
                class="p-2 rounded-xl text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition lg:hidden flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <h1 class="text-base lg:text-lg font-semibold text-gray-900 truncate">{{ $pageTitle ?? 'Dashboard Pengajar' }}</h1>
    </div>
    <div class="flex items-center gap-2.5 flex-shrink-0">
        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
             class="w-9 h-9 rounded-full object-cover ring-2 ring-indigo-500/20 shadow-xs">
        <span class="text-sm font-medium text-gray-700 hidden sm:block">{{ auth()->user()->name }}</span>
    </div>
</header>
