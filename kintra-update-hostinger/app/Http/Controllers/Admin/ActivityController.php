<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        $selectedYear = $request->input('year');

        $query = Activity::withCount(['teams', 'evaluations'])->orderBy('year', 'desc')->orderBy('created_at', 'desc');

        if ($selectedYear) {
            $query->where('year', $selectedYear);
        }

        $activities = $query->paginate(10)->withQueryString();

        return view('admin.activities.index', compact('activities', 'years', 'selectedYear'));
    }

    public function create()
    {
        return view('admin.activities.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:activities,code'],
            'year' => ['required', 'integer', 'min:2020', 'max:2050'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'organik_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'team_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'has_processing' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama kegiatan wajib diisi.',
            'year.required' => 'Tahun kegiatan wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['has_processing'] = $request->boolean('has_processing');
        $validated['show_scores_to_mitra'] = $request->boolean('show_scores_to_mitra');

        // Ensure total weight is 100 if user inputs
        $totalWeight = $validated['organik_weight'] + $validated['team_weight'];
        if ($totalWeight !== 100) {
            return back()->withInput()->withErrors(['organik_weight' => 'Total bobot nilai Organik dan Tim harus berjumlah 100%.']);
        }

        $activity = Activity::create($validated);

        if ($activity->has_processing) {
            return redirect()->route('admin.teams.index', ['year' => $activity->year, 'activity_id' => $activity->id])
                ->with('success', 'Kegiatan baru berhasil ditambahkan dengan tahap Pengolahan (Penilai Eksternal). Silakan alokasikan Petugas Pengolahan & Tim Lapangan di halaman ini.');
        }

        return redirect()->route('admin.activities.index')->with('success', 'Kegiatan baru berhasil ditambahkan.');
    }

    public function edit(Activity $activity)
    {
        return view('admin.activities.edit', compact('activity'));
    }

    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:activities,code,' . $activity->id],
            'year' => ['required', 'integer', 'min:2020', 'max:2050'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'organik_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'team_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'has_processing' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama kegiatan wajib diisi.',
            'year.required' => 'Tahun kegiatan wajib diisi.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['has_processing'] = $request->boolean('has_processing');
        $validated['show_scores_to_mitra'] = $request->boolean('show_scores_to_mitra');

        $totalWeight = $validated['organik_weight'] + $validated['team_weight'];
        if ($totalWeight !== 100) {
            return back()->withInput()->withErrors(['organik_weight' => 'Total bobot nilai Organik dan Tim harus berjumlah 100%.']);
        }

        $activity->update($validated);

        return redirect()->route('admin.activities.index')->with('success', 'Data kegiatan berhasil diperbarui.');
    }

    public function toggleStatus(Activity $activity)
    {
        $activity->is_active = !$activity->is_active;
        $activity->save();

        $statusStr = $activity->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Kegiatan {$activity->name} berhasil {$statusStr}.");
    }

    public function toggleScoreVisibility(Activity $activity)
    {
        $activity->show_scores_to_mitra = !$activity->show_scores_to_mitra;
        $activity->save();

        $statusStr = $activity->show_scores_to_mitra ? 'dibuka / dipublikasikan ke petugas mitra' : 'disembunyikan dari petugas mitra';
        return back()->with('success', "Tampilan nilai untuk kegiatan {$activity->name} berhasil {$statusStr}.");
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return redirect()->route('admin.activities.index')->with('success', 'Kegiatan berhasil dihapus.');
    }
}
