<?php

namespace App\Http\Controllers;

use App\Models\GioHang;
use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ThanhToanController extends Controller
{
    // Hiển thị trang thanh toán
    public function hienThi(Request $yeucau)
    {
        $giohang = GioHang::with([
            'sanpham.hinhanh',
            'sanpham.nhacungcap'
        ])
        ->where('id_nguoidung', Auth::id())
        ->whereHas('sanpham', fn ($q) => $q->hienThi())
        ->get();
        
        $nguoidung = Auth::user();

        if ($giohang->isEmpty()) {
            return redirect()->route('giohang.xem')->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Giỏ hàng trống',
                'noidung' => 'Bạn chưa có sản phẩm để thanh toán.',
            ]);
        }

        // Tọa độ GPS của khách hàng
        $vidoKhach = $yeucau->input('vido');
        $kinhdoKhach = $yeucau->input('kinhdo');

        $tongtien = 0;
        $tongPhiShip = 0;
        $phishipcuahang = [];

        // Nhóm sản phẩm theo nhà cung cấp
        $theocuahang = $giohang->groupBy(
            fn ($dong) => $dong->sanpham->id_nhacungcap
        );

        foreach ($theocuahang as $idNhacungcap => $cacdong) {
            $nhacungcap = $cacdong->first()->sanpham->nhacungcap;

            $tienHang = $cacdong->sum(
                fn ($dong) => $dong->soluong * $dong->sanpham->gia
            );

            $tongtien += $tienHang;

            // Mặc định chưa tính được phí ship nếu thiếu tọa độ
            $khoangCach = null;
            $phiShip = 0;

            if (
                $vidoKhach !== null &&
                $kinhdoKhach !== null &&
                $nhacungcap &&
                $nhacungcap->vido !== null &&
                $nhacungcap->kinhdo !== null
            ) {
                $khoangCach = $this->tinhKhoangCach(
                    (float) $vidoKhach,
                    (float) $kinhdoKhach,
                    (float) $nhacungcap->vido,
                    (float) $nhacungcap->kinhdo
                );

                $phiShip = $this->tinhPhiVanChuyen($khoangCach);
            }

            $tongPhiShip += $phiShip;

            $phishipcuahang[$idNhacungcap] = [
                'tencuahang' => $nhacungcap->tencuahang ?? 'Nhà cung cấp',
                'khoangcach' => $khoangCach,
                'phiship' => $phiShip,
            ];
        }

        $tongthanhtoan = $tongtien + $tongPhiShip;

        return view('thanhtoan.hienthi', compact(
            'giohang',
            'theocuahang',
            'tongtien',
            'tongPhiShip',
            'tongthanhtoan',
            'phishipcuahang',
            'vidoKhach',
            'kinhdoKhach',
            'nguoidung'
        ));
    }
    // Tính khoảng cách giữa khách hàng và nhà cung cấp (km)
    private function tinhKhoangCach($vidoKhach, $kinhdoKhach, $vidoShop, $kinhdoShop)
    {
        $banKinhTraiDat = 6371;

        $deltaVido = deg2rad($vidoShop - $vidoKhach);
        $deltaKinhdo = deg2rad($kinhdoShop - $kinhdoKhach);

        $a = sin($deltaVido / 2) ** 2
            + cos(deg2rad($vidoKhach))
            * cos(deg2rad($vidoShop))
            * sin($deltaKinhdo / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $banKinhTraiDat * $c;
    }

    // Tính phí vận chuyển theo khoảng cách
    private function tinhPhiVanChuyen($khoangCach)
    {
        if ($khoangCach <= 5) {
            $phiShipCoBan = 0;
        } elseif ($khoangCach <= 10) {
            $phiShipCoBan = 15000;
        } elseif ($khoangCach <= 50) {
            // Từ 10km đến 50km: cứ mỗi 5km cộng thêm 5.000đ
            $phiShipCoBan = 15000 + ceil(($khoangCach - 10) / 5) * 5000;
        } else {
            $phiShipCoBan = 120000;
        }

        return $phiShipCoBan;
    }
}