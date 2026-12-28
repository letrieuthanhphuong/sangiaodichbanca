<?php

namespace App\Http\Controllers\NhaCungCap;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BangDieuKhienController extends Controller
{
    public function tongQuan()
    {
        $cuahang = Auth::user()->nhacungcap;
        $idNhaCungCap = $cuahang->id_nhacungcap;

        $thangNay = Carbon::now('Asia/Ho_Chi_Minh')->startOfMonth();
        $hienTai = Carbon::now('Asia/Ho_Chi_Minh');

        $thongkeDonHang = DB::table('giaohang as gh')
            ->join('donhang as dh', 'gh.id_donhang', '=', 'dh.id_donhang')
            ->where('gh.id_nhacungcap', $idNhaCungCap)
            ->whereBetween('dh.ngaytao', [
                $thangNay->toDateTimeString(),
                $hienTai->toDateTimeString(),
            ])
            ->selectRaw('COUNT(DISTINCT dh.id_donhang) as tongdonhang')
            ->selectRaw("
                COUNT(DISTINCT CASE
                    WHEN dh.trangthaidonhang = 'hoanthanh'
                    THEN dh.id_donhang
                END) as hoanthanh
            ")
            ->selectRaw("
                COUNT(DISTINCT CASE
                    WHEN dh.trangthaidonhang = 'dahuy'
                    THEN dh.id_donhang
                END) as dahuy
            ")
            ->selectRaw("
                COUNT(DISTINCT CASE
                    WHEN COALESCE(dh.trangthaidonhang, '') NOT IN ('hoanthanh', 'dahuy')
                    THEN dh.id_donhang
                END) as choxuly
            ")
            ->first();

        $thongke = [
            'dangban' => $cuahang->sanpham()
                ->where('trangthaiduyet', 'daduyet')
                ->where('trangthai', 'dangban')
                ->count(),

            'donhang' => (int) ($thongkeDonHang->tongdonhang ?? 0),
            'donhanghoanthanh' => (int) ($thongkeDonHang->hoanthanh ?? 0),
            'donhangdahuy' => (int) ($thongkeDonHang->dahuy ?? 0),
            'donhangchoxuly' => (int) ($thongkeDonHang->choxuly ?? 0),

            'doanhthuthang' => DB::table('chitietdonhang as ct')
                ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
                ->where('ct.id_nhacungcap', $idNhaCungCap)
                ->where('dh.trangthaidonhang', 'hoanthanh')
                ->whereBetween('dh.ngaycapnhat', [
                    $thangNay->toDateTimeString(),
                    $hienTai->toDateTimeString(),
                ])
                ->sum('ct.thanhtien'),
        ];

        return view('nhacungcap.tongquan', compact('cuahang', 'thongke'));
    }

    // Lấy dữ liệu doanh thu để vẽ biểu đồ
    public function duLieuBieuDo(Request $yeucau)
    {
        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        $loai = $yeucau->input('loai', 'thang');
        $hienTai = Carbon::now('Asia/Ho_Chi_Minh');

        if (!in_array($loai, ['ngay', 'thang', 'nam'])) {
            return response()->json(['loi' => 'Kiểu thống kê không hợp lệ.'], 422);
        }

        $nam = (int) $yeucau->input('nam', $hienTai->year);
        $thang = (int) $yeucau->input('thang', $hienTai->month);

        if ($nam < 2000 || $nam > $hienTai->year) {
            return response()->json(['loi' => 'Năm thống kê không hợp lệ.'], 422);
        }

        if ($thang < 1 || $thang > 12) {
            return response()->json(['loi' => 'Tháng thống kê không hợp lệ.'], 422);
        }

        $duLieu = collect();
        $cacCot = [];

        if ($loai === 'ngay') {
            $batDau = Carbon::create($nam, $thang, 1)->startOfMonth();

            if ($batDau->gt($hienTai)) {
                return response()->json(['loi' => 'Không thể xem thời gian trong tương lai.'], 422);
            }

            $ketThuc = $batDau->copy()->endOfMonth();

            if ($ketThuc->gt($hienTai)) {
                $ketThuc = $hienTai->copy();
            }

            $duLieu = DB::table('chitietdonhang as ct')
                ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
                ->where('ct.id_nhacungcap', $idNhaCungCap)
                ->where('dh.trangthaidonhang', 'hoanthanh')
                ->whereBetween('dh.ngaycapnhat', [
                    $batDau->toDateTimeString(),
                    $ketThuc->toDateTimeString(),
                ])
                ->selectRaw('DATE(dh.ngaycapnhat) as moc, SUM(ct.thanhtien) as doanhthu')
                ->groupByRaw('DATE(dh.ngaycapnhat)')
                ->get()
                ->keyBy('moc');

            for ($ngay = $batDau->copy(); $ngay->lte($ketThuc); $ngay->addDay()) {
                $moc = $ngay->format('Y-m-d');

                $cacCot[] = [
                    'nhan' => $ngay->format('d/m'),
                    'doanhThu' => (float) ($duLieu[$moc]->doanhthu ?? 0),
                    'tuNgay' => $moc,
                    'denNgay' => $moc,
                ];
            }
        } elseif ($loai === 'thang') {
            $batDau = Carbon::create($nam, 1, 1)->startOfYear();
            $ketThuc = Carbon::create($nam, 12, 31)->endOfDay();

            if ($nam === $hienTai->year) {
                $ketThuc = $hienTai->copy();
            }

            $duLieu = DB::table('chitietdonhang as ct')
                ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
                ->where('ct.id_nhacungcap', $idNhaCungCap)
                ->where('dh.trangthaidonhang', 'hoanthanh')
                ->whereBetween('dh.ngaycapnhat', [
                    $batDau->toDateTimeString(),
                    $ketThuc->toDateTimeString(),
                ])
                ->selectRaw('MONTH(dh.ngaycapnhat) as moc, SUM(ct.thanhtien) as doanhthu')
                ->groupByRaw('MONTH(dh.ngaycapnhat)')
                ->get()
                ->keyBy('moc');

            $soThang = $nam === $hienTai->year ? $hienTai->month : 12;

            for ($i = 1; $i <= $soThang; $i++) {
                $batDauThang = Carbon::create($nam, $i, 1);

                $cacCot[] = [
                    'nhan' => 'Tháng ' . $i,
                    'doanhThu' => (float) ($duLieu[$i]->doanhthu ?? 0),
                    'tuNgay' => $batDauThang->format('Y-m-d'),
                    'denNgay' => $batDauThang->copy()->endOfMonth()->min($hienTai)->format('Y-m-d'),
                ];
            }
        } else {
            $namDauTien = DB::table('chitietdonhang as ct')
                ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
                ->where('ct.id_nhacungcap', $idNhaCungCap)
                ->where('dh.trangthaidonhang', 'hoanthanh')
                ->min(DB::raw('YEAR(dh.ngaycapnhat)'));

            $namDauTien = $namDauTien ?: $hienTai->year;

            $duLieu = DB::table('chitietdonhang as ct')
                ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
                ->where('ct.id_nhacungcap', $idNhaCungCap)
                ->where('dh.trangthaidonhang', 'hoanthanh')
                ->where('dh.ngaycapnhat', '<=', $hienTai->toDateTimeString())
                ->selectRaw('YEAR(dh.ngaycapnhat) as moc, SUM(ct.thanhtien) as doanhthu')
                ->groupByRaw('YEAR(dh.ngaycapnhat)')
                ->get()
                ->keyBy('moc');

            for ($i = (int) $namDauTien; $i <= $hienTai->year; $i++) {
                $cacCot[] = [
                    'nhan' => (string) $i,
                    'doanhThu' => (float) ($duLieu[$i]->doanhthu ?? 0),
                    'tuNgay' => $i . '-01-01',
                    'denNgay' => $i === $hienTai->year
                        ? $hienTai->format('Y-m-d')
                        : $i . '-12-31',
                ];
            }
        }

        return response()->json([
            'loai' => $loai,
            'nam' => $nam,
            'thang' => $thang,
            'duLieu' => $cacCot,
        ]);
    }

    // Lấy doanh thu và sản phẩm bán chạy khi bấm vào cột
    public function chiTietDoanhThu(Request $yeucau)
    {
        $yeucau->validate([
            'tuNgay' => 'required|date',
            'denNgay' => 'required|date|after_or_equal:tuNgay',
        ]);

        // Đồng bộ múi giờ Việt Nam
        $tuNgay = Carbon::parse(
            $yeucau->tuNgay,
            'Asia/Ho_Chi_Minh'
        )->startOfDay();

        $denNgay = Carbon::parse(
            $yeucau->denNgay,
            'Asia/Ho_Chi_Minh'
        )->endOfDay();

        $hienTai = Carbon::now('Asia/Ho_Chi_Minh');

        if ($tuNgay->gt($hienTai)) {
            return response()->json([
                'loi' => 'Không thể xem thời gian trong tương lai.'
            ], 422);
        }

        // Nếu ngày kết thúc là hôm nay thì chỉ tính đến thời điểm hiện tại
        if ($denNgay->gt($hienTai)) {
            $denNgay = $hienTai->copy();
        }

        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        $truyVan = DB::table('chitietdonhang as ct')
            ->join('donhang as dh', 'ct.id_donhang', '=', 'dh.id_donhang')
            ->where('ct.id_nhacungcap', $idNhaCungCap)
            ->where('dh.trangthaidonhang', 'hoanthanh')
            ->whereBetween('dh.ngaycapnhat', [
                $tuNgay->toDateTimeString(),
                $denNgay->toDateTimeString(),
            ]);

        $doanhThu = (clone $truyVan)->sum('ct.thanhtien');

        $sanPhamBanChay = (clone $truyVan)
            ->select(
                'ct.id_sanpham',
                'ct.tensanpham'
            )
            ->selectRaw('SUM(ct.soluong) as soluongban')
            ->selectRaw('SUM(ct.thanhtien) as doanhthu')
            ->groupBy('ct.id_sanpham', 'ct.tensanpham')
            ->orderByDesc('soluongban')
            ->get();

        return response()->json([
            'tuNgay' => $tuNgay->format('d/m/Y'),
            'denNgay' => $denNgay->format('d/m/Y'),
            'doanhThu' => (float) $doanhThu,
            'sanPhamBanChay' => $sanPhamBanChay,
        ]);
    }

}
