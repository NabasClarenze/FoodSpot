<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportEvidenceController extends Controller
{
    public function __invoke(Request $request, int $report)
    {
        if ((int) $request->session()->get('admin_id', 0) < 1) {
            return response()->json(['error' => 'Admin sign-in is required.'], 401);
        }

        $path = DB::table('community_reports')->where('id', $report)->value('evidence_path');
        if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path);
    }
}
