<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacilityAdminController extends Controller
{
    // tab => kategori facilities (null = tabel facility_items)
    private const TABS = [
        'tempat'    => ['label' => 'Tempat',    'icon' => 'bi-geo-alt-fill',  'cats' => ['Ruang', 'Rohani']],
        'kendaraan' => ['label' => 'Kendaraan', 'icon' => 'bi-truck-front',   'cats' => ['Kendaraan']],
        'fasilitas' => ['label' => 'Fasilitas', 'icon' => 'bi-tools',         'cats' => null],
    ];

    private function guard(): void
    {
        abort_unless(Auth::user()->can('facility.manage'), 403);
    }

    private function tab(Request $r): string
    {
        $t = $r->input('tab', 'tempat');
        return isset(self::TABS[$t]) ? $t : 'tempat';
    }

    public function index(Request $request)
    {
        $this->guard();
        $tab = $this->tab($request);
        $tabs = self::TABS;
        $units = DB::table('units')->orderBy('code')->get(['id', 'code', 'name']);
        $categories = collect();
        $rows = collect();

        if ($tabs[$tab]['cats'] === null) {
            $rows = DB::table('facility_items')->orderBy('name')->get();
        } else {
            $categories = DB::table('facility_categories')->whereIn('name', $tabs[$tab]['cats'])->where('is_active', true)->get();
            $rows = DB::table('facilities')
                ->join('facility_categories', 'facility_categories.id', '=', 'facilities.category_id')
                ->leftJoin('units', 'units.id', '=', 'facilities.unit_id')
                ->whereIn('facility_categories.name', $tabs[$tab]['cats'])
                ->whereNull('facilities.deleted_at')
                ->select('facilities.*', 'facility_categories.name as category_name', 'units.code as unit_code')
                ->orderBy('facilities.name')->get();
        }

        $counts = [
            'tempat'    => DB::table('facilities')->join('facility_categories', 'facility_categories.id', '=', 'facilities.category_id')->whereIn('facility_categories.name', self::TABS['tempat']['cats'])->whereNull('facilities.deleted_at')->count(),
            'kendaraan' => DB::table('facilities')->join('facility_categories', 'facility_categories.id', '=', 'facilities.category_id')->whereIn('facility_categories.name', self::TABS['kendaraan']['cats'])->whereNull('facilities.deleted_at')->count(),
            'fasilitas' => DB::table('facility_items')->count(),
        ];

        return view('facility-admin.index', compact('tab', 'tabs', 'rows', 'units', 'categories', 'counts'));
    }

    private function rules(string $tab): array
    {
        if ($tab === 'fasilitas') {
            return [
                'name'        => ['required', 'string', 'max:255'],
                'unit_scope'  => ['required', 'string', 'max:50'],
                'total_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            ];
        }
        return [
            'name'             => ['required', 'string', 'max:150'],
            'category_id'      => ['required', 'exists:facility_categories,id'],
            'scope'            => ['required', 'in:campus,unit'],
            'unit_id'          => ['nullable', 'required_if:scope,unit', 'exists:units,id'],
            'capacity'         => ['nullable', 'integer', 'min:1', 'max:100000'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'rules_text'       => ['nullable', 'string', 'max:2000'],
            'visibility'       => ['required', 'in:internal,public'],
            'status'           => ['required', 'in:active,maintenance,inactive'],
            'maintenance_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function checkCategory(string $tab, array $data): void
    {
        if ($tab === 'fasilitas') return;
        $name = DB::table('facility_categories')->where('id', $data['category_id'])->value('name');
        abort_unless(in_array($name, self::TABS[$tab]['cats'], true), 422, 'Kategori tidak sesuai.');
    }

    public function store(Request $request)
    {
        $this->guard();
        $tab = $this->tab($request);
        $data = $request->validate($this->rules($tab));
        $now = now();

        if ($tab === 'fasilitas') {
            DB::table('facility_items')->insert($data + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $this->checkCategory($tab, $data);
            if ($data['scope'] === 'campus') $data['unit_id'] = null;
            DB::table('facilities')->insert($data + ['created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now]);
        }

        return redirect()->route('facility-admin.index', ['tab' => $tab])->with('success', 'Data ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $this->guard();
        $tab = $this->tab($request);
        $data = $request->validate($this->rules($tab));

        if ($tab === 'fasilitas') {
            $data['is_active'] = $request->boolean('is_active');
            DB::table('facility_items')->where('id', $id)->update($data + ['updated_at' => now()]);
        } else {
            $this->checkCategory($tab, $data);
            if ($data['scope'] === 'campus') $data['unit_id'] = null;
            if ($data['status'] !== 'maintenance') $data['maintenance_note'] = null;
            DB::table('facilities')->where('id', $id)->whereNull('deleted_at')->update($data + ['updated_at' => now()]);
        }

        return redirect()->route('facility-admin.index', ['tab' => $tab])->with('success', 'Data diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $this->guard();
        $tab = $this->tab($request);

        if ($tab === 'fasilitas') {
            // nonaktifkan, riwayat peminjaman tetap utuh
            DB::table('facility_items')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
            $msg = 'Fasilitas dinonaktifkan.';
        } else {
            $active = DB::table('facility_bookings')->where('facility_id', $id)->whereNull('deleted_at')
                ->whereIn('status', ['approved', 'pending_screening', 'pending_unit', 'pending_coordinator'])
                ->where('end_at', '>=', now())->exists();
            if ($active) {
                return back()->withErrors(['delete' => 'Masih ada peminjaman aktif/menunggu. Ubah status ke Nonaktif saja.']);
            }
            DB::table('facilities')->where('id', $id)->update(['deleted_at' => now()]);
            $msg = 'Data dihapus.';
        }

        return redirect()->route('facility-admin.index', ['tab' => $tab])->with('success', $msg);
    }
    /**
     * Rekap Excel: peminjaman, rekap per fasilitas, data induk.
     * Koordinator + TU semua; kepsek hanya fasilitas unitnya + kampus.
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $user->load('units');
        abort_unless($user->hasAnyRole(['koordinator', 'tata_usaha', 'kepala_sekolah']), 403, 'Tidak berhak mengunduh rekap.');
        $request->validate([
            'dari'     => 'nullable|date',
            'sampai'   => 'nullable|date|after_or_equal:dari',
            'kategori' => 'nullable|string|max:50',
            'status'   => 'nullable|string|max:30',
        ]);

        $from = $request->get('dari') ?: now()->startOfMonth()->toDateString();
        $to   = $request->get('sampai') ?: now()->endOfMonth()->toDateString();
        $scopeUnits = $user->hasAnyRole(['koordinator', 'tata_usaha']) ? null : $user->units->pluck('id')->all();

        $q = DB::table('facility_bookings as b')
            ->join('facilities as f', 'f.id', '=', 'b.facility_id')
            ->join('facility_categories as c', 'c.id', '=', 'f.category_id')
            ->join('users as u', 'u.id', '=', 'b.requester_id')
            ->leftJoin('units as un', 'un.id', '=', 'f.unit_id')
            ->whereNull('b.deleted_at')
            ->where('b.start_at', '<=', $to.' 23:59:59')
            ->where('b.end_at', '>=', $from.' 00:00:00')
            ->select('b.*', 'f.name as fasilitas', 'c.name as kategori', 'un.code as unit_code', 'u.name as pemohon', 'u.nip')
            ->orderBy('b.start_at');

        if ($scopeUnits !== null) {
            $q->where(fn ($w) => $w->whereIn('f.unit_id', $scopeUnits)->orWhere('f.scope', 'campus'));
        }
        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $q->where('c.name', $request->kategori);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $q->where('b.status', $request->status);
        } else {
            $q->whereIn('b.status', ['approved', 'pending_screening', 'pending_unit', 'pending_coordinator', 'completed']);
        }
        $rows = $q->get();

        $statusLabel = [
            'pending_screening' => 'Screening TU', 'pending_unit' => 'Menunggu Kepsek', 'pending_coordinator' => 'Menunggu Koordinator',
            'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'completed' => 'Selesai',
        ];
        $head = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E3A8A']],
        ];
        $text = \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING;
        $fit = function ($sheet, int $cols) use ($head) {
            $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cols);
            $sheet->getStyle("A1:{$last}1")->applyFromArray($head);
            for ($i = 1; $i <= $cols; $i++) $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            $sheet->freezePane('A2');
        };

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // Sheet 1: peminjaman
        $s1 = $book->getActiveSheet();
        $s1->setTitle('Peminjaman');
        $s1->fromArray(['No', 'Kode', 'Fasilitas', 'Kategori', 'Unit', 'Kegiatan', 'Pemohon', 'Kode Akun', 'PIC', 'WA PIC', 'Mulai', 'Selesai', 'Durasi (jam)', 'Peserta', 'Tujuan', 'Sopir', 'Status', 'No. Surat'], null, 'A1');
        $r = 2;
        foreach ($rows as $i => $x) {
            $hours = round(Carbon::parse($x->start_at)->diffInMinutes(Carbon::parse($x->end_at)) / 60, 1);
            $s1->setCellValue("A$r", $i + 1);
            $s1->setCellValueExplicit("B$r", (string) $x->booking_code, $text);
            $s1->setCellValue("C$r", $x->fasilitas);
            $s1->setCellValue("D$r", $x->kategori);
            $s1->setCellValue("E$r", $x->unit_code ?: 'Kampus');
            $s1->setCellValue("F$r", $x->event_name ?: $x->purpose);
            $s1->setCellValue("G$r", $x->pemohon);
            $s1->setCellValueExplicit("H$r", (string) $x->nip, $text);
            $s1->setCellValue("I$r", $x->pic_name);
            $s1->setCellValueExplicit("J$r", (string) $x->pic_phone, $text);
            $s1->setCellValue("K$r", Carbon::parse($x->start_at)->format('d/m/Y H:i'));
            $s1->setCellValue("L$r", Carbon::parse($x->end_at)->format('d/m/Y H:i'));
            $s1->setCellValue("M$r", $hours);
            $s1->setCellValue("N$r", $x->participants);
            $s1->setCellValue("O$r", $x->destination);
            $s1->setCellValue("P$r", $x->driver_name ?: ($x->driver_needed ? 'Perlu sopir' : '-'));
            $s1->setCellValue("Q$r", $statusLabel[$x->status] ?? $x->status);
            $s1->setCellValueExplicit("R$r", (string) $x->letter_number, $text);
            $r++;
        }
        $fit($s1, 18);

        // Sheet 2: rekap per fasilitas
        $s2 = $book->createSheet();
        $s2->setTitle('Rekap per Fasilitas');
        $s2->fromArray(['Fasilitas', 'Kategori', 'Unit', 'Jumlah Peminjaman', 'Total Jam'], null, 'A1');
        $r = 2;
        foreach ($rows->groupBy('facility_id') as $grp) {
            $f = $grp->first();
            $s2->setCellValue("A$r", $f->fasilitas);
            $s2->setCellValue("B$r", $f->kategori);
            $s2->setCellValue("C$r", $f->unit_code ?: 'Kampus');
            $s2->setCellValue("D$r", $grp->count());
            $s2->setCellValue("E$r", round($grp->sum(fn ($x) => Carbon::parse($x->start_at)->diffInMinutes(Carbon::parse($x->end_at))) / 60, 1));
            $r++;
        }
        $fit($s2, 5);

        // Sheet 3: data induk tempat + kendaraan
        $s3 = $book->createSheet();
        $s3->setTitle('Tempat & Kendaraan');
        $s3->fromArray(['Nama', 'Kategori', 'Skala', 'Unit', 'Kapasitas', 'Akses', 'Status', 'Catatan'], null, 'A1');
        $masters = DB::table('facilities as f')
            ->join('facility_categories as c', 'c.id', '=', 'f.category_id')
            ->leftJoin('units as un', 'un.id', '=', 'f.unit_id')
            ->whereNull('f.deleted_at')
            ->select('f.*', 'c.name as kategori', 'un.code as unit_code')
            ->orderBy('c.name')->orderBy('f.name');
        if ($scopeUnits !== null) {
            $masters->where(fn ($w) => $w->whereIn('f.unit_id', $scopeUnits)->orWhere('f.scope', 'campus'));
        }
        $r = 2;
        foreach ($masters->get() as $m) {
            $s3->setCellValue("A$r", $m->name);
            $s3->setCellValue("B$r", $m->kategori);
            $s3->setCellValue("C$r", $m->scope === 'campus' ? 'Kampus' : 'Unit');
            $s3->setCellValue("D$r", $m->unit_code ?: '-');
            $s3->setCellValue("E$r", $m->capacity);
            $s3->setCellValue("F$r", $m->visibility === 'public' ? 'Umum' : 'Internal');
            $s3->setCellValue("G$r", ['active' => 'Aktif', 'maintenance' => 'Perawatan', 'inactive' => 'Nonaktif'][$m->status] ?? $m->status);
            $s3->setCellValue("H$r", $m->maintenance_note);
            $r++;
        }
        $fit($s3, 8);

        // Sheet 4: fasilitas (barang)
        $s4 = $book->createSheet();
        $s4->setTitle('Fasilitas (Barang)');
        $s4->fromArray(['Nama', 'Skala', 'Stok', 'Status'], null, 'A1');
        $r = 2;
        foreach (DB::table('facility_items')->orderBy('name')->get() as $it) {
            $s4->setCellValue("A$r", $it->name);
            $s4->setCellValue("B$r", $it->unit_scope);
            $s4->setCellValue("C$r", $it->total_stock);
            $s4->setCellValue("D$r", $it->is_active ? 'Aktif' : 'Nonaktif');
            $r++;
        }
        $fit($s4, 4);
        $book->setActiveSheetIndex(0);

        $name = 'rekap-fasilitas-'.$from.'_sd_'.$to.'.xlsx';
        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
