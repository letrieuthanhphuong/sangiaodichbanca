<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use Illuminate\Http\Request;

class QuanLyDonHangController extends Controller
{
    public function danhSach()
    {
        $donhang = DonHang::with([
            'nguoidung',
            'giaohang.nhacungcap',
        ])
        ->orderByDesc('ngaytao')
        ->paginate(10);

        return view('quantri.donhang.danhsach', compact('donhang'));
    }
}
