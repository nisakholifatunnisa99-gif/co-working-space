@php
    $extraRoleMenus = app(\App\Services\RolePermissionService::class)->extraSidebarMenusFor(auth()->user());
@endphp

@if (!empty($extraRoleMenus))
    <div class="mt-5 pt-4 border-t border-slate-200/80">
        <p class="px-3.5 mb-2 font-sans text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
            Akses Tambahan
        </p>
        <nav class="space-y-1.5">
            @foreach ($extraRoleMenus as $nav)
                <a
                    href="{{ $nav['href'] }}"
                    wire:navigate
                    @click="sidebarOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition-all duration-200 {{ $nav['active'] ? 'bg-[#1B3800] text-white font-semibold shadow-xs' : 'text-[#1B3800]/80 font-medium hover:bg-[#94DD22]/20 hover:text-[#1B3800]' }}"
                >
                    <iconify-icon icon="{{ $nav['icon'] }}" width="16" height="16" class="shrink-0"></iconify-icon>
                    <span class="flex-1 truncate">{{ $nav['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
@endif
