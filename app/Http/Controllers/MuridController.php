<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MasterData\Divisi;
use App\Models\MasterData\Kelas;
use App\Models\Murid\Murid;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MuridController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:murid']);
    }

    /**
     * Cek apakah user memiliki role Superadmin atau Admin (all access, case-insensitive).
     */
    private function isAdminAllAccess($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        $roles = array_map('strtolower', $user->getRoleNames()->toArray());

        return !empty(array_intersect($roles, ['superadmin', 'admin']));
    }

    /**
     * Ambil daftar ID divisi berdasarkan role user:
     * - null  => admin / superadmin (all access semua divisi)
     * - array => ID divisi aktif sesuai role divisi user (atau [] jika tidak punya role divisi)
     */
    private function getUserScopedDivisiIds($user = null): ?array
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return [];
        }

        if ($this->isAdminAllAccess($user)) {
            return null;
        }

        $roles = array_map('strtolower', $user->getRoleNames()->toArray());
        $divisionRoles = array_intersect($roles, ['paud', 'caberawit', 'praremaja', 'remaja', 'pranikah']);

        if (empty($divisionRoles)) {
            return [];
        }

        $divisiIds = [];
        foreach ($divisionRoles as $role) {
            $divisi = Divisi::select('id')
                ->where([['nama', ucfirst($role)], ['status', true]])
                ->first();

            if ($divisi) {
                $divisiIds[] = (int) $divisi->id;
            }
        }

        return array_values(array_unique($divisiIds));
    }

    /**
     * Cek apakah user boleh mengakses action Tambah, Edit divisi/kelas, dan Kenaikan Kelas.
     * - Superadmin / Admin: all access
     * - User divisi: sesuai divisi & kelas miliknya
     */
    private function canManageDivisiKelas($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if ($this->isAdminAllAccess($user)) {
            return true;
        }

        $scopedDivisiIds = $this->getUserScopedDivisiIds($user);

        return is_array($scopedDivisiIds) && !empty($scopedDivisiIds);
    }

    public function index()
    {
        $user = Auth::user();
        $isAdminAllAccess = $this->isAdminAllAccess($user);
        $scopedDivisiIds = $this->getUserScopedDivisiIds($user);
        $canManageDivisiKelas = $this->canManageDivisiKelas($user);

        if (!$isAdminAllAccess && !empty($scopedDivisiIds)) {
            $listDivisi = Divisi::select('id', 'nama')
                ->whereIn('id', $scopedDivisiIds)
                ->where('status', true)
                ->get();

            $listKelas = Kelas::select('id', 'divisi_id', 'nama')
                ->whereIn('divisi_id', $scopedDivisiIds)
                ->where('status', true)
                ->get();

            $datas = Murid::with(['getDivisi', 'getKelas'])
                ->whereIn('divisi_id', $scopedDivisiIds)
                ->orderBy('status', 'DESC')
                ->orderBy('nama_lengkap', 'ASC')
                ->get();
        } else {
            // Admin all-access atau user tanpa role divisi (read-only view & export)
            $listDivisi = Divisi::select('id', 'nama')->where('status', true)
                ->get();

            $listKelas = Kelas::select('id', 'divisi_id', 'nama')->where('status', true)
                ->get();

            $datas = Murid::with(['getDivisi', 'getKelas'])
                ->orderBy('status', 'DESC')
                ->orderBy('nama_lengkap', 'ASC')
                ->get();
        }

        // Return view dengan data yang sudah disiapkan
        return view('pages.murid.index', compact('listDivisi', 'listKelas', 'datas', 'canManageDivisiKelas'));
    }

    /**
     * Endpoint AJAX untuk mengambil daftar kelas aktif berdasarkan divisi_id.
     */
    public function getKelas(Request $request)
    {
        $divisiId = $request->query('divisi_id');
        if (empty($divisiId)) {
            return response()->json([]);
        }

        $scopedDivisiIds = $this->getUserScopedDivisiIds();
        if ($scopedDivisiIds !== null && !in_array((int) $divisiId, $scopedDivisiIds, true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak untuk divisi ini.',
            ], 403);
        }

        $divisiExists = Divisi::where('id', $divisiId)
            ->where('status', true)
            ->exists();

        if (!$divisiExists) {
            return response()->json([]);
        }

        $listKelas = Kelas::select('id', 'divisi_id', 'nama')
            ->where('divisi_id', $divisiId)
            ->where('status', true)
            ->orderBy('nama', 'ASC')
            ->get();

        return response()->json($listKelas);
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $isAdminAllAccess = $this->isAdminAllAccess($user);
        $scopedDivisiIds = $this->getUserScopedDivisiIds($user);
        $canManageDivisiKelas = $this->canManageDivisiKelas($user);
        $isUpdate = $request->id !== null && $request->id !== '';

        // Tambah murid baru hanya boleh oleh Admin/Superadmin atau user divisi (sesuai divisinya)
        if (!$isUpdate && !$canManageDivisiKelas) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah murid.');
        }

        $existingData = null;
        if ($isUpdate) {
            $existingData = Murid::findOrFail($request->id);

            if (!$isAdminAllAccess) {
                if (!empty($scopedDivisiIds) && !in_array((int) $existingData->divisi_id, $scopedDivisiIds, true)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mengubah murid pada divisi ini.');
                }

                if (!$canManageDivisiKelas) {
                    $submittedDivisi = $request->input('divisi_id');
                    $submittedKelas  = $request->input('kelas_id');

                    if (
                        ($submittedDivisi !== null && $submittedDivisi !== '' && (int) $submittedDivisi !== (int) $existingData->divisi_id) ||
                        ($submittedKelas !== null && $submittedKelas !== '' && (int) $submittedKelas !== (int) $existingData->kelas_id)
                    ) {
                        abort(403, 'Anda tidak memiliki hak akses untuk mengubah divisi atau kelas murid.');
                    }
                }
            }
        }

        // Jika user divisi mencoba mengisi divisi_id di luar divisi miliknya -> 403
        if ($canManageDivisiKelas && !$isAdminAllAccess && $request->filled('divisi_id')) {
            if (!in_array((int) $request->divisi_id, $scopedDivisiIds, true)) {
                abort(403, 'Anda hanya dapat mengelola murid pada divisi dan kelas Anda sendiri.');
            }
        }

        $rules = [
            'nama_lengkap'   => 'required|string|max:255',
            'nama_panggilan' => 'required|string|max:255',
            'jenis_kelamin'  => 'required|in:0,1',
            'tempat_lahir'   => 'nullable|string|max:255',
            'tanggal_lahir'  => 'nullable|date',
            'alamat'         => 'nullable|string|max:255',
            'no_telp'        => 'nullable|string|max:50',
        ];

        if ($canManageDivisiKelas) {
            $rules['divisi_id'] = 'required|integer';
            $rules['kelas_id']  = 'required|integer';
            $rules['status']    = 'nullable|in:0,1';
        }

        $messages = [
            'nama_lengkap.required'   => 'Nama lengkap wajib diisi.',
            'nama_panggilan.required' => 'Nama panggilan wajib diisi.',
            'jenis_kelamin.required'  => 'Jenis kelamin wajib dipilih.',
            'divisi_id.required'      => 'Divisi wajib dipilih.',
            'kelas_id.required'       => 'Kelas wajib dipilih.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }

            toast($validator->errors()->first(), 'error');
            return back()->withErrors($validator)->withInput();
        }

        if ($canManageDivisiKelas) {
            $divisiValid = Divisi::where('id', $request->divisi_id)
                ->where('status', true)
                ->exists();

            if (!$divisiValid) {
                $errorMsg = 'Divisi yang dipilih tidak tersedia atau tidak aktif.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => $errorMsg,
                        'errors'  => ['divisi_id' => [$errorMsg]],
                    ], 422);
                }
                toast($errorMsg, 'error');
                return back()->withErrors(['divisi_id' => $errorMsg])->withInput();
            }

            $keepingSameClass = $isUpdate
                && (int) $request->divisi_id === (int) $existingData->divisi_id
                && (int) $request->kelas_id === (int) $existingData->kelas_id;

            $kelasQuery = Kelas::where('id', $request->kelas_id)
                ->where('divisi_id', $request->divisi_id);

            if (!$keepingSameClass) {
                $kelasQuery->where('status', true);
            }

            if (!$kelasQuery->exists()) {
                $errorMsg = 'Kelas yang dipilih tidak valid, tidak aktif, atau tidak sesuai dengan divisi yang dipilih.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => $errorMsg,
                        'errors'  => ['kelas_id' => [$errorMsg]],
                    ], 422);
                }
                toast($errorMsg, 'error');
                return back()->withErrors(['kelas_id' => $errorMsg])->withInput();
            }
        }

        $status = "Berhasil";
        $action = $isUpdate ? "memperbarui" : "menambahkan";
        $title  = "Data Murid";

        DB::beginTransaction();
        try {
            if ($isUpdate) {
                $data = $existingData;
            } else {
                $data = new Murid();
                $data->created_at = Carbon::now();
            }

            $data->nama_lengkap   = ucwords(strtolower($request->nama_lengkap));
            $data->nama_panggilan = ucwords(strtolower($request->nama_panggilan));
            $data->jenis_kelamin  = $request->jenis_kelamin;

            if ($canManageDivisiKelas) {
                $data->divisi_id = $request->divisi_id;
                $data->kelas_id  = $request->kelas_id;
            }

            $data->tempat_lahir   = $request->tempat_lahir;
            $data->tanggal_lahir  = $request->tanggal_lahir;
            $data->alamat         = $request->alamat;
            $data->no_telp        = $request->no_telp;
            if ($canManageDivisiKelas && $request->has('status') && $request->status !== null && $request->status !== '') {
                $data->status = (bool) ((int) $request->status);
            } else {
                $data->status = $isUpdate ? $data->status : true;
            }
            $data->updated_at     = Carbon::now();
            $data->save();

            DB::commit();

            $message = $status . " " . $action . " " . $title;

            toast($message, 'success');
            return back();
        } catch (\Exception $e) {
            DB::rollback();

            toast('Gagal. Mohon cek kembali', 'error');
            return back();
        }
    }

    /**
     * Ambil daftar murid aktif pada divisi dan kelas asal untuk modal Kenaikan Kelas.
     */
    public function getMuridForKenaikanKelas(Request $request)
    {
        $user = Auth::user();
        if (!$this->canManageDivisiKelas($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki hak akses untuk fitur kenaikan kelas.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'divisi_id' => 'required|integer',
            'kelas_id'  => 'required|integer',
        ], [
            'divisi_id.required' => 'Divisi wajib dipilih.',
            'kelas_id.required'  => 'Kelas asal wajib dipilih.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $isAdminAllAccess = $this->isAdminAllAccess($user);
        $scopedDivisiIds  = $this->getUserScopedDivisiIds($user);
        if (!$isAdminAllAccess && !in_array((int) $request->divisi_id, $scopedDivisiIds, true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda hanya dapat mengakses data murid pada divisi Anda sendiri.',
            ], 403);
        }

        $kelas = Kelas::where('id', $request->kelas_id)
            ->where('divisi_id', $request->divisi_id)
            ->first();

        if (!$kelas) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kelas asal tidak valid atau bukan milik divisi yang dipilih.',
            ], 422);
        }

        $murids = Murid::select('id', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin', 'divisi_id', 'kelas_id')
            ->where('divisi_id', $request->divisi_id)
            ->where('kelas_id', $request->kelas_id)
            ->where('status', true)
            ->orderBy('nama_lengkap', 'ASC')
            ->get()
            ->map(function ($murid) use ($kelas) {
                return [
                    'id'             => $murid->id,
                    'nama_lengkap'   => $murid->nama_lengkap,
                    'nama_panggilan' => $murid->nama_panggilan,
                    'jenis_kelamin'  => (int) $murid->jenis_kelamin,
                    'divisi_id'      => $murid->divisi_id,
                    'kelas_id'       => $murid->kelas_id,
                    'kelas_nama'     => $kelas->nama,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data'   => $murids,
        ]);
    }

    /**
     * Proses kenaikan kelas murid secara individu maupun massal dalam satu database transaction.
     */
    public function prosesKenaikanKelas(Request $request)
    {
        $user = Auth::user();
        if (!$this->canManageDivisiKelas($user)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki hak akses untuk melakukan kenaikan kelas.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'divisi_id'       => 'required|integer',
            'kelas_asal_id'   => 'required|integer',
            'kelas_tujuan_id' => 'required|integer',
            'murid_ids'       => 'required|array|min:1',
            'murid_ids.*'     => 'integer',
        ], [
            'divisi_id.required'       => 'Divisi wajib dipilih.',
            'kelas_asal_id.required'   => 'Kelas asal wajib dipilih.',
            'kelas_tujuan_id.required' => 'Kelas tujuan wajib dipilih.',
            'murid_ids.required'       => 'Pilih minimal satu murid untuk dinaikkan kelasnya.',
            'murid_ids.array'          => 'Format pilihan murid tidak valid.',
            'murid_ids.min'            => 'Pilih minimal satu murid untuk dinaikkan kelasnya.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $divisiId      = (int) $request->divisi_id;
        $kelasAsalId   = (int) $request->kelas_asal_id;
        $kelasTujuanId = (int) $request->kelas_tujuan_id;

        $isAdminAllAccess = $this->isAdminAllAccess($user);
        $scopedDivisiIds  = $this->getUserScopedDivisiIds($user);
        if (!$isAdminAllAccess && !in_array($divisiId, $scopedDivisiIds, true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda hanya dapat memproses kenaikan kelas pada divisi Anda sendiri.',
            ], 403);
        }

        if ($kelasAsalId === $kelasTujuanId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kelas asal dan kelas tujuan tidak boleh sama.',
            ], 422);
        }

        $divisi = Divisi::where('id', $divisiId)->where('status', true)->first();
        if (!$divisi) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Divisi tidak tersedia atau tidak aktif.',
            ], 422);
        }

        $kelasAsal = Kelas::where('id', $kelasAsalId)
            ->where('divisi_id', $divisi->id)
            ->first();

        if (!$kelasAsal) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kelas asal tidak ditemukan atau bukan milik divisi yang dipilih.',
            ], 422);
        }

        $kelasTujuan = Kelas::find($kelasTujuanId);
        if (!$kelasTujuan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kelas tujuan tidak ditemukan.',
            ], 422);
        }

        if ((int) $kelasTujuan->divisi_id !== (int) $kelasAsal->divisi_id || (int) $kelasTujuan->divisi_id !== (int) $divisi->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Murid tidak dapat dipindahkan ke kelas dari divisi yang berbeda.',
            ], 422);
        }

        if (!$kelasTujuan->status) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kelas tujuan tidak aktif.',
            ], 422);
        }

        $muridIds = array_values(array_unique(array_map('intval', $request->murid_ids)));
        if (empty($muridIds)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pilih minimal satu murid untuk dinaikkan kelasnya.',
            ], 422);
        }

        try {
            $updatedCount = DB::transaction(function () use ($muridIds, $divisi, $kelasAsal, $kelasTujuan) {
                $murids = Murid::whereIn('id', $muridIds)
                    ->where('divisi_id', $divisi->id)
                    ->where('kelas_id', $kelasAsal->id)
                    ->where('status', true)
                    ->lockForUpdate()
                    ->get();

                if ($murids->count() !== count($muridIds)) {
                    throw new \InvalidArgumentException('Sebagian atau seluruh murid yang dipilih tidak valid, tidak aktif, atau bukan berada di kelas asal.');
                }

                return Murid::whereIn('id', $muridIds)->update([
                    'kelas_id'   => $kelasTujuan->id,
                    'updated_at' => Carbon::now(),
                ]);
            });

            return response()->json([
                'status'        => 'success',
                'message'       => "Berhasil memindahkan {$updatedCount} murid dari {$kelasAsal->nama} ke {$kelasTujuan->nama}.",
                'updated_count' => $updatedCount,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Kenaikan kelas gagal: ' . $th->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memproses kenaikan kelas.',
            ], 500);
        }
    }

    /**
     * Toggle status aktif / non-aktif murid tanpa menghapus riwayat data.
     */
    public function toggleStatus($id)
    {
        $user = Auth::user();
        $isAdminAllAccess     = $this->isAdminAllAccess($user);
        $scopedDivisiIds      = $this->getUserScopedDivisiIds($user);
        $canManageDivisiKelas = $this->canManageDivisiKelas($user);

        if (!$canManageDivisiKelas) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki hak akses untuk mengubah status murid.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $data = Murid::findOrFail($id);

            if (!$isAdminAllAccess && !in_array((int) $data->divisi_id, $scopedDivisiIds, true)) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Akses ditolak. Anda tidak dapat mengubah status murid di luar divisi Anda.',
                ], 403);
            }

            $data->status     = !$data->status;
            $data->updated_at = Carbon::now();
            $data->save();

            DB::commit();

            $statusText = $data->status ? 'diaktifkan' : 'dinonaktifkan';

            return response()->json([
                'status'    => 'success',
                'is_active' => (bool) $data->status,
                'message'   => "Data murid {$data->nama_lengkap} berhasil {$statusText}.",
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Gagal mengubah status Data Murid: ' . $th->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengubah status data murid karena kesalahan sistem.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $isAdminAllAccess     = $this->isAdminAllAccess($user);
        $scopedDivisiIds      = $this->getUserScopedDivisiIds($user);
        $canManageDivisiKelas = $this->canManageDivisiKelas($user);

        if (!$canManageDivisiKelas) {
            return response()->json([
                'status'     => 'error',
                'keterangan' => 'Anda tidak memiliki hak akses untuk menonaktifkan murid.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $data = Murid::findOrFail($id);

            if (!$isAdminAllAccess && !empty($scopedDivisiIds) && !in_array((int) $data->divisi_id, $scopedDivisiIds, true)) {
                DB::rollBack();
                return response()->json([
                    'status'     => 'error',
                    'keterangan' => 'Anda tidak memiliki hak akses untuk menghapus murid pada divisi ini.',
                ], 403);
            }

            $data->status     = false;
            $data->updated_at = Carbon::now();
            $data->save();

            DB::commit();

            return response()->json([
                'status'     => 'success',
                'keterangan' => '',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status'     => 'error',
                'keterangan' => 'karena ada kesalahan di sistem'
            ]);
        }
    }

    public function exportExcel()
    {
        $user = Auth::user();
        $isAdminAllAccess = $this->isAdminAllAccess($user);
        $scopedDivisiIds  = $this->getUserScopedDivisiIds($user);

        // Admin all access (dan user tanpa batasan divisi) mengekspor semua divisi aktif;
        // user divisi mengekspor sheet divisi miliknya.
        $listDivisi = Divisi::select('id', 'nama')->where('status', true)
            ->get();

        if (!$isAdminAllAccess && !empty($scopedDivisiIds)) {
            $listDivisi = Divisi::select('id', 'nama')->whereIn('id', $scopedDivisiIds)
                ->where('status', true)
                ->get();
        }

        $style_border = [
			'borders' => [
				'allBorders' => [
					'borderStyle' => Border::BORDER_THIN,
				],
			],
			'alignment' => [
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true,
			],
		];

		$style_header = [
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true,
			],
			'fill'  => [
				'fillType' => Fill::FILL_SOLID,
				'startColor' => ['rgb' => 'EEEEEE'],
			],
			'font' => [
				'size' => 10,
				'bold' => true,
			],
		];

        $style_right = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]];
        $style_left = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]];
        $style_center = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]];

        $fields = [
            ['field' => 'no', 'name' => 'No.', 'style' => 'center'],
            ['field' => 'nama_lengkap', 'name' => 'Nama Lengkap', 'style' => 'left'],
            ['field' => 'nama_panggilan', 'name' => 'Nama Panggilan', 'style' => 'left'],
            ['field' => 'jenis_kelamin', 'name' => 'Jenis Kelamin', 'style' => 'left'],
            ['field' => 'kelas_id', 'name' => 'Kelas', 'style' => 'left'],
            ['field' => 'tempat_lahir', 'name' => 'Tempat Lahir', 'style' => 'left'],
            ['field' => 'tanggal_lahir', 'name' => 'Tanggal Lahir', 'style' => 'center'],
            ['field' => 'alamat', 'name' => 'Alamat', 'style' => 'left'],
            ['field' => 'no_telp', 'name' => 'No. Telp', 'style' => 'left'],
        ];

		$title = "Data Murid";
        $sheetActiveName = "Paud";

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator("PJP Online Pagesangan II")->setLastModifiedBy("PJP Online Pagesangan II")->setTitle($title)->setSubject($title)->setDescription($title);


        foreach($listDivisi as $key => $divisi) {
            if ($key <= 0) {
                $sheetActiveName = $divisi->nama;

                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $sheet = $spreadsheet->createSheet();
            }

            $sheet->setTitle($divisi->nama);

            $col = $colAwal = 1;
            $row = 1;

            foreach ($fields as $field) {
                $sheet->setCellValueExplicitByColumnAndRow($col, $row, (string)$field['name'], DataType::TYPE_STRING);
                $sheet->getColumnDimension($sheet->getCell($sheet->getCellByColumnAndRow($col, $row)->getCoordinate())->getColumn())->setAutoSize(true);
                $col++;
            }

            $sheet->getStyleByColumnAndRow($colAwal, $row, $col-1, $row)->applyFromArray($style_border);
            $sheet->getStyleByColumnAndRow($colAwal, $row, $col-1, $row)->applyFromArray($style_header);

            $row++;
            $rowAwal = $row;


            $listMurid = Murid::with('getKelas')
                ->where([['divisi_id', $divisi->id], ['status', true]])
                ->orderBy('kelas_id', 'ASC')
                ->orderBy('nama_lengkap', 'ASC')
                ->get();


            foreach ($listMurid as $index => $murid) {
                $col = $colAwal;

                foreach ($fields as $field) {

                    if ($field['field'] == 'no') {
                        $sheet->setCellValueExplicitByColumnAndRow($col, $row, ++$index, DataType::TYPE_NUMERIC);
                        $sheet->getColumnDimension($sheet->getCell($sheet->getCellByColumnAndRow($col, $row)->getCoordinate())->getColumn())->setAutoSize(true);
                        $col++;
                    } else {
                        if ($field['field'] == 'jenis_kelamin') {
                            $value = $murid[$field['field']] == 1 ? "Laki - laki" : "Perempuan";
                            $sheet->setCellValueExplicitByColumnAndRow($col, $row, (string)$value, DataType::TYPE_STRING);
                        } else if ($field['field'] == 'kelas_id') {
                            $value = !empty($murid->getKelas) ? $murid->getKelas->nama : '-';
                            $sheet->setCellValueExplicitByColumnAndRow($col, $row, (string)$value, DataType::TYPE_STRING);
                        } else {
                            $sheet->setCellValueExplicitByColumnAndRow($col, $row, (string)$murid[$field['field']], DataType::TYPE_STRING);
                        }

                        $sheet->getColumnDimension($sheet->getCell($sheet->getCellByColumnAndRow($col, $row)->getCoordinate())->getColumn())->setAutoSize(true);
                        $col++;
                    }

                    if ($field['style'] == 'left') {
                        $sheet->getStyle($sheet->getCellByColumnAndRow($col-1, $row)->getCoordinate())->applyFromArray($style_left);
                    } else if ($field['style'] == 'right') {
                        $sheet->getStyle($sheet->getCellByColumnAndRow($col-1, $row)->getCoordinate())->applyFromArray($style_right);
                    } else {
                        $sheet->getStyle($sheet->getCellByColumnAndRow($col-1, $row)->getCoordinate())->applyFromArray($style_center);
                    }
                }

                $row++;
            }

            $sheet->getStyleByColumnAndRow($colAwal, $rowAwal, $col-1, $row-1)->applyFromArray($style_border);
        }

        // set sheet as the active sheet
		$spreadsheet->setActiveSheetIndexByName($sheetActiveName);

        $writer = new Xlsx($spreadsheet);
        $response = new StreamedResponse(
            function () use ($writer) {
                $writer->save('php://output');
            }
        );

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$title.'.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
