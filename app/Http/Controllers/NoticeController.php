<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $notices = $request->user()->notices()->paginate(20);
        $request->user()->notices()->where('read', false)->update(['read' => true]);
        return view('notices.index', ['notices' => $notices]);
    }
}
