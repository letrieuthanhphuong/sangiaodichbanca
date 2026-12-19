<?php

namespace App\Http\Controllers;

use App\Models\DanhMuc;
use App\Models\NhaCungCap;
use App\Models\SanPham;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Services\GoiYSanPhamService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class TrangChuController extends Controller
{
    public function hienTrangChu(Request $yeucau,GoiYSanPhamService $goiYSanPhamService)
    {
        // Danh mục kèm số sản phẩm đang hiển thị
        $danhmuc = DanhMuc::where('trangthai', 1)
            ->withCount(['sanpham as soluong' => function ($truyvan) {
                $truyvan->hienThi();
            }])
            ->get();

        // Cửa hàng đã được duyệt
        $cuahang = NhaCungCap::where('trangthaiduyet', 'daduyet')
        ->withCount(['sanpham as soluong' => function ($truyvan) {
            $truyvan->hienThi();
        }])
        ->orderByDesc('soluong')
        ->orderByDesc('ngayduyet')
        ->paginate(4, ['*'], 'trangcuahang')
        ->withQueryString();

        // Cá mới đăng
        $danhsachca = SanPham::hienThi()
        ->with(['hinhanh', 'nhacungcap'])
        ->orderByDesc('ngaytao')
        ->orderByDesc('id_sanpham')
        ->paginate(6)
        ->fragment('canhmoi')
        ->withQueryString();

        // Lấy danh sách sản phẩm gợi ý cá nhân hóa
        $coDuLieuCaNhanHoa = false;
        $danhSachCaNhanHoa = collect();

        if (Auth::check()) {
            $danhSachLoaiCa = $goiYSanPhamService
                ->layGoiYCaNhanHoa(Auth::id());

            // Gom sản phẩm của các loài cá thành một danh sách
            $danhSachSanPham = $danhSachLoaiCa
                ->flatMap(function ($loaiCa) {
                    return $loaiCa['sanpham'];
                })
                ->values();

            $coDuLieuCaNhanHoa = $danhSachSanPham->isNotEmpty();

            // Phân trang theo sản phẩm
            $soLuongMoiTrang = 3;
            $trangHienTai = LengthAwarePaginator::resolveCurrentPage('tranggoiy');
            $tongSoSanPham = $danhSachSanPham->count();

            $danhSachCaNhanHoa = new LengthAwarePaginator(
                $danhSachSanPham
                    ->forPage($trangHienTai, $soLuongMoiTrang)
                    ->values(),
                $tongSoSanPham,
                $soLuongMoiTrang,
                $trangHienTai,
                [
                    'pageName' => 'tranggoiy',
                    'path' => $yeucau->url(),
                    'query' => $yeucau->query(),
                    'fragment' => 'goiy-ca-nhan',
                ]
            );
        }

        // Lấy tọa độ khách hàng
        $vidoKhach = $yeucau->input('vido');
        $kinhdoKhach = $yeucau->input('kinhdo');

        $coViTri = is_numeric($vidoKhach)
            && is_numeric($kinhdoKhach)
            && $vidoKhach >= -90 && $vidoKhach <= 90
            && $kinhdoKhach >= -180 && $kinhdoKhach <= 180;

        // Tính khoảng cách đến từng cửa hàng
        if ($coViTri) {
            foreach ($cuahang as $ch) {
                $ch->khoang_cach_km = null;

                if (is_numeric($ch->vido) && is_numeric($ch->kinhdo)) {
                    $ch->khoang_cach_km = round(
                        $this->tinhKhoangCachKm(
                            (float) $vidoKhach,
                            (float) $kinhdoKhach,
                            (float) $ch->vido,
                            (float) $ch->kinhdo
                        ),
                        1
                    );
                }
            }

            // Tính khoảng cách cho sản phẩm
            foreach ($danhsachca as $ca) {
                $ca->khoang_cach_km = null;
                $ch = $ca->nhacungcap;

                if ($ch && is_numeric($ch->vido) && is_numeric($ch->kinhdo)) {
                    $ca->khoang_cach_km = round(
                        $this->tinhKhoangCachKm(
                            (float) $vidoKhach,
                            (float) $kinhdoKhach,
                            (float) $ch->vido,
                            (float) $ch->kinhdo
                        ),
                        1
                    );
                }
            }
        }

        return view('trangchu', compact(
            'danhmuc',
            'cuahang',
            'danhsachca',
            'danhSachCaNhanHoa',
            'coDuLieuCaNhanHoa'
        ));
    }

    // Tính khoảng cách đường chim bay
    private function tinhKhoangCachKm(
        float $vido1,
        float $kinhdo1,
        float $vido2,
        float $kinhdo2
    ): float {
        $bankinh = 6371;

        $dVido = deg2rad($vido2 - $vido1);
        $dKinhdo = deg2rad($kinhdo2 - $kinhdo1);

        $a = sin($dVido / 2) ** 2
            + cos(deg2rad($vido1))
            * cos(deg2rad($vido2))
            * sin($dKinhdo / 2) ** 2;

        $a = min(1, max(0, $a));

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $bankinh * $c;
    }
}