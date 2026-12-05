<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use Illuminate\Support\Facades\Auth;

class DonHangController extends Controller
{
    // Hiển thị lịch sử đơn hàng của khách hàng
    public function lichSu()
    {
        $donhang = DonHang::where('id_nguoidung', Auth::id())
            ->orderByDesc('ngaytao')
            ->get();

        return view('donhang.lichsu', compact('donhang'));
    }
    public function chiTiet($id)
    {
        $donhang = DonHang::where('id_nguoidung', Auth::id())
            ->where('id_donhang', $id)
            ->with('chitietdonhang')
            ->firstOrFail();

        return view('donhang.chitiet', compact('donhang'));
    }
}