<?php

namespace App\Http\Controllers;

use App\Models\ProductHistoryLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductHistoryController extends Controller
{
    public function index()
    {
        $logs = ProductHistoryLog::with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        $order = request('sort', 'desc'); // default: newest first

        $logs = ProductHistoryLog::with('user')
            ->orderBy('created_at', $order)
            ->get();

        return view('products-history.history', compact('logs'));
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


}
