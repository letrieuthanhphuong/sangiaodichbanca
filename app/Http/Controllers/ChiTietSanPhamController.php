<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Models\LichSuNguoiDung;
use Illuminate\Support\Facades\Auth;

class ChiTietSanPhamController extends Controller
{
    public function hienChiTiet($id)
    {
        // Chỉ xem được sản phẩm đã duyệt và chưa bị ẩn (hết hàng vẫn xem được).
        // Sản phẩm chờ duyệt, bị từ chối hoặc bị ẩn, hoặc id không có thật, thì trả về 404.
        $sanpham = SanPham::with(['hinhanh', 'nhacungcap', 'danhmuc', 'loaica'])
            ->where('trangthaiduyet', 'daduyet')
            ->whereIn('trangthai', ['dangban', 'hethang'])
            ->findOrFail($id);
        // Ghi nhận lịch sử xem sản phẩm của khách hàng đã đăng nhập
        if (Auth::check() && Auth::user()->vaitro === 'khachhang') {
            LichSuNguoiDung::create([
                'id_nguoidung' => Auth::id(),
                'loaihanhdong' => 'xem',
                'id_sanpham' => $sanpham->id_sanpham,
                'tukhoa' => null,
            ]);
        }

        // Sản phẩm cùng danh mục đang bán, trừ chính nó, lấy ngẫu nhiên 3 cái
        $lienquan = SanPham::hienThi()
            ->with(['hinhanh', 'nhacungcap'])
            ->where('id_danhmuc', $sanpham->id_danhmuc)
            ->where('id_sanpham', '!=', $sanpham->id_sanpham)
            ->inRandomOrder()
            ->take(3)
            ->get();

        return view('sanpham.chitiet', compact('sanpham', 'lienquan'));
        
    }
}