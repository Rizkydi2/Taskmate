<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiLogController extends Controller
{
    /**
     * FR-08 AC2: Halaman log pemanggilan AI khusus Admin (read-only + filter).
     */
    public function index(Request $request): View
    {
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        $galat = null;

        if ($dari && $sampai && $sampai < $dari) {
            $galat = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
            $dari = $sampai = null;
        }

        $query = AiLog::query();

        if ($dari) {
            $query->where('created_at', '>=', Carbon::parse($dari, 'Asia/Jakarta')->startOfDay());
        }

        if ($sampai) {
            $query->where('created_at', '<=', Carbon::parse($sampai, 'Asia/Jakarta')->endOfDay());
        }

        if ($request->filled('fitur') && in_array($request->input('fitur'), AiLog::FEATURES, true)) {
            $query->where('feature', $request->input('fitur'));
        }

        if ($request->filled('status') && in_array($request->input('status'), AiLog::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        $log = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('admin.log-ai', [
            'log' => $log,
            'galatFilter' => $galat,
            'semuaTugas' => collect(),
        ]);
    }
}
