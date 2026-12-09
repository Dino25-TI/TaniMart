<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketplaceNoticeController extends Controller
{
    public function index(Request $request)
    {
        $notices = DB::table('marketplace_notices')->where('user_id', $request->user()->id)->latest('id')->paginate(20);
        return view('auth.notices', compact('notices'));
    }

    public function read(Request $request, int $notice)
    {
        $row = DB::table('marketplace_notices')->where('user_id', $request->user()->id)->where('id', $notice)->first();
        abort_unless($row, 404);
        DB::table('marketplace_notices')->where('id', $row->id)->where('user_id', $request->user()->id)->update(['read_at' => now()]);
        return redirect($row->path);
    }
}
