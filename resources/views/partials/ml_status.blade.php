{{-- $status = MlClient::status() --}}
<div class="flex items-start gap-3 rounded-lg border bg-white p-4 shadow-sm {{ $status['ok'] ? ($status['model_loaded'] ? 'border-emerald-300' : 'border-amber-300') : 'border-red-300' }}">
    <span class="mt-1 inline-block h-3 w-3 shrink-0 rounded-full {{ $status['ok'] ? ($status['model_loaded'] ? 'bg-emerald-500' : 'bg-amber-500') : 'bg-red-500' }}"></span>
    <div class="text-sm">
        <div class="font-medium">Layanan ML (Python): {{ $status['ok'] ? 'Terhubung' : 'Tidak terhubung' }}</div>
        <div class="text-slate-600">{{ $status['message'] }}</div>
        @unless ($status['ok'])
            <div class="mt-1 text-xs text-slate-500">Perhitungan WP tetap berjalan normal. Fitur latih ulang dan prediksi menunggu layanan aktif kembali.</div>
        @endunless
    </div>
</div>
