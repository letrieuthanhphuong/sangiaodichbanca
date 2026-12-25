<?php

namespace App\Http\Controllers;

use App\Models\LoaiCa;
use App\Models\SanPham;
use App\Models\SoThichNguoiDung;
use App\Models\LichSuNguoiDung;
use App\Models\DonHang;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\DocxNguyenTacAI;

class GoiYSanPhamController extends Controller
{
    public function hienThi(Request $request)
    {
        $idNguoiDung = Auth::id();
        $nhuCauHienTai = trim((string) $request->input('nhucau', ''));
        $tieuChiNhuCau = $this->phanTichNhuCau($nhuCauHienTai);
        // Đọc kho kiến thức để kiểm tra khả năng nuôi chung
        $duLieuKienThuc = [];
        $duongDanKienThuc = storage_path('app/aikienthuc/duLieuAI.json');

        if (file_exists($duongDanKienThuc)) {
            $duLieuDoc = json_decode(file_get_contents($duongDanKienThuc), true);
            $duLieuKienThuc = $duLieuDoc['kienThucCaCanh'] ?? [];
        }
        // 1. Lấy sở thích loài cá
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

        // 4. Lấy lịch sử mua hàng đã hoàn thành
        $lichSuMua = DonHang::with('chitietdonhang.sanpham.loaica')
            ->where('id_nguoidung', $idNguoiDung)
            ->where('trangthaidonhang', 'hoanthanh')
            ->latest('ngaytao')
            ->get();

        // 5. Lấy các loài cá đang có sản phẩm hợp lệ
        $danhSachLoaiCa = LoaiCa::with([
            'danhmuc',
            'sanPham' => function ($truyVan) {
                $truyVan->hienThi()
                    ->where('soluongton', '>', 0)
                    ->with(['hinhanh', 'nhacungcap']);
            }
        ])->get();


        // Mảng lưu điểm và lý do gợi ý theo từng loài cá
        $diemTheoLoai = [];
        $lyDoTheoLoai = [];

        $diemNhuCauTheoLoai = [];
        $lyDoNhuCauTheoLoai = [];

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
        // Cộng điểm từ sở thích loài cá
        foreach ($soThich as $sothich) {
            $mucDoQuanTam = max(1, (int) $sothich->mucdoquantam);

            $congDiem(
                $sothich->id_loaica,
                10 * $mucDoQuanTam,
                'Loài cá này nằm trong danh sách sở thích của bạn.'
            );
        }

        // Cộng điểm từ sở thích được Gemini nhận diện
        $sothichGemini = $tieuChiNhuCau['sothich'] ?? [];

        foreach ($sothichGemini as $tuKhoaSoThich) {
            $tuKhoaChuan = Str::lower(
                Str::ascii(trim($tuKhoaSoThich))
            );

            // Bỏ tiền tố "cá" để đối chiếu tên loài và danh mục
            $tuKhoaChuan = preg_replace('/^ca\s+/', '', $tuKhoaChuan);

            if ($tuKhoaChuan === '') {
                continue;
            }

            foreach ($danhSachLoaiCa as $loaiCa) {
                $tenLoai = Str::lower(
                    Str::ascii($loaiCa->tenloaica ?? '')
                );

                $tenDanhMuc = Str::lower(
                    Str::ascii($loaiCa->danhmuc->tendanhmuc ?? '')
                );

                $tenLoai = preg_replace('/^ca\s+/', '', trim($tenLoai));
                $tenDanhMuc = preg_replace('/^ca\s+/', '', trim($tenDanhMuc));

                $phuHop =
                    ($tenLoai !== '' && str_contains($tenLoai, $tuKhoaChuan)) ||
                    ($tenDanhMuc !== '' && (
                        str_contains($tenDanhMuc, $tuKhoaChuan) ||
                        str_contains($tuKhoaChuan, $tenDanhMuc)
                    ));

                if ($phuHop) {
                    $congDiem(
                        $loaiCa->id_loaica,
                        15,
                        'Bạn vừa thể hiện sở thích với loài cá này.'
                    );
                }
            }
        }


        // Tính trọng số dựa trên thời gian phát sinh hành vi
        $tinhTrongSoThoiGian = function ($ngayTao) {
            if (!$ngayTao) {
                return 1;
            }

            $thoiGian = Carbon::parse($ngayTao);
            $soGiay = max(0, now()->timestamp - $thoiGian->timestamp);

            // Sau mỗi 14 ngày, trọng số giảm còn một nửa
            $heSo = pow(0.5, $soGiay / (14 * 24 * 60 * 60));

            // Hành vi trong 30 phút gần nhất được nhân đôi
            if ($soGiay <= 30 * 60) {
                $heSo *= 2;
            }

            return $heSo;
        };

        // 6. Phân tích mức độ phù hợp với nhu cầu hiện tại
        $duDieuKienBatBuocTheoLoai = [];
        $khongPhuHopNuoiChung = false;

        if ($tieuChiNhuCau) {
            // Chuẩn hóa tên loài cá để đối chiếu
            $chuanHoaTenCa = function ($ten) {
                return Str::lower(Str::ascii(trim((string) $ten)));
            };

            // Tìm thông tin loài cá trong kho kiến thức
            $timKienThucCa = function ($tenCa) use (
                $duLieuKienThuc,
                $chuanHoaTenCa
            ) {
                $tenCanTim = $chuanHoaTenCa($tenCa);

                foreach ($duLieuKienThuc as $kienThuc) {
                    $tenTrongKho = $chuanHoaTenCa($kienThuc['ten'] ?? '');

                    if ($tenTrongKho === $tenCanTim) {
                        return $kienThuc;
                    }
                }

                return null;
            };

            // Kiểm tra một loài có nằm trong danh sách tương thích hay không
            $kiemTraDanhSachNuoiChung = function ($danhSach, $tenCa) use (
                $chuanHoaTenCa
            ) {
                $tenCanTim = $chuanHoaTenCa($tenCa);

                foreach ($danhSach as $tenTrongDanhSach) {
                    $tenChuan = $chuanHoaTenCa($tenTrongDanhSach);

                    if ($tenChuan !== '' && str_contains($tenChuan, $tenCanTim)) {
                        return true;
                    }
                }

                return false;
            };

            // Kiểm tra khả năng nuôi chung giữa hai loài
            $kiemTraNuoiChung = function ($tenCaDangNuoi, $tenCaMuonNuoi) use (
                $timKienThucCa,
                $kiemTraDanhSachNuoiChung
            ) {
                $kienThucDangNuoi = $timKienThucCa($tenCaDangNuoi);
                $kienThucMuonNuoi = $timKienThucCa($tenCaMuonNuoi);

                if (!$kienThucDangNuoi || !$kienThucMuonNuoi) {
                    return false;
                }

                $khongPhuHopDangNuoi = $kienThucDangNuoi['khaNangNuoiChung']['khongPhuHop'] ?? [];
                $khongPhuHopMuonNuoi = $kienThucMuonNuoi['khaNangNuoiChung']['khongPhuHop'] ?? [];

                // Chỉ cần một phía ghi nhận không phù hợp thì không gợi ý
                if (
                    $kiemTraDanhSachNuoiChung($khongPhuHopDangNuoi, $tenCaMuonNuoi) ||
                    $kiemTraDanhSachNuoiChung($khongPhuHopMuonNuoi, $tenCaDangNuoi)
                ) {
                    return false;
                }

                $phuHopDangNuoi = $kienThucDangNuoi['khaNangNuoiChung']['phuHop'] ?? [];
                $phuHopMuonNuoi = $kienThucMuonNuoi['khaNangNuoiChung']['phuHop'] ?? [];

                // Chỉ xác nhận phù hợp khi kho kiến thức có ghi nhận
                return
                    $kiemTraDanhSachNuoiChung($phuHopDangNuoi, $tenCaMuonNuoi) ||
                    $kiemTraDanhSachNuoiChung($phuHopMuonNuoi, $tenCaDangNuoi);
            };

            // Xác định tiêu chí thuộc điều kiện bắt buộc hay ưu tiên
            $xacDinhMucDo = function ($tuKhoa) use ($tieuChiNhuCau) {

                $danhSachBatBuoc = $tieuChiNhuCau['dieukien_batbuoc'] ?? [];
                $danhSachUuTien = $tieuChiNhuCau['dieukien_uu_tien'] ?? [];

                // Nhận diện các cách diễn đạt tương đương
                $cacTuKhoa = [$tuKhoa];

                if ($tuKhoa === 'do kho cham soc') {
                    $cacTuKhoa[] = 'de nuoi';
                    $cacTuKhoa[] = 'de cham soc';
                }

                if ($tuKhoa === 'kich thuoc be') {
                    $cacTuKhoa[] = 'be nho';
                    $cacTuKhoa[] = 'be vua';
                    $cacTuKhoa[] = 'be lon';

                    // Nhận diện cách diễn đạt hồ nhỏ, hồ vừa, hồ lớn
                    $cacTuKhoa[] = 'ho nho';
                    $cacTuKhoa[] = 'ho vua';
                    $cacTuKhoa[] = 'ho lon';
                }

                if ($tuKhoa === 'kich thuoc ca') {
                    $cacTuKhoa[] = 'ca nho';
                    $cacTuKhoa[] = 'ca vua';
                    $cacTuKhoa[] = 'ca lon';
                }

                if ($tuKhoa === 'kich thuoc truong thanh') {
                    $cacTuKhoa[] = 'kich thuoc truong thanh';
                }

                foreach ($danhSachBatBuoc as $dieuKien) {
                    $noiDung = Str::lower(Str::ascii($dieuKien));
                    $noiDung = str_replace('_', ' ', $noiDung);

                    foreach ($cacTuKhoa as $tuKhoaCanTim) {
                        if (str_contains($noiDung, $tuKhoaCanTim)) {
                            return 'batbuoc';
                        }
                    }
                }

                foreach ($danhSachUuTien as $dieuKien) {
                    $noiDung = Str::lower(Str::ascii($dieuKien));
                    $noiDung = str_replace('_', ' ', $noiDung);

                    foreach ($cacTuKhoa as $tuKhoaCanTim) {
                        if (str_contains($noiDung, $tuKhoaCanTim)) {
                            return 'uutien';
                        }
                    }
                }

                return null;
            };

            // Chuẩn hóa thông tin môi trường sống
            $soSanhMoiTruong = function ($yeuCau, $duLieu) {
                $yeuCau = Str::lower(Str::ascii(trim($yeuCau)));
                $duLieu = Str::lower(Str::ascii(trim($duLieu)));

                if ($yeuCau === '' || $duLieu === '') {
                    return null;
                }

                return str_contains($duLieu, $yeuCau)
                    || str_contains($yeuCau, $duLieu);
            };

            foreach ($danhSachLoaiCa as $loaiCa) {

                if ($loaiCa->sanPham->isEmpty()) {
                    continue;
                }

                $diemNhuCau = 0;
                $lyDoNhuCau = [];
                $duDieuKien = true;

                // 1. Độ khó chăm sóc
                $mucDo = $xacDinhMucDo('do kho cham soc');

                $doKhoYeuCau = $tieuChiNhuCau['dokhonuoitoida'] ?? 'khong_ro';

                if ($mucDo && $doKhoYeuCau !== 'khong_ro') {

                    $phuHop = $loaiCa->dokhonuoi === $doKhoYeuCau;

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 20 : 15;

                        $lyDoNhuCau[] = 'Độ khó chăm sóc phù hợp với yêu cầu của bạn.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 2. Kích thước bể
                $mucDo = $xacDinhMucDo('kich thuoc be');

                $kichThuocBeYeuCau = $tieuChiNhuCau['kichthuongbe'] ?? null;
                $kichThuocBeLoaiCa = $loaiCa->kichthuongbe ?? null;

                if (
                    $mucDo &&
                    $kichThuocBeYeuCau !== null &&
                    $kichThuocBeLoaiCa !== null
                ) {
                    $phuHop = $kichThuocBeLoaiCa === $kichThuocBeYeuCau;

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 20 : 15;

                        $lyDoNhuCau[] = 'Kích thước bể phù hợp với yêu cầu của bạn.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 3. Kích thước cá trưởng thành tối đa
                $mucDo = $xacDinhMucDo('kich thuoc ca');

                if (!$mucDo) {
                    $mucDo = $xacDinhMucDo('kich thuoc truong thanh');
                }
              

                $kichThuoc = $this->layKhoangSo(
                    $loaiCa->kichthuoctruongthanh
                );

                $kichThuocToiDa = $tieuChiNhuCau['kichthuoc_toi_da_cm'] ?? null;

                if (
                    $mucDo &&
                    $kichThuoc &&
                    $kichThuocToiDa !== null
                ) {
                    $phuHop = $kichThuoc['max'] <= (float) $kichThuocToiDa;

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 15 : 10;

                        $lyDoNhuCau[] = 'Kích thước trưởng thành phù hợp với giới hạn bạn đưa ra.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 4. Nhiệt độ nước
                $mucDo = $xacDinhMucDo('nhiet do');

                $nhietDo = $this->layKhoangSo($loaiCa->nhietdo);

                $nhietDoYeuCau = [
                    'min' => $tieuChiNhuCau['nhietdo_min'] ?? null,
                    'max' => $tieuChiNhuCau['nhietdo_max'] ?? null,
                ];

                if (
                    $mucDo &&
                    $nhietDo &&
                    $nhietDoYeuCau['min'] !== null &&
                    $nhietDoYeuCau['max'] !== null
                ) {
                    $phuHop = $this->haiKhoangGiaoNhau(
                        $nhietDo,
                        $nhietDoYeuCau
                    );

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 15 : 10;

                        $lyDoNhuCau[] = 'Nhiệt độ nước phù hợp với yêu cầu của bạn.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 5. Độ pH
                $mucDo = $xacDinhMucDo('ph');

                $pH = $this->layKhoangSo($loaiCa->ph);

                $pHYeuCau = [
                    'min' => $tieuChiNhuCau['ph_min'] ?? null,
                    'max' => $tieuChiNhuCau['ph_max'] ?? null,
                ];

                if (
                    $mucDo &&
                    $pH &&
                    $pHYeuCau['min'] !== null &&
                    $pHYeuCau['max'] !== null
                ) {
                    $phuHop = $this->haiKhoangGiaoNhau(
                        $pH,
                        $pHYeuCau
                    );

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 15 : 10;

                        $lyDoNhuCau[] = 'Độ pH phù hợp với yêu cầu của bạn.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 6. Môi trường sống
                $mucDo = $xacDinhMucDo('moi truong song');

                $moiTruongYeuCau = $tieuChiNhuCau['moitruongsong'] ?? '';
                $moiTruongDatabase = $loaiCa->moitruongsong ?? '';

                if ($mucDo && $moiTruongYeuCau !== '' && $moiTruongDatabase !== '') {

                    $phuHop = $soSanhMoiTruong(
                        $moiTruongYeuCau,
                        $moiTruongDatabase
                    );

                    if ($phuHop) {
                        $diemNhuCau += $mucDo === 'batbuoc' ? 15 : 10;

                        $lyDoNhuCau[] = 'Môi trường sống phù hợp với yêu cầu của bạn.';
                    } elseif ($mucDo === 'batbuoc') {
                        $duDieuKien = false;
                    }
                }

                // 7. Kiểm tra khả năng nuôi chung
                $yeuCauNuoiChung = $tieuChiNhuCau['yeuCauNuoiChung'] ?? 'khong_ro';

                if ($yeuCauNuoiChung === 'co') {

                    $cacLoaiCaDangNuoi = $tieuChiNhuCau['cacLoaiCaDangNuoi'] ?? [];
                    $cacLoaiCaMuonNuoiChung = $tieuChiNhuCau['cacLoaiCaMuonNuoiChung'] ?? [];

                    $tenCaHienTai = $chuanHoaTenCa($loaiCa->tenloaica);

                    $laLoaiCaMuonNuoi = false;

                    foreach ($cacLoaiCaMuonNuoiChung as $tenCaMuonNuoi) {
                        if ($tenCaHienTai === $chuanHoaTenCa($tenCaMuonNuoi)) {
                            $laLoaiCaMuonNuoi = true;
                            break;
                        }
                    }

                    // Chỉ xét những loài khách hàng muốn nuôi thêm
                    if (!$laLoaiCaMuonNuoi || empty($cacLoaiCaDangNuoi)) {
                        $duDieuKien = false;
                    } else {
                        foreach ($cacLoaiCaDangNuoi as $tenCaDangNuoi) {

                            $phuHopNuoiChung = $kiemTraNuoiChung(
                                $tenCaDangNuoi,
                                $loaiCa->tenloaica
                            );

                            if (!$phuHopNuoiChung) {
                                $duDieuKien = false;
                                $khongPhuHopNuoiChung = true;
                                break;
                            }
                        }

                        if ($duDieuKien) {
                            $diemNhuCau += 30;

                            $lyDoNhuCau[] = 'Có thông tin phù hợp về khả năng nuôi chung với loài cá bạn đang nuôi.';
                        }
                    }
                }

                // Lưu kết quả kiểm tra điều kiện của loài cá
                $duDieuKienBatBuocTheoLoai[$loaiCa->id_loaica] = $duDieuKien;

                if ($diemNhuCau > 0) {
                    $diemNhuCauTheoLoai[$loaiCa->id_loaica] = $diemNhuCau;
                    $lyDoNhuCauTheoLoai[$loaiCa->id_loaica] = $lyDoNhuCau;
                }
            }
        }

        // 7. Cộng điểm từ lịch sử mua hàng
        foreach ($lichSuMua as $donHang) {
            foreach ($donHang->chitietdonhang as $chiTiet) {
                $sanPham = $chiTiet->sanpham;

                if ($sanPham && $sanPham->id_loaica) {
                    $soLuong = min(3, max(1, (int) $chiTiet->soluong));

                    $heSoThoiGian = $tinhTrongSoThoiGian($donHang->ngaytao);
                    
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
                $heSoThoiGian = $tinhTrongSoThoiGian($luotXem->ngaytao);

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

            $diemTimKiem = $diemTimKiem * $heSoThoiGian;

            // Chuẩn hóa từ khóa
            $tuKhoaChuan = Str::lower(Str::ascii($tuKhoa));

            // Tìm xem khách có chỉ rõ một dòng cá không
            $loaiCaDuocChiDinh = $danhSachLoaiCa->first(function ($loaiCa) use ($tuKhoaChuan) {
                $tenDong = Str::lower(Str::ascii($loaiCa->tenloaica ?? ''));

                // Bỏ tiền tố "ca " để nhận diện cả khi khách không nhập chữ "Cá"
                $tenDong = preg_replace('/^ca\s+/', '', trim($tenDong));

                return $tenDong !== '' && str_contains($tuKhoaChuan, $tenDong);
            });

            if ($loaiCaDuocChiDinh) {
                // Dòng được chỉ định nhận 100%, dòng cùng nhóm khoa học nhận 30%
                foreach ($danhSachLoaiCa as $loaiCa) {
                    if ($loaiCa->tenkhoahoc !== $loaiCaDuocChiDinh->tenkhoahoc) {
                        continue;
                    }

                    $tiLe = $loaiCa->id_loaica == $loaiCaDuocChiDinh->id_loaica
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

            // Nếu không chỉ rõ dòng cá, kiểm tra nhóm danh mục
            $nhomDuocTim = $danhSachLoaiCa
            ->filter(function ($loaiCa) use ($tuKhoaChuan) {
                $tenDanhMuc = Str::lower(Str::ascii(
                    $loaiCa->danhmuc->tendanhmuc ?? ''
                ));

                // Bỏ tiền tố "ca " trong tên danh mục
                $tenDanhMuc = preg_replace('/^ca\s+/', '', trim($tenDanhMuc));

                $tenKhoaHoc = Str::lower(Str::ascii(
                    $loaiCa->tenkhoahoc ?? ''
                ));

                // So khớp các từ có ý nghĩa trong tên danh mục
                $cacTuDanhMuc = preg_split('/\s+/', $tenDanhMuc);

                foreach ($cacTuDanhMuc as $tu) {
                    if (strlen($tu) >= 3 && str_contains($tuKhoaChuan, $tu)) {
                        return true;
                    }
                }

                return $tenKhoaHoc !== '' &&
                    str_contains($tuKhoaChuan, $tenKhoaHoc);
            });

            if ($nhomDuocTim->isNotEmpty()) {
                foreach ($nhomDuocTim as $loaiCa) {
                    $congDiem(
                        $loaiCa->id_loaica,
                        $diemTimKiem,
                        'Phù hợp với nhóm cá bạn đang tìm.'
                    );
                }
            }

        }

        // 10. Tạo dữ liệu hiển thị cho từng loài cá
        $coNhuCauHienTai = is_array($tieuChiNhuCau) && (
            ($tieuChiNhuCau['dokhonuoitoida'] ?? 'khong_ro') !== 'khong_ro' ||
            ($tieuChiNhuCau['kichthuongbe'] ?? 'khong_ro') !== 'khong_ro' ||
            ($tieuChiNhuCau['kichthuoc_toi_da_cm'] ?? null) !== null ||
            ($tieuChiNhuCau['nhietdo_min'] ?? null) !== null ||
            ($tieuChiNhuCau['nhietdo_max'] ?? null) !== null ||
            ($tieuChiNhuCau['ph_min'] ?? null) !== null ||
            ($tieuChiNhuCau['ph_max'] ?? null) !== null ||
            trim($tieuChiNhuCau['moitruongsong'] ?? '') !== '' ||
            ($tieuChiNhuCau['yeuCauNuoiChung'] ?? 'khong_ro') === 'co'
        );
        $taoDuLieuLoaiCa = function ($loaiCa, $diem, $lyDo) {
            $doKho = [
                'de' => 'Dễ',
                'trungbinh' => 'Trung bình',
                'kho' => 'Khó',
            ];

            return [
                'id_loaica' => $loaiCa->id_loaica,
                'tenloaica' => $loaiCa->tenloaica,
                'tenkhoahoc' => $loaiCa->tenkhoahoc,
                'diem' => round($diem, 1),

                'thongtin' => [
                    'dokhonuoi' => $doKho[$loaiCa->dokhonuoi] ?? 'Chưa có dữ liệu',
                    'kichthuoctruongthanh' => $loaiCa->kichthuoctruongthanh ?: 'Chưa có dữ liệu',
                    'moitruongsong' => $loaiCa->moitruongsong ?: 'Chưa có dữ liệu',
                    'nhietdo' => $loaiCa->nhietdo ?: 'Chưa có dữ liệu',
                    'ph' => $loaiCa->ph ?: 'Chưa có dữ liệu',
                    'khanangnuoichung' => 'Cần cân nhắc tập tính và loài cá ghép chung.',
                ],

                'lydo' => !empty($lyDo)
                    ? array_values(array_unique($lyDo))
                    : [
                        'Loài cá đang có sản phẩm được duyệt và còn hàng để bạn tham khảo.'
                    ],

                'sanpham' => $loaiCa->sanPham
                    ->groupBy('id_nhacungcap')
                    ->flatMap(function ($sanPhamNhaCungCap) {
                        return $sanPhamNhaCungCap->take(2);
                    })
                    ->values(),
            ];
        };

        // 11. Danh sách gợi ý theo nhu cầu hiện tại
        $danhSachGoiY = collect();

        if ($coNhuCauHienTai) {
            $danhSachGoiY = $danhSachLoaiCa
               ->filter(function ($loaiCa) use (
                    $diemNhuCauTheoLoai,
                    $duDieuKienBatBuocTheoLoai
                ) {
                    return $loaiCa->sanPham->isNotEmpty()
                        && ($duDieuKienBatBuocTheoLoai[$loaiCa->id_loaica] ?? true)
                        && ($diemNhuCauTheoLoai[$loaiCa->id_loaica] ?? 0) > 0;
                })
                ->map(function ($loaiCa) use (
                    $diemNhuCauTheoLoai,
                    $lyDoNhuCauTheoLoai,
                    $taoDuLieuLoaiCa
                ) {
                    return $taoDuLieuLoaiCa(
                        $loaiCa,
                        $diemNhuCauTheoLoai[$loaiCa->id_loaica],
                        $lyDoNhuCauTheoLoai[$loaiCa->id_loaica] ?? []
                    );
                })
                ->sortByDesc('diem')
                ->values();
        }

        // 12. Danh sách cá nhân hóa theo hành vi và sở thích
        $danhSachCaNhanHoa = $danhSachLoaiCa
            ->filter(function ($loaiCa) use ($diemTheoLoai) {
                return $loaiCa->sanPham->isNotEmpty()
                    && ($diemTheoLoai[$loaiCa->id_loaica] ?? 0) > 0;
            })
            ->map(function ($loaiCa) use (
                $diemTheoLoai,
                $lyDoTheoLoai,
                $taoDuLieuLoaiCa
            ) {
                return $taoDuLieuLoaiCa(
                    $loaiCa,
                    $diemTheoLoai[$loaiCa->id_loaica],
                    $lyDoTheoLoai[$loaiCa->id_loaica] ?? []
                );
            })
            ->sortByDesc('diem')
            ->values();

        Log::info('Chi tiết điểm gợi ý:', [
            'theo_nhu_cau' => $danhSachGoiY->map(function ($loaiCa) {
                return [
                    'ten' => $loaiCa['tenloaica'],
                    'diem' => $loaiCa['diem'],
                    'lydo' => $loaiCa['lydo'],
                ];
            })->toArray(),

            'ca_nhan_hoa' => $danhSachCaNhanHoa->map(function ($loaiCa) {
                return [
                    'ten' => $loaiCa['tenloaica'],
                    'diem' => $loaiCa['diem'],
                    'lydo' => $loaiCa['lydo'],
                ];
            })->toArray(),
        ]);

        // 13. Hiển thị giao diện gợi ý thông minh
        return view('goiy.thongminh', [
            'danhSachGoiY' => $danhSachGoiY,
            'danhSachCaNhanHoa' => $danhSachCaNhanHoa,
            'nhuCauHienTai' => $nhuCauHienTai,
            'khongPhuHopNuoiChung' => $khongPhuHopNuoiChung,
        ]);
    }
    
    
    // Phân tích nhu cầu hiện tại bằng Gemini
    private function phanTichNhuCau($nhuCau)
    {
        if ($nhuCau === '') {
            return null;
        }

        $apiKey = config('services.gemini.key');

        if (!$apiKey) {
            return null;
        }

        try {
            // Đọc kiến thức từ tài liệu Word
            $docAI = app(DocxNguyenTacAI::class);

            $kienThucAI = $docAI->layNoiDungTheoPhan([
                1, 2, 4, 5, 14, 21, 22, 23, 24, 25, 26
            ]);

            if (trim($kienThucAI) === '') {
                Log::warning('Không đọc được kiến thức từ tài liệu Word.');
                return null;
            }

            // Đọc cấu hình JSON Schema đang sử dụng
            // Giữ nguyên cấu trúc kết quả Gemini hiện tại
            $duongDan = storage_path('app/aikienthuc/duLieuAI.json');

            if (!file_exists($duongDan)) {
                Log::warning('Không tìm thấy cấu hình Schema AI.');
                return null;
            }

            $duLieuAI = json_decode(
                file_get_contents($duongDan),
                true
            );

            if (
                !is_array($duLieuAI) ||
                empty($duLieuAI['generationConfig'])
            ) {
                Log::warning('Cấu hình Schema AI không hợp lệ.');
                return null;
            }

            // Hướng dẫn Gemini phân tích nhu cầu
            $huongDanAI = '
            Bạn là hệ thống phân tích nhu cầu gợi ý cá cảnh AquaMarket.

            NHIỆM VỤ:
            - Phân tích chính xác yêu cầu của khách hàng.
            - Nhận diện loài cá cảnh được khách hàng nhắc đến.
            - Xác định độ khó chăm sóc, kích thước bể và kích thước cá trưởng thành.
            - Phân tích nhiệt độ nước, độ pH và môi trường sống.
            - Nhận diện nhu cầu nuôi chung với các loài cá khác.
            - Phân biệt điều kiện bắt buộc và điều kiện ưu tiên.
            - Nhận diện sở thích về loài cá của khách hàng.

            NGUYÊN TẮC:
            - Chỉ phân tích cá cảnh, không mở rộng sang các loài thủy sinh vật khác.
            - Không tự tạo thông số sinh học khi không có căn cứ.
            - Không tự suy đoán điều kiện nuôi nếu khách hàng chưa cung cấp.
            - Không tự đề xuất loài cá mà khách hàng không yêu cầu.
            - Nếu thông tin không rõ, sử dụng giá trị không rõ theo Schema.
            - Phân biệt điều kiện bắt buộc với điều kiện ưu tiên.
            - Kiến thức sinh học chỉ dùng để phân tích và đánh giá nhu cầu.
            - Không tự tạo sản phẩm hoặc thông tin cửa hàng.
            - Sản phẩm thực tế sẽ được hệ thống PHP đối chiếu từ Database AquaMarket.

            KIẾN THỨC AQUAMARKET TỪ TÀI LIỆU WORD:
            ' . $kienThucAI;

            $response = Http::timeout(30)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent?key=' . $apiKey,
                [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => $huongDanAI
                        ]]
                    ],

                    'contents' => [[
                        'parts' => [[
                            'text' => $nhuCau
                        ]]
                    ]],

                    'generationConfig' => $duLieuAI['generationConfig']
                ]
            );

            if (!$response->successful()) {
                Log::warning('Gemini phân tích nhu cầu thất bại.', [
                    'status' => $response->status()
                ]);

                return null;
            }

            $noiDung = data_get(
                $response->json(),
                'candidates.0.content.parts.0.text'
            );

            $ketQua = json_decode($noiDung ?? '', true);

            if (!is_array($ketQua)) {
                return null;
            }

            Log::info('Kết quả phân tích nhu cầu thông minh:', $ketQua);

            return $ketQua;

        } catch (\Throwable $e) {
            Log::warning('Lỗi phân tích nhu cầu: ' . $e->getMessage());

            return null;
        }
    }



    // Đọc khoảng giá trị từ dữ liệu Database
    private function layKhoangSo($giaTri)
    {
        if (!$giaTri) {
            return null;
        }

        preg_match_all('/\d+(?:[.,]\d+)?/', $giaTri, $ketQua);

        if (empty($ketQua[0])) {
            return null;
        }

        $cacSo = array_map(function ($so) {
            return (float) str_replace(',', '.', $so);
        }, $ketQua[0]);

        return [
            'min' => min($cacSo),
            'max' => max($cacSo),
        ];
    }

    // Kiểm tra hai khoảng giá trị có giao nhau không
    private function haiKhoangGiaoNhau($khoangA, $khoangB)
    {
        if (!$khoangA || !$khoangB) {
            return false;
        }

        return $khoangA['min'] <= $khoangB['max']
            && $khoangB['min'] <= $khoangA['max'];
    }

    // Kiểm tra từ khóa có phù hợp với loài cá hay không
    private function tuKhoaPhuHop($tuKhoa, $loaiCa)
    {
        $tuKhoa = Str::lower(Str::ascii(trim($tuKhoa)));

        $cacTenCanSoSanh = [
            $loaiCa->tenloaica ?? '',
            $loaiCa->tenkhoahoc ?? '',
        ];

        foreach ($loaiCa->sanPham as $sanPham) {
            $cacTenCanSoSanh[] = $sanPham->tensanpham ?? '';
            $cacTenCanSoSanh[] = $sanPham->mota ?? '';
        }

        foreach ($cacTenCanSoSanh as $ten) {
            $ten = Str::lower(Str::ascii($ten));

            if ($ten === '') {
                continue;
            }

            // So khớp cụm từ
            if (
                str_contains($ten, $tuKhoa) ||
                str_contains($tuKhoa, $ten)
            ) {
                return true;
            }

            // So khớp gần đúng từng từ, ví dụ beta và betta
            $cacTuKhoa = preg_split('/\s+/', $tuKhoa);
            $cacTuTrongTen = preg_split('/\s+/', $ten);

            foreach ($cacTuKhoa as $tu) {
                if (strlen($tu) < 4) {
                    continue;
                }

                foreach ($cacTuTrongTen as $tuTen) {
                    if (strlen($tuTen) < 4) {
                        continue;
                    }

                    similar_text($tu, $tuTen, $doTuongDong);

                    if ($doTuongDong >= 78) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
