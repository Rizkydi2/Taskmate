<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiLogController extends Controller
{
    /**
     * TM-15 / FR-08 AC2: Halaman log pemanggilan AI khusus Admin (read-only + filter).
     */
    public function index(Request $request): View
    {
        $dariRaw = $request->input('dari');
        $sampaiRaw = $request->input('sampai');
        $dari = null;
        $sampai = null;
        $galat = null;

        if ($dariRaw) {
            try {
                $dari = Carbon::parse((string) $dariRaw, 'Asia/Jakarta')->startOfDay();
            } catch (Throwable) {
                $galat = 'Format tanggal filter tidak valid.';
            }
        }

        if ($sampaiRaw) {
            try {
                $sampai = Carbon::parse((string) $sampaiRaw, 'Asia/Jakarta')->endOfDay();
            } catch (Throwable) {
                $galat = 'Format tanggal filter tidak valid.';
            }
        }

        if ($dari && $sampai && $sampai->lt($dari)) {
            $galat = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
            $dari = $sampai = null;
        }

        $query = AiLog::query();

        if ($dari) {
            $query->where('created_at', '>=', $dari);
        }

        if ($sampai) {
            $query->where('created_at', '<=', $sampai);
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
