<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use Illuminate\Http\Request;

class QuanLyTaiKhoanController extends Controller
{
    public function danhSach(Request $yeucau)
    {
        $vaitro = $yeucau->query('vaitro', 'tatca');
        $trangthai = $yeucau->query('trangthai', 'tatca');

        if (!in_array($vaitro, ['tatca', 'khachhang', 'nhacungcap'])) {
            $vaitro = 'tatca';
        }

        if (!in_array($trangthai, ['tatca', 'hoatdong', 'khoa'])) {
            $trangthai = 'tatca';
        }

        $thongke = [
            'tatca' => NguoiDung::whereIn('vaitro', ['khachhang', 'nhacungcap'])->count(),
            'khachhang' => NguoiDung::where('vaitro', 'khachhang')->count(),
            'nhacungcap' => NguoiDung::where('vaitro', 'nhacungcap')->count(),
        ];

        $truyvan = NguoiDung::whereIn('vaitro', ['khachhang', 'nhacungcap']);

        if ($vaitro !== 'tatca') {
            $truyvan->where('vaitro', $vaitro);
        }

        if ($trangthai !== 'tatca') {
            $truyvan->where('trangthai', $trangthai);
        }

        $tenTrang = match ($vaitro) {
            'khachhang' => 'trangkhachhang',
            'nhacungcap' => 'trangnhacungcap',
            default => 'trangtatca',
        };

        $danhsach = $truyvan
            ->orderByDesc('ngaytao')
            ->paginate(10, ['*'], $tenTrang)
            ->withQueryString();

        return view('quantri.taikhoan', compact(
            'danhsach',
            'vaitro',
            'trangthai',
            'thongke'
        ));
    }

    public function doiTrangThai(NguoiDung $nguoidung)
    {
        if ($nguoidung->vaitro === 'quantri') {
            return back();
        }

        $trangthaiMoi = $nguoidung->trangthai === 'hoatdong'
            ? 'khoa'
            : 'hoatdong';

        $nguoidung->update([
            'trangthai' => $trangthaiMoi,
        ]);

        return back()->with('thongbao', [
            'loai' => 'thanhcong',
            'tieude' => $trangthaiMoi === 'khoa'
                ? 'Đã khóa tài khoản'
                : 'Đã mở khóa tài khoản',
            'noidung' => 'Tài khoản đã được cập nhật trạng thái.',
        ]);
    }
}
