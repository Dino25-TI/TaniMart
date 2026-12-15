<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketplaceNoticeController extends Controller
{
    public function index(Request $request)
    {
        $notices = DB::table('marketplace_notices')->where('user_id', $request->user()->id)->where('scope', 'marketplace')->latest('id')->paginate(20);
        return view('auth.notices', compact('notices'));
    }

    public function read(Request $request, int $notice)
    {
        return $this->openNotice($request, $notice, 'marketplace');
    }

    public function adminIndex(Request $request)
    {
        $notices = DB::table('marketplace_notices')->where('user_id', $request->user()->id)->where('scope', 'admin')->latest('id')->paginate(20);
        return response()->view('admin.notices', compact('notices'))->header('Cache-Control', 'private, no-store');
    }

    public function adminRead(Request $request, int $notice)
    {
        return $this->openNotice($request, $notice, 'admin');
    }

    private function openNotice(Request $request, int $notice, string $scope)
    {
        $row = DB::table('marketplace_notices')->where('user_id', $request->user()->id)->where('scope', $scope)->where('id', $notice)->first();
        abort_unless($row, 404);
        abort_unless(str_starts_with($row->path, '/') && !str_starts_with($row->path, '//') && !str_contains($row->path, '\\'), 422);
        DB::table('marketplace_notices')->where('id', $row->id)->where('user_id', $request->user()->id)->where('scope', $scope)->update(['read_at' => $row->read_at ?? now()]);
        return redirect($row->path);
    }
}
