<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PartsExport;
use App\Http\Controllers\Controller;
use App\Imports\PartsImport;
use App\Models\ActivityLog;
use App\Models\Part;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AdminController extends Controller
{
    /** Halaman admin (satu shell, isi ditukar lewat JS supaya animasi tidak terputus). */
    public function index()
    {
        return view('admin.app', ['user' => auth()->user()]);
    }

    /* ---------------- Beranda ---------------- */

    public function dashboard()
    {
        return response()->json([
            'recent' => ActivityLog::latest('id')->limit(30)->get()->map(fn ($l) => [
                'action' => $l->action,
                'name'   => trim(($l->part_number ?? '').($l->part_name ? ' · '.$l->part_name : '')) ?: ($l->detail ?? '-'),
                'detail' => $l->detail,
                'time'   => $l->created_at->diffForHumans(),
            ]),
        ]);
    }

    /** Daftar semua part (Beranda), dimuat bertahap saat di-scroll. */
    public function parts(Request $request)
    {
        $page = Part::search(trim((string) $request->query('q', '')))
            ->orWhere('bin', 'like', '%'.trim((string) $request->query('q', '')).'%')
            ->orderBy('id')
            ->simplePaginate(100, ['id', 'part_number', 'bin']);

        return response()->json(['data' => $page->items(), 'has_more' => $page->hasMorePages()]);
    }

    /* ---------------- Detail Barang ---------------- */

    public function names()
    {
        return response()->json(
            Part::selectRaw('description as name, count(*) as total')->groupBy('description')->orderBy('description')->get()
        );
    }

    public function partsByName(Request $request)
    {
        $name = strtoupper(trim((string) $request->query('name')));

        return response()->json(
            Part::where('description', $name)->orderBy('bin')->orderBy('part_number')->get(['id', 'part_number', 'bin'])
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'part_number' => ['required', 'string', 'max:255'],
            'bin'         => ['required', 'string', 'max:20'],
            'qty'         => ['nullable', 'integer', 'min:0'],
        ]);
        $data['part_number'] = trim($data['part_number']);
        $data['bin'] = strtoupper(trim($data['bin']));
        $data['qty'] = $data['qty'] ?? 0;

        if (Part::where('part_number', $data['part_number'])->where('bin', $data['bin'])->exists()) {
            return response()->json(['message' => 'Part dengan nomor dan rak yang sama sudah ada.', 'errors' => ['part_number' => ['Sudah ada di rak ini.']]], 422);
        }

        $part = Part::create($data);
        ActivityLog::record('ditambahkan', $part->part_number, $part->description, 'Rak '.$part->bin);

        return response()->json($part->only('id', 'part_number', 'bin', 'description'), 201);
    }

    /** Simpan perubahan banyak baris sekaligus (tombol "Selesai"). */
    public function bulkUpdate(Request $request)
    {
        $request->validate(['rows' => ['required', 'array', 'min:1', 'max:1000']]);

        $errors = [];
        $saved = [];

        foreach ($request->input('rows') as $row) {
            $id = $row['id'] ?? null;
            $number = trim((string) ($row['part_number'] ?? ''));
            $bin = strtoupper(trim((string) ($row['bin'] ?? '')));

            $part = Part::find($id);
            if (! $part) {
                continue;
            }
            if ($number === '' || $bin === '') {
                $errors[$id] = 'Nomor part dan rak tidak boleh kosong.';
                continue;
            }
            if (Part::where('part_number', $number)->where('bin', $bin)->where('id', '!=', $id)->exists()) {
                $errors[$id] = 'Kombinasi nomor part dan rak sudah ada.';
                continue;
            }
            if ($part->part_number === $number && $part->bin === $bin) {
                continue;
            }

            $detail = collect([
                $part->part_number !== $number ? "Nomor {$part->part_number} → {$number}" : null,
                $part->bin !== $bin ? "Rak {$part->bin} → {$bin}" : null,
            ])->filter()->implode(', ');

            $part->update(['part_number' => $number, 'bin' => $bin]);
            ActivityLog::record('diubah', $number, $part->description, $detail);
            $saved[] = $part->only('id', 'part_number', 'bin');
        }

        return response()->json(['saved' => $saved, 'errors' => (object) $errors], $errors && ! $saved ? 422 : 200);
    }

    public function destroy(Part $part)
    {
        $part->delete();
        ActivityLog::record('dihapus', $part->part_number, $part->description, 'Rak '.$part->bin);

        return response()->json(['ok' => true]);
    }

    /* ---------------- Catalog & Reports ---------------- */

    public function catalog()
    {
        $counts = Part::selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');
        $items = [];
        foreach (config('catalog.categories') as $slug => $cat) {
            $items[] = ['slug' => $slug, 'label' => $cat['label'], 'photo' => asset('images/categories/'.$cat['photo']), 'total' => $counts[$slug] ?? 0];
        }
        $other = config('catalog.other');
        $items[] = ['slug' => 'other', 'label' => $other['label'], 'photo' => asset('images/categories/'.$other['photo']), 'total' => $counts['other'] ?? 0];

        return response()->json(['categories' => $items, 'customer_url' => route('home')]);
    }

    public function reports()
    {
        return response()->json([
            'totals' => [
                'parts' => Part::count(),
                'bins'  => Part::distinct('bin')->count('bin'),
                'names' => Part::distinct('description')->count('description'),
                'qty'   => (int) Part::sum('qty'),
            ],
            'top_names' => Part::selectRaw('description as name, count(*) as total')->groupBy('description')->orderByDesc('total')->limit(10)->get(),
            'out_of_stock' => Part::where('qty', 0)->count(),
            'out_list' => Part::where('qty', 0)->orderBy('part_number')->limit(50)->get(['part_number', 'description', 'bin']),
            'logs' => [
                'ditambahkan' => ActivityLog::where('action', 'ditambahkan')->count(),
                'diubah'      => ActivityLog::where('action', 'diubah')->count(),
                'dihapus'     => ActivityLog::where('action', 'dihapus')->count(),
            ],
        ]);
    }

    public function export()
    {
        return Excel::download(new PartsExport, 'data-part-'.now()->format('Ymd-His').'.xlsx');
    }

    /* ---------------- Settings ---------------- */

    public function import(Request $request)
    {
        $request->validate([
            'file'  => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'sheet' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = PartsImport::run(
                $request->file('file')->getRealPath(),
                $request->input('sheet') ?: null,
                $request->boolean('replace')
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        ActivityLog::record('diimpor', null, null, "{$result['total']} part dari sheet {$result['sheet']}");

        return response()->json(['message' => "{$result['total']} part berhasil diimpor dari sheet {$result['sheet']}."]);
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'username'         => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'current_password' => ['nullable', 'string'],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! empty($data['password'])) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                return response()->json(['message' => 'Password lama salah.', 'errors' => ['current_password' => ['Password lama salah.']]], 422);
            }
            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->save();

        return response()->json(['message' => 'Pengaturan akun disimpan.', 'name' => $user->name]);
    }
}
