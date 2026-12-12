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
    public function hoanTien($id)
    {
        $donhang = DonHang::with('giaohang')
            ->where('id_donhang', $id)
            ->firstOrFail();

        if ($donhang->trangthaidonhang !== 'dahuy' ||$donhang->trangthaithanhtoan !== 'chohoantien') {
            return back()->with('loi', 'Đơn hàng không đủ điều kiện hoàn tiền.');
        }

        $cacGiaoHang = $donhang->giaohang;

        if ($cacGiaoHang->isEmpty() ||$cacGiaoHang->contains(fn ($giaoHang) =>$giaoHang->trangthaihoantien !== 'daxacnhan')) {
            return back()->with('loi', 'Chưa có đủ xác nhận hoàn tiền từ các nhà cung cấp.');
        }

        $donhang->update(['trangthaithanhtoan' => 'hoantien',]);

        return back()->with('thanhcong', 'Đã xác nhận hoàn tiền thành công cho đơn hàng #' . $id);
    }
}
