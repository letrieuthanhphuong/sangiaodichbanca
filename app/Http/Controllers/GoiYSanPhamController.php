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

class GoiYSanPhamController extends Controller
{
    public function hienThi(Request $request)
    {
        $idNguoiDung = Auth::id();
        $nhuCauHienTai = trim((string) $request->input('nhucau', ''));
        $tieuChiNhuCau = $this->phanTichNhuCau($nhuCauHienTai);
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
        if ($tieuChiNhuCau) {
            foreach ($danhSachLoaiCa as $loaiCa) {
                if ($loaiCa->sanPham->isEmpty()) {
                    continue;
                }

                $diemNhuCau = 0;
                $lyDoNhuCau = [];
                $diemUuTien = 0;
                $lyDoUuTien = [];

                // Đối chiếu độ khó nuôi
                $doKhoToiDa = $tieuChiNhuCau['dokhonuoitoida'] ?? 'khong_ro';

                $thuTuDoKho = [
                    'de' => 1,
                    'trungbinh' => 2,
                    'kho' => 3,
                ];

                if (
                    $doKhoToiDa !== 'khong_ro' &&
                    isset($thuTuDoKho[$doKhoToiDa], $thuTuDoKho[$loaiCa->dokhonuoi])
                ) {
                    if ($thuTuDoKho[$loaiCa->dokhonuoi] === $thuTuDoKho[$doKhoToiDa]) {
                        $diemNhuCau += 20;
                        $lyDoNhuCau[] = 'Độ khó chăm sóc đúng với mong muốn của bạn.';
                    } else {
                        $diemNhuCau -= 15;
                    }
                }

                // Đối chiếu kích thước trưởng thành
                $kichThuoc = $this->layKhoangSo($loaiCa->kichthuoctruongthanh);

                $kichThuocToiDa = $tieuChiNhuCau['kichthuoc_toi_da_cm'] ?? null;

                // Đối chiếu kích thước bể theo tiêu chí ưu tiên
                $kichThuocBeYeuCau = $tieuChiNhuCau['kichthuongbe'] ?? null;
                $kichThuocBeLoaiCa = $loaiCa->kichthuongbe ?? null;

                if ($kichThuocBeYeuCau !== null && $kichThuocBeLoaiCa !== null) {
                    if ($kichThuocBeLoaiCa === $kichThuocBeYeuCau) {
                        $diemUuTien += 20;
                        $lyDoUuTien[] = 'Kích thước bể phù hợp với mong muốn ưu tiên của bạn.';
                    }
                }

                // Đối chiếu nhiệt độ
                $nhietDo = $this->layKhoangSo($loaiCa->nhietdo);

                $nhietDoYeuCau = [
                    'min' => $tieuChiNhuCau['nhietdo_min'] ?? null,
                    'max' => $tieuChiNhuCau['nhietdo_max'] ?? null,
                ];

                if (
                    $nhietDo &&
                    $nhietDoYeuCau['min'] !== null &&
                    $nhietDoYeuCau['max'] !== null
                ) {
                    if ($this->haiKhoangGiaoNhau($nhietDo, $nhietDoYeuCau)) {
                        $diemNhuCau += 15;
                        $lyDoNhuCau[] = 'Nhiệt độ môi trường sống phù hợp với nhu cầu của bạn.';
                    } else {
                        $diemNhuCau -= 10;
                    }
                }

                // Đối chiếu pH
                $pH = $this->layKhoangSo($loaiCa->ph);

                $pHYeuCau = [
                    'min' => $tieuChiNhuCau['ph_min'] ?? null,
                    'max' => $tieuChiNhuCau['ph_max'] ?? null,
                ];

                if (
                    $pH &&
                    $pHYeuCau['min'] !== null &&
                    $pHYeuCau['max'] !== null
                ) {
                    if ($this->haiKhoangGiaoNhau($pH, $pHYeuCau)) {
                        $diemNhuCau += 15;
                        $lyDoNhuCau[] = 'Độ pH phù hợp với môi trường nước bạn mong muốn.';
                    } else {
                        $diemNhuCau -= 10;
                    }
                }

                // Đối chiếu môi trường sống
                $moiTruongYeuCau = trim(
                    $tieuChiNhuCau['moitruongsong'] ?? ''
                );

                $moiTruongDatabase = trim(
                    $loaiCa->moitruongsong ?? ''
                );

                if ($moiTruongYeuCau !== '' && $moiTruongDatabase !== '') {
                    $moiTruongYeuCauChuan = Str::lower(
                        Str::ascii($moiTruongYeuCau)
                    );

                    $moiTruongDatabaseChuan = Str::lower(
                        Str::ascii($moiTruongDatabase)
                    );

                    if (
                        str_contains($moiTruongDatabaseChuan, $moiTruongYeuCauChuan) ||
                        str_contains($moiTruongYeuCauChuan, $moiTruongDatabaseChuan)
                    ) {
                        $diemNhuCau += 15;
                        $lyDoNhuCau[] = 'Môi trường sống phù hợp với điều kiện bạn mong muốn.';
                    }
                }

                $diemTongNhuCau = $diemNhuCau + $diemUuTien;

                if ($diemTongNhuCau !== 0) {
                    $diemNhuCauTheoLoai[$loaiCa->id_loaica] = $diemTongNhuCau;

                    $lyDoNhuCauTheoLoai[$loaiCa->id_loaica] = array_merge(
                        $lyDoNhuCau,
                        $lyDoUuTien
                    );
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
            ($tieuChiNhuCau['kichthuongbe'] ?? null) !== null ||
            ($tieuChiNhuCau['kichthuoc_toi_da_cm'] ?? null) !== null ||
            ($tieuChiNhuCau['kichthuoc_toi_da_cm'] ?? null) !== null ||
            ($tieuChiNhuCau['nhietdo_min'] ?? null) !== null ||
            ($tieuChiNhuCau['nhietdo_max'] ?? null) !== null ||
            ($tieuChiNhuCau['ph_min'] ?? null) !== null ||
            ($tieuChiNhuCau['ph_max'] ?? null) !== null ||
            trim($tieuChiNhuCau['moitruongsong'] ?? '') !== ''
        );
        $taoDuLieuLoaiCa = function ($loaiCa, $diem, $lyDo) {
            return [
                'id_loaica' => $loaiCa->id_loaica,
                'tenloaica' => $loaiCa->tenloaica,
                'tenkhoahoc' => $loaiCa->tenkhoahoc,
                'diem' => round($diem, 1),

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
                    $tieuChiNhuCau
                ) {
                    $doKhoYeuCau = $tieuChiNhuCau['dokhonuoitoida'] ?? 'khong_ro';

                    $dungDoKho = $doKhoYeuCau === 'khong_ro'
                        || $loaiCa->dokhonuoi === $doKhoYeuCau;

                    return $loaiCa->sanPham->isNotEmpty()
                        && $dungDoKho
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
            $response = Http::timeout(30)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent?key=' . $apiKey,
                [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => 'Bạn là hệ thống phân tích nhu cầu nuôi cá cảnh để phục vụ chức năng gợi ý sản phẩm.

                                Nhiệm vụ:
                                Phân tích câu nhập của khách hàng và phân biệt rõ điều kiện nuôi, tiêu chí ưu tiên và sở thích cá nhân.

                                1. Điều kiện nuôi:
                                - Độ khó chăm sóc: de, trungbinh hoặc kho.
                                - Kích thước bể: nho, vua hoặc lon.
                                - Kích thước cá trưởng thành tối đa (cm).
                                - Nhiệt độ nước tối thiểu và tối đa.
                                - Độ pH tối thiểu và tối đa.
                                - Môi trường sống.

                                2. Phân loại mức độ yêu cầu:
                                - Điều kiện bắt buộc: khách diễn đạt rõ là cần, phải, chỉ muốn hoặc không thể thay đổi.
                                - Điều kiện ưu tiên: khách dùng các cách diễn đạt như ưu tiên, thích hợp hơn, mong muốn.
                                - Không tự biến sở thích thành điều kiện bắt buộc.

                                3. Sở thích:
                                - Nhận diện tên loài cá hoặc đặc điểm cá mà khách nói rõ là yêu thích.
                                - Không suy luận sở thích nếu khách không đề cập.

                                Nguyên tắc:
                                - Không suy luận kích thước bể từ độ khó chăm sóc hoặc ngược lại.
                                - Không tự bịa số liệu hoặc thông tin.
                                - Không tự đề xuất loài cá.
                                - Không trả lời hội thoại.
                                - Nếu không xác định được thông tin, trả về null hoặc danh sách rỗng tương ứng.
                                - Giữ nguyên sự khác biệt giữa điều kiện bắt buộc và điều kiện ưu tiên.'
                        ]]
                    ],
                    'contents' => [[
                        'parts' => [[
                            'text' => $nhuCau
                        ]]
                    ]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'dokhonuoitoida' => [
                                    'type' => 'STRING',
                                    'enum' => ['de', 'trungbinh', 'kho', 'khong_ro']
                                ],
                                'kichthuoc_toi_da_cm' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true
                                ],
                                'kichthuongbe' => [
                                    'type' => 'STRING',
                                    'enum' => ['nho', 'vua', 'lon'],
                                    'nullable' => true
                                ],
                                'nhietdo_min' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true
                                ],
                                'nhietdo_max' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true
                                ],
                                'ph_min' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true
                                ],
                                'ph_max' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true
                                ],
                                'moitruongsong' => [
                                    'type' => 'STRING',
                                    'nullable' => true
                                ],
                                'dieukien_batbuoc' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING'
                                    ]
                                ],
                                'dieukien_uu_tien' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING'
                                    ]
                                ],
                                'sothich' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING'
                                    ]
                                ]
                            ],
                            'required' => [
                                'dokhonuoitoida',
                                'kichthuoc_toi_da_cm',
                                'kichthuongbe',
                                'nhietdo_min',
                                'nhietdo_max',
                                'ph_min',
                                'ph_max',
                                'moitruongsong',
                                'dieukien_batbuoc',
                                'dieukien_uu_tien',
                                'sothich'
                            ]
                        ]
                    ]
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
