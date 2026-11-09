@extends('layouts.app', ['title' => 'Pusat Notifikasi'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pusat Pemberitahuan Kargo</h1>
            <p class="text-xs text-slate-500 mt-1">Peringatan langsung untuk milestone perjalanan, deteksi keterlambatan, dan pembaruan kendala kargo.</p>
        </div>

        <form method="POST" action="{{ route('notifications.read_all') }}">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                Tandai Semua Sudah Dibaca
            </button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="p-4 bg-white rounded-2xl border {{ $notif->is_read ? 'border-slate-200' : 'border-blue-300 bg-blue-50/20 shadow-sm' }} flex items-start justify-between gap-4">
                <div class="flex items-start space-x-3">
                    <span class="w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0 {{ $notif->is_read ? 'bg-slate-300' : 'bg-blue-600 animate-pulse' }}"></span>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-xs font-bold text-slate-900">{{ $notif->title }}</h3>
                            <span class="text-[10px] text-slate-400">&bull; {{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $notif->message }}</p>

                        @if($notif->link)
                            <a href="{{ $notif->link }}" class="inline-block mt-2 text-xs font-bold text-blue-600 hover:underline">
                                Buka Rincian Pengiriman &rarr;
                            </a>
                        @endif
                    </div>
                </div>

                @if(!$notif->is_read)
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        <button type="submit" class="text-[10px] font-bold text-slate-400 hover:text-blue-600 p-1">
                            Tandai Dibaca
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-400 text-xs">
                Tidak ada notifikasi pemberitahuan.
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
