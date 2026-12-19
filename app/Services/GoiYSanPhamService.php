<?php

namespace App\Services;

use App\Models\LoaiCa;
use App\Models\SoThichNguoiDung;
use App\Models\LichSuNguoiDung;
use App\Models\DonHang;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class GoiYSanPhamService
{
    /**
     * Tạo danh sách gợi ý dựa trên sở thích và lịch sử của khách hàng.
     */
    public function layGoiYCaNhanHoa($idNguoiDung)
    {
        if (!$idNguoiDung) {
            return collect();
        }

        // 1. Lấy sở thích loài cá đã lưu
        $soThich = SoThichNguoiDung::where(
            'id_nguoidung',
            $idNguoiDung
        )->get();

        // 2. Lấy lịch sử xem sản phẩm
        $lichSuXem = LichSuNguoiDung::with('sanpham.loaica')
            ->where('id_nguoidung', $idNguoiDung)
            ->where('loaihanhdong', 'xem')
            ->latest('id_lichsu')
            ->take(30)
            ->get();

        // 3. Lấy lịch sử tìm kiếm
        $lichSuTimKiem = LichSuNguoiDung::where(
            'id_nguoidung',
            $idNguoiDung
        )
            ->where('loaihanhdong', 'timkiem')
            ->latest('id_lichsu')
            ->take(30)
            ->get();

        // 4. Lấy đơn hàng đã hoàn thành
        $lichSuMua = DonHang::with('chitietdonhang.sanpham.loaica')
            ->where('id_nguoidung', $idNguoiDung)
            ->where('trangthaidonhang', 'hoanthanh')
            ->latest('ngaytao')
            ->get();

        // 5. Lấy các loài cá có sản phẩm đã duyệt và còn hàng
        $danhSachLoaiCa = LoaiCa::with([
            'danhmuc',
            'sanPham' => function ($truyVan) {
                $truyVan->hienThi()
                    ->where('soluongton', '>', 0)
                    ->with(['hinhanh', 'nhacungcap'])
                    ->orderByDesc('ngaytao')
                    ->orderByDesc('id_sanpham');
            }
        ])->get();

        // Mảng lưu điểm và lý do theo từng loài cá
        $diemTheoLoai = [];
        $lyDoTheoLoai = [];

        // Hàm cộng điểm
        $congDiem = function ($idLoaiCa, $diem, $lyDo) use (
            &$diemTheoLoai,
            &$lyDoTheoLoai
        ) {
            if (!$idLoaiCa) {
                return;
            }

            if (!isset($diemTheoLoai[$idLoaiCa])) {
                $diemTheoLoai[$idLoaiCa] = 0;
                $lyDoTheoLoai[$idLoaiCa] = [];
            }

            $diemTheoLoai[$idLoaiCa] += $diem;
            $lyDoTheoLoai[$idLoaiCa][] = $lyDo;
        };

        // 6. Cộng điểm từ sở thích đã lưu
        foreach ($soThich as $sothich) {
            $mucDoQuanTam = max(1, (int) $sothich->mucdoquantam);

            $congDiem(
                $sothich->id_loaica,
                10 * $mucDoQuanTam,
                'Loài cá này nằm trong danh sách sở thích của bạn.'
            );
        }

        // Tính trọng số theo thời gian
        $tinhTrongSoThoiGian = function ($ngayTao) {
            if (!$ngayTao) {
                return 1;
            }

            $thoiGian = Carbon::parse($ngayTao);
            $soGiay = max(0, now()->timestamp - $thoiGian->timestamp);

            // Sau mỗi 14 ngày, điểm giảm còn một nửa
            $heSo = pow(0.5, $soGiay / (14 * 24 * 60 * 60));

            // Hành vi trong 30 phút gần nhất được nhân đôi
            if ($soGiay <= 30 * 60) {
                $heSo *= 2;
            }

            return $heSo;
        };

        // 7. Cộng điểm từ lịch sử mua hàng
        foreach ($lichSuMua as $donHang) {
            foreach ($donHang->chitietdonhang as $chiTiet) {
                $sanPham = $chiTiet->sanpham;

                if ($sanPham && $sanPham->id_loaica) {
                    $soLuong = min(3, max(1, (int) $chiTiet->soluong));

                    $heSoThoiGian = $tinhTrongSoThoiGian(
                        $donHang->ngaytao
                    );

                    $congDiem(
                        $sanPham->id_loaica,
                        8 * $soLuong * $heSoThoiGian,
                        'Bạn từng mua sản phẩm thuộc loài cá này.'
                    );
                }
            }
        }

        // 8. Cộng điểm từ lịch sử xem
        foreach ($lichSuXem as $luotXem) {
            $sanPham = $luotXem->sanpham;

            if ($sanPham && $sanPham->id_loaica) {
                $heSoThoiGian = $tinhTrongSoThoiGian(
                    $luotXem->ngaytao
                );

                $congDiem(
                    $sanPham->id_loaica,
                    5 * $heSoThoiGian,
                    'Bạn từng xem sản phẩm thuộc loài cá này.'
                );
            }
        }

        // 9. Cộng điểm từ lịch sử tìm kiếm
        foreach ($lichSuTimKiem as $viTri => $lichSu) {
            $tuKhoa = trim($lichSu->tukhoa ?? '');

            if ($tuKhoa === '') {
                continue;
            }

            $diemTimKiem = $viTri === 0 ? 20 : (
                $viTri === 1 ? 12 : max(2, 8 - intdiv($viTri - 2, 5))
            );

            $heSoThoiGian = $tinhTrongSoThoiGian($lichSu->ngaytao);
            $diemTimKiem *= $heSoThoiGian;

            $tuKhoaChuan = Str::lower(Str::ascii($tuKhoa));

            // Kiểm tra khách có tìm đúng một loài cá không
            $loaiCaDuocChiDinh = $danhSachLoaiCa->first(
                function ($loaiCa) use ($tuKhoaChuan) {
                    $tenDong = Str::lower(
                        Str::ascii($loaiCa->tenloaica ?? '')
                    );

                    $tenDong = preg_replace(
                        '/^ca\s+/',
                        '',
                        trim($tenDong)
                    );

                    return $tenDong !== ''
                        && str_contains($tuKhoaChuan, $tenDong);
                }
            );

            if ($loaiCaDuocChiDinh) {
                foreach ($danhSachLoaiCa as $loaiCa) {
                    if (
                        $loaiCa->tenkhoahoc !==
                        $loaiCaDuocChiDinh->tenkhoahoc
                    ) {
                        continue;
                    }

                    $tiLe = $loaiCa->id_loaica ==
                        $loaiCaDuocChiDinh->id_loaica
                        ? 1
                        : 0.3;

                    $congDiem(
                        $loaiCa->id_loaica,
                        (int) round($diemTimKiem * $tiLe),
                        $tiLe === 1
                            ? 'Bạn đang tìm đúng dòng cá này.'
                            : 'Dòng cá này cùng nhóm với dòng bạn đang tìm.'
                    );
                }

                continue;
            }

            // Nếu không chỉ rõ loài cá, kiểm tra tên danh mục
            $nhomDuocTim = $danhSachLoaiCa->filter(
                function ($loaiCa) use ($tuKhoaChuan) {
                    $tenDanhMuc = Str::lower(
                        Str::ascii($loaiCa->danhmuc->tendanhmuc ?? '')
                    );

                    $tenDanhMuc = preg_replace(
                        '/^ca\s+/',
                        '',
                        trim($tenDanhMuc)
                    );

                    $tenKhoaHoc = Str::lower(
                        Str::ascii($loaiCa->tenkhoahoc ?? '')
                    );

                    $cacTuDanhMuc = preg_split('/\s+/', $tenDanhMuc);

                    foreach ($cacTuDanhMuc as $tu) {
                        if (
                            strlen($tu) >= 3
                            && str_contains($tuKhoaChuan, $tu)
                        ) {
                            return true;
                        }
                    }

                    return $tenKhoaHoc !== ''
                        && str_contains($tuKhoaChuan, $tenKhoaHoc);
                }
            );

            foreach ($nhomDuocTim as $loaiCa) {
                $congDiem(
                    $loaiCa->id_loaica,
                    $diemTimKiem,
                    'Phù hợp với nhóm cá bạn đang tìm.'
                );
            }
        }

        // 10. Tạo danh sách gợi ý theo điểm
        return $danhSachLoaiCa
            ->filter(function ($loaiCa) use ($diemTheoLoai) {
                return $loaiCa->sanPham->isNotEmpty()
                    && ($diemTheoLoai[$loaiCa->id_loaica] ?? 0) > 0;
            })
            ->map(function ($loaiCa) use (
                $diemTheoLoai,
                $lyDoTheoLoai
            ) {
                return [
                    'id_loaica' => $loaiCa->id_loaica,
                    'tenloaica' => $loaiCa->tenloaica,
                    'tenkhoahoc' => $loaiCa->tenkhoahoc,
                    'diem' => round(
                        $diemTheoLoai[$loaiCa->id_loaica],
                        1
                    ),
                    'lydo' => array_values(array_unique(
                        $lyDoTheoLoai[$loaiCa->id_loaica] ?? []
                    )),
                    'sanpham' => $loaiCa->sanPham
                        ->groupBy('id_nhacungcap')
                        ->flatMap(function ($sanPhamNhaCungCap) {
                            return $sanPhamNhaCungCap->take(2);
                        })
                        ->values(),
                ];
            })
            ->sortByDesc('diem')
            ->values();
    }
}
