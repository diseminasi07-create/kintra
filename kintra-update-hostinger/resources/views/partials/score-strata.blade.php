<div class="grid grid-cols-5 gap-1.5 pt-1 text-[10px] text-center">
    <button type="button" @click="{{ $model }} = 73"
            :class="{{ $model }} <= 75 ? 'bg-rose-100 text-rose-800 border-rose-300 font-extrabold ring-1 ring-rose-300' : 'bg-white text-slate-500 border-slate-200 hover:bg-rose-50'"
            class="py-1.5 px-1 rounded-xl border transition leading-tight">
        <span class="block">70–75</span>
        <span class="block truncate">Kurang</span>
    </button>
    <button type="button" @click="{{ $model }} = 79"
            :class="{{ $model }} >= 76 && {{ $model }} <= 81 ? 'bg-amber-100 text-amber-800 border-amber-300 font-extrabold ring-1 ring-amber-300' : 'bg-white text-slate-500 border-slate-200 hover:bg-amber-50'"
            class="py-1.5 px-1 rounded-xl border transition leading-tight">
        <span class="block">76–81</span>
        <span class="block truncate">Cukup</span>
    </button>
    <button type="button" @click="{{ $model }} = 85"
            :class="{{ $model }} >= 82 && {{ $model }} <= 87 ? 'bg-sky-100 text-sky-800 border-sky-300 font-extrabold ring-1 ring-sky-300' : 'bg-white text-slate-500 border-slate-200 hover:bg-sky-50'"
            class="py-1.5 px-1 rounded-xl border transition leading-tight">
        <span class="block">82–87</span>
        <span class="block truncate">Cukup Baik</span>
    </button>
    <button type="button" @click="{{ $model }} = 91"
            :class="{{ $model }} >= 88 && {{ $model }} <= 93 ? 'bg-blue-100 text-blue-800 border-blue-300 font-extrabold ring-1 ring-blue-300' : 'bg-white text-slate-500 border-slate-200 hover:bg-blue-50'"
            class="py-1.5 px-1 rounded-xl border transition leading-tight">
        <span class="block">88–93</span>
        <span class="block truncate">Baik</span>
    </button>
    <button type="button" @click="{{ $model }} = 97"
            :class="{{ $model }} >= 94 ? 'bg-emerald-100 text-emerald-800 border-emerald-300 font-extrabold ring-1 ring-emerald-300' : 'bg-white text-slate-500 border-slate-200 hover:bg-emerald-50'"
            class="py-1.5 px-1 rounded-xl border transition leading-tight">
        <span class="block">94–100</span>
        <span class="block truncate">Sangat Baik</span>
    </button>
</div>
