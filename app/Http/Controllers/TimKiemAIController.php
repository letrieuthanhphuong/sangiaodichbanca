<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\SanPham;
use App\Models\DanhMuc;
use App\Services\DocxNguyenTacAI;
/**
 * Tìm kiếm thông minh AquaMarket.
 * Mỗi lần khách nhập là MỘT lần tìm kiếm độc lập (không còn lịch sử trò chuyện):
 *   1. Gemini phân tích câu mô tả -> danh mục, từ khóa, giá tối đa, tiêu chí.
 *   2. Laravel lấy danh sách sản phẩm thật từ MySQL (đã duyệt, còn hàng).
 *   3. Gemini chấm điểm mức độ phù hợp của từng sản phẩm.
 *   4. Laravel xác minh ID và trả danh sách đã xếp hạng.
 */
class TimKiemAIController extends Controller
{
    // Số sản phẩm tối đa gửi cho Gemini chấm điểm
    private const SOLUONGSANPHAM = 80;

    // Điểm phù hợp tối thiểu để hiển thị
    private const DIEMTOITHIEU = 40;

    // Danh mục chỉ là gợi ý: ít hơn số này thì mở rộng sang danh mục khác
    private const SOLUONGSANPHAMTOITHIEU = 10;

    // Mức độ khó nuôi: số càng lớn càng khó
    private const DOKHONUOI = [
        'de' => 1,
        'trungbinh' => 2,
        'kho' => 3,
    ];

    // Giá trị cột loaica.dokhonuoi (đã bỏ dấu, chỉ giữ chữ cái) quy về mức trên.
    // Giá trị nào không nằm trong bảng này thì Laravel bỏ qua, để Gemini tự đánh giá.
    // >>> Sửa bảng này cho khớp dữ liệu thật trong database của bạn <<<
    private const GIATRIDOKHO = [
        'de' => 1,
        'dedang' => 1,
        'denuoi' => 1,
        'trungbinh' => 2,
        'vua' => 2,
        'kho' => 3,
        'khokhan' => 3,
        'khonuoi' => 3,
    ];

    private function goiGemini($apiKey, $huongDan, $noiDung, $schema, $anh = null)
    {
        // Phần nội dung của khách: chữ, kèm ảnh nếu có
        $phanNoiDung = [
            ['text' => $noiDung]
        ];

        if (!empty($anh)) {
            $phanNoiDung[] = [
                'inline_data' => [
                    'mime_type' => $anh['mime'],
                    'data' => $anh['data'],
                ]
            ];
        }

        $duLieuGui = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $huongDan]
                ]
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => $phanNoiDung
                ]
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $schema,
                'temperature' => 0,
            ]
        ];

        // Gemini thỉnh thoảng quá tải (429, 500, 503): thử lại tối đa 3 lần
        $soLanToiDa = 3;

        $phanHoi = null;

        for ($lan = 1; $lan <= $soLanToiDa; $lan++) {
            try {
                $phanHoi = Http::connectTimeout(10)
                    ->timeout(30)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post(
                        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent',
                        $duLieuGui
                    );

                $loiTamThoi = in_array($phanHoi->status(), [429, 500, 503], true);
            } catch (ConnectionException $e) {
                // Hết thời gian chờ hoặc mất kết nối: cũng thử lại
                Log::warning('Gemini timeout hoặc lỗi kết nối', [
                    'lan' => $lan,
                    'message' => $e->getMessage(),
                ]);

                $phanHoi = null;
                $loiTamThoi = true;
            }

            if (!$loiTamThoi) {
                break;
            }

            if ($lan < $soLanToiDa) {
                sleep($lan * 2); // chờ 2 giây, rồi 4 giây
            }
        }

        if ($phanHoi === null) {
            throw new \Exception('Không kết nối được tới Gemini (hết thời gian chờ hoặc mất kết nối).');
        }

        if ($phanHoi->failed()) {
            Log::error('Gemini API lỗi', [
                'status' => $phanHoi->status(),
                'response' => $phanHoi->body(),
            ]);

            throw new \Exception('Gemini API lỗi HTTP ' . $phanHoi->status());
        }

        $json = $phanHoi->json('candidates.0.content.parts.0.text');
        $ketQua = json_decode($json, true);

        if (!is_array($ketQua)) {
            Log::error('Gemini trả về JSON không hợp lệ', [
                'response' => $json,
            ]);

            throw new \Exception('Không đọc được kết quả từ Gemini.');
        }

        return $ketQua;
    }

    // Escape ký tự đặc biệt của LIKE
    private function escapeLike($chuoi)
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $chuoi);
    }

    /**
    * Chọn sản phẩm: ưu tiên danh mục Gemini nhận diện, nhưng nếu quá ít
    * thì mở rộng sang các danh mục khác để giai đoạn 2 vẫn có đủ dữ liệu đánh giá.
     */
    private function chonSanPham($goc, array $tuKhoa, int $idDanhMuc)
    {
        if ($idDanhMuc <= 0) {
            return $this->layTheoDoLienQuan(clone $goc, $tuKhoa, self::SOLUONGSANPHAM);
        }

        $danhSachSanPham = $this->layTheoDoLienQuan(
            (clone $goc)->where('id_danhmuc', $idDanhMuc),
            $tuKhoa,
            self::SOLUONGSANPHAM
        );

        if ($danhSachSanPham->count() < self::SOLUONGSANPHAMTOITHIEU) {
            $them = $this->layTheoDoLienQuan(
                (clone $goc)->where(function ($q) use ($idDanhMuc) {
                    $q->whereNull('id_danhmuc')
                        ->orWhere('id_danhmuc', '!=', $idDanhMuc);
                }),
                $tuKhoa,
                self::SOLUONGSANPHAM - $danhSachSanPham->count()
            );

            $danhSachSanPham = $danhSachSanPham->concat($them)->values();
        }

        return $danhSachSanPham;
    }

    /**
     * Lấy tối đa $gioiHan sản phẩm, xếp theo độ liên quan với từ khóa
     * (khớp càng nhiều từ khóa càng lên đầu), không xếp theo ID mới nhất.
     */
    private function layTheoDoLienQuan($truyVan, array $tuKhoa, int $gioiHan)
    {
        if ($gioiHan <= 0) {
            return collect();
        }

        $ketQua = collect();

        if (!empty($tuKhoa)) {
            $khop = (clone $truyVan)
                ->where(function ($q) use ($tuKhoa) {
                    foreach ($tuKhoa as $tu) {
                        $mau = '%' . $this->escapeLike($tu) . '%';

                        $q->orWhere('tensanpham', 'like', $mau)
                            ->orWhere('mota', 'like', $mau)
                            ->orWhereHas('loaica', function ($l) use ($mau) {
                                $l->where('tenloaica', 'like', $mau);
                            });
                    }
                })
                ->limit(200)
                ->get();

            // Đếm số từ khóa khớp (bỏ dấu, không phân biệt hoa thường)
            $tuKhoaThuong = array_map(fn ($t) => Str::lower(Str::ascii($t)), $tuKhoa);

            $ketQua = $khop
                ->map(function ($sp) use ($tuKhoaThuong) {
                    $noiDung = Str::lower(Str::ascii(
                        $sp->tensanpham . ' ' . $sp->mota . ' ' . ($sp->loaica?->tenloaica ?? '')
                    ));

                    $sp->diem_lien_quan = collect($tuKhoaThuong)
                        ->filter(fn ($t) => $t !== '' && str_contains($noiDung, $t))
                        ->count();

                    return $sp;
                })
                ->sortByDesc(fn ($sp) => $sp->diem_lien_quan * 1000000 + $sp->id_sanpham)
                ->take($gioiHan)
                ->values();
        }

        // Chưa đủ: bổ sung sản phẩm có thông tin loài cá trước (giúp Gemini
        // suy luận độ khó nuôi, tính cách...), rồi mới tới sản phẩm còn lại
        $conThieu = $gioiHan - $ketQua->count();

        if ($conThieu > 0) {
            $daLay = $ketQua->pluck('id_sanpham')->all();

            // Lấy rộng hơn rồi xen kẽ theo loài, để Gemini thấy nhiều loài khác nhau
            // thay vì chỉ các sản phẩm mới đăng của cùng một loài
            $coLoai = $this->xenKeTheoLoai(
                (clone $truyVan)
                    ->whereNotIn('id_sanpham', $daLay)
                    ->whereHas('loaica')
                    ->orderBy('id_sanpham', 'desc')
                    ->limit($conThieu * 4)
                    ->get(),
                $conThieu
            );

            $ketQua = $ketQua->concat($coLoai);
            $conThieu = $gioiHan - $ketQua->count();

            if ($conThieu > 0) {
                $conLai = (clone $truyVan)
                    ->whereNotIn('id_sanpham', $ketQua->pluck('id_sanpham')->all())
                    ->orderBy('id_sanpham', 'desc')
                    ->limit($conThieu)
                    ->get();

                $ketQua = $ketQua->concat($conLai);
            }
        }

        return $ketQua->values();
    }

    // Quy giá trị dokhonuoi trong database về mức 1-3, không nhận ra thì trả null
    private function mucDoKhoNuoi($giaTri): ?int
    {
        if ($giaTri === null || trim((string) $giaTri) === '') {
            return null;
        }

        $chuan = preg_replace('/[^a-z]/', '', Str::lower(Str::ascii((string) $giaTri)));

        return self::GIATRIDOKHO[$chuan] ?? null;
    }

    // Xen kẽ sản phẩm theo từng loài: mỗi loài một sản phẩm, rồi vòng tiếp
    private function xenKeTheoLoai($danhSach, int $soLuong)
    {
        $nhom = $danhSach
            ->groupBy(fn ($sp) => $sp->loaica?->getKey() ?? 0)
            ->map(fn ($g) => $g->values())
            ->values();

        $ketQua = collect();
        $vong = 0;

        while ($ketQua->count() < $soLuong) {
            $themDuoc = false;

            foreach ($nhom as $g) {
                if (isset($g[$vong])) {
                    $ketQua->push($g[$vong]);
                    $themDuoc = true;

                    if ($ketQua->count() >= $soLuong) {
                        break;
                    }
                }
            }

            if (!$themDuoc) {
                break;
            }

            $vong++;
        }

        return $ketQua;
    }

    public function guiTinNhan(Request $request)
    {
        // Khách gửi chữ, ảnh, hoặc cả hai (ít nhất một thứ)
        $request->validate([
            'noidung' => 'required_without:anh|nullable|string|max:500',
            'anh' => 'required_without:noidung|nullable|image|max:4096',
        ]);

        $apiKey = config('services.gemini.key');

        if (empty($apiKey)) {
            return response()->json([
                'thanhcong' => false,
                'traloi' => 'Chưa cấu hình Gemini API key.',
            ], 500);
        }

        try {
            $cauTimKiem = trim((string) $request->input('noidung', ''));

            // Ảnh khách gửi (nếu có): gửi thẳng cho Gemini nhận diện, không lưu lên server
            $anh = null;

            if ($request->hasFile('anh')) {
                $tep = $request->file('anh');

                $anh = [
                    'mime' => $tep->getMimeType(),
                    'data' => base64_encode(file_get_contents($tep->getRealPath())),
                ];
            }

            $cauChoGemini = $cauTimKiem !== ''
                ? $cauTimKiem
                : 'Khách không nhập chữ, chỉ gửi một hình ảnh. Hãy nhận diện nội dung ảnh và tìm sản phẩm tương tự.';

            $cauHienThi = $cauTimKiem !== '' ? $cauTimKiem : '(khách gửi hình ảnh)';
            // Đọc các phần kiến thức cần thiết từ tài liệu Word
            $kienThucPhanTich = '';
            $kienThucDanhGia = '';

            try {
                $docAI = app(DocxNguyenTacAI::class);

                // Kiến thức phục vụ phân tích yêu cầu tìm kiếm
                $kienThucPhanTich = $docAI->layNoiDungTheoPhan([
                    1, 2, 3, 4, 5, 14, 25
                ]);

                // Kiến thức phục vụ đánh giá mức độ phù hợp của sản phẩm
                $kienThucDanhGia = $docAI->layNoiDungTheoPhan([
                    1, 4, 5, 14, 15, 21, 22, 23, 24, 25, 26
                ]);

            } catch (\Throwable $e) {
                Log::warning('Không đọc được kiến thức AI từ Word', [
                    'message' => $e->getMessage(),
                ]);
            }

            // 1. Danh mục thực tế
            $danhMucs = DanhMuc::orderBy('id_danhmuc')
                ->get(['id_danhmuc', 'tendanhmuc']);

            $danhMucChoAI = $danhMucs->map(function ($dm) {
                return [
                    'id' => $dm->id_danhmuc,
                    'ten' => $dm->tendanhmuc,
                ];
            })->values()->all();

            // 2. Giai đoạn 1: Gemini phân tích câu tìm kiếm thành tiêu chí
            $huongDan = '
            
            Bạn là bộ máy tìm kiếm thông minh của sàn cá cảnh AquaMarket.

            Khách nhập một câu mô tả tự nhiên. Việc của bạn là chuyển câu đó
            thành tiêu chí tìm kiếm có cấu trúc. Bạn KHÔNG trò chuyện với khách.

            QUY TẮC:
            - Luôn xem câu của khách là yêu cầu tìm sản phẩm.
            - Hiểu mô tả không chính xác tên cá (vd "cá nhỏ dễ nuôi" là
              nhóm cá nhỏ, độ khó nuôi thấp).
            - tukhoa: 3 đến 8 từ khóa ngắn có thể xuất hiện trong tên sản phẩm
              hoặc tên loài cá (gồm tên gọi khác, tên tiếng Anh phổ biến,
              tên loài phù hợp với nhu cầu). Không đưa từ chung chung
              như "cá", "đẹp", "dễ nuôi".
            - tieuchibatbuoc: các tiêu chí khách NÓI RÕ hoặc hiển nhiên không thể
              thiếu (loại sản phẩm, độ khó nuôi, kích thước, môi trường nuôi,
              mục đích sử dụng, ngân sách...). Mỗi tiêu chí là một cụm ngắn.
            - tieuchiuutien: các mong muốn phụ, có thì tốt (màu sắc, hình dáng,
              nguồn gốc...). Không đưa vào đây điều khách đã nói là bắt buộc.
            - giatoida: ngân sách tối đa theo VNĐ nếu khách nói rõ, nếu không thì 0.
            - dokhonuoitoida: chỉ điền khi độ khó chăm sóc là tiêu chí BẮT BUỘC:
              "de" (khách cần cá dễ nuôi), "trungbinh" hoặc "kho" là mức khó nhất
              khách chấp nhận; trường hợp khác điền "khongnoi".
            - Với thức ăn, phụ kiện, thuốc: đặt tiêu chí theo mục đích sử dụng,
              không áp dụng đặc điểm loài cá cho sản phẩm không phải cá.
            - Nếu khách gửi kèm ảnh: nhìn ảnh để nhận ra loài cá, thức ăn, phụ kiện
              hoặc thuốc. tomtatnhucau nói rõ điều bạn thấy trong ảnh; tukhoa là tên
              loài hoặc loại sản phẩm nhận ra được (kèm tên gọi khác). Nếu ảnh không rõ
              hoặc không chắc loài, KHÔNG khẳng định chắc: ghi tiêu chí theo hình dáng,
              màu sắc nhìn thấy và để từ khóa là các loài giống nhất. Nếu ảnh không liên
              quan đến cá cảnh hoặc thủy sinh, điền cauhoilamro.
            - Không tự bịa sản phẩm, giá, cửa hàng.
            - id_danhmuc: chỉ chọn ID trong danh sách, chưa chắc thì trả 0.
            - tomtatnhucau: một câu ngắn nói lại nhu cầu của khách.
            - cauhoilamro: chỉ điền khi câu quá mơ hồ để tìm (vd chỉ có
              "cho tôi cái gì đó"), tối đa một câu hỏi ngắn; còn lại để chuỗi rỗng.
            ';

            // Bổ sung kiến thức từ tài liệu Word
            $huongDan .= "\n\nKIẾN THỨC AQUAMARKET:\n" . $kienThucPhanTich;

            $huongDan .= "\nDanh mục hiện có:\n"
                . json_encode($danhMucChoAI, JSON_UNESCAPED_UNICODE);

            $schemaPhanTich = [
                'type' => 'OBJECT',
                'properties' => [
                    'tomtatnhucau' => ['type' => 'STRING'],
                    'id_danhmuc' => ['type' => 'INTEGER'],
                    'tukhoa' => [
                        'type' => 'ARRAY',
                        'items' => ['type' => 'STRING']
                    ],
                    'giatoida' => ['type' => 'INTEGER'],
                    'tieuchibatbuoc' => [
                        'type' => 'ARRAY',
                        'items' => ['type' => 'STRING']
                    ],
                    'tieuchiuutien' => [
                        'type' => 'ARRAY',
                        'items' => ['type' => 'STRING']
                    ],
                    'cauhoilamro' => ['type' => 'STRING'],
                    'dokhonuoitoida' => [
                        'type' => 'STRING',
                        'enum' => ['khongnoi', 'de', 'trungbinh', 'kho'],
                    ],
                ],
                'required' => [
                    'tomtatnhucau',
                    'id_danhmuc',
                    'tukhoa',
                    'giatoida',
                    'tieuchibatbuoc',
                    'tieuchiuutien',
                    'cauhoilamro',
                    'dokhonuoitoida',
                ]
            ];

            $phanTich = $this->goiGemini(
                $apiKey,
                $huongDan,
                $cauChoGemini,
                $schemaPhanTich,
                $anh
            );

            // Kiểm tra danh mục AI nhận diện
            $idDanhMuc = (int) ($phanTich['id_danhmuc'] ?? 0);

            if (!$danhMucs->contains(fn ($dm) => (int) $dm->id_danhmuc === $idDanhMuc)) {
                $idDanhMuc = 0;
            }

            $giaToiDa = max(0, (int) ($phanTich['giatoida'] ?? 0));

            $tuKhoa = collect($phanTich['tukhoa'] ?? [])
                ->map(fn ($t) => trim((string) $t))
                ->filter(fn ($t) => mb_strlen($t) >= 2)
                ->unique()
                ->take(8)
                ->values()
                ->all();

            $tieuChiBatBuoc = collect($phanTich['tieuchibatbuoc'] ?? [])
                ->map(fn ($t) => trim((string) $t))->filter()->values()->all();

            $tieuChiUuTien = collect($phanTich['tieuchiuutien'] ?? [])
                ->map(fn ($t) => trim((string) $t))->filter()->values()->all();

            // Gộp lại để hiển thị cho khách
            $tieuChiHienThi = array_values(array_merge($tieuChiBatBuoc, $tieuChiUuTien));

            // Yêu cầu quá mơ hồ (không có từ khóa, không rõ danh mục): hỏi lại và dừng
            $cauHoiLamRo = trim((string) ($phanTich['cauhoilamro'] ?? ''));

            if ($cauHoiLamRo !== '' && empty($tuKhoa) && $idDanhMuc === 0) {
                return response()->json([
                    'thanhcong' => true,
                    'traloi' => $cauHoiLamRo,
                    'cauhoilamro' => '',
                    'tieuchi' => [
                        'tomtatnhucau' => $phanTich['tomtatnhucau'] ?? '',
                        'tieuchidanhgia' => [],
                        'giatoida' => $giaToiDa,
                        'id_danhmuc' => 0,
                    ],
                    'sanpham' => [],
                ]);
            }

            // 3. Laravel lấy danh sách sản phẩm có khả năng liên quan cao từ database
            $goc = SanPham::hienThi()
                ->where('soluongton', '>', 0)
                ->whereHas('nhacungcap', function ($q) {
                    $q->where('trangthaiduyet', 'daduyet');
                })
                ->with(['nhacungcap', 'danhmuc', 'loaica', 'hinhanh']);

            if ($giaToiDa > 0) {
                $goc->where('gia', '<=', $giaToiDa);
            }

            // Danh mục chỉ để ưu tiên, không khóa cứng (phòng Gemini phân loại nhầm)
            $danhSachSanPham = $this->chonSanPham($goc, $tuKhoa, $idDanhMuc);

            // Loại sản phẩm mà dữ liệu thật trong database mâu thuẫn với tiêu chí
            // bắt buộc về độ khó nuôi (không để Gemini quyết định phần này)
            $doKhoToiDa = self::DOKHONUOI[$phanTich['dokhonuoitoida'] ?? ''] ?? null;

            if ($doKhoToiDa !== null) {
                $danhSachSanPham = $danhSachSanPham->reject(function ($sp) use ($doKhoToiDa) {
                    $muc = $this->mucDoKhoNuoi($sp->loaica?->dokhonuoi);

                    return $muc !== null && $muc > $doKhoToiDa;
                })->values();
            }

            $sanPhamGoiY = collect();
            $tomTat = '';

            if ($danhSachSanPham->isEmpty()) {
                $tomTat = $giaToiDa > 0
                    ? 'Chưa có sản phẩm còn hàng phù hợp trong mức giá này.'
                    : 'Hiện chưa có sản phẩm còn hàng phù hợp với yêu cầu của bạn.';
            } else {
                // 4. Giai đoạn 2: Gemini chấm điểm mức độ phù hợp của từng sản phẩm
                $duLieuSanPham = $danhSachSanPham->map(function ($sp) {
                    $loaiCa = $sp->loaica;

                    return [
                        'id' => $sp->id_sanpham,
                        'ten' => $sp->tensanpham,
                        'mota' => Str::limit((string) $sp->mota, 150),
                        'gia' => $sp->gia,
                        'soluongton' => $sp->soluongton,
                        'kichthuocdangbancm' => $sp->kichthuoc,
                        'xuatxu' => $sp->xuatxu,
                        'danhmuc' => $sp->danhmuc?->tendanhmuc,
                        'thongtinloaica' => $loaiCa ? [
                            'tenloai' => $loaiCa->tenloaica,
                            'kichthuoctruongthanh' => $loaiCa->kichthuoctruongthanh,
                            'dokhonuoi' => $loaiCa->dokhonuoi,
                            'tinhcach' => $loaiCa->tinhcach,
                            'moitruongsong' => $loaiCa->moitruongsong,
                            'nhietdo' => $loaiCa->nhietdo,
                            'ph' => $loaiCa->ph,
                        ] : null,
                        'cuahang' => $sp->nhacungcap?->tencuahang,
                        'diachicuahang' => $sp->nhacungcap?->diachi,
                    ];
                })->values()->all();

                $huongDanDanhGia = '
                Bạn là bộ máy xếp hạng kết quả tìm kiếm của sàn cá cảnh AquaMarket.

                Bạn nhận: câu khách nhập, nhu cầu đã phân tích, tiêu chí,
                và danh sách sản phẩm thật lấy từ database.

                NHIỆM VỤ:
                - Chấm diemphuhop (0-100) cho từng sản phẩm dựa trên dữ liệu được cung cấp.
                - Chỉ trả về sản phẩm có điểm từ 40 trở lên, tối đa 10 sản phẩm,
                  sắp xếp điểm giảm dần.
                - lydo: một câu ngắn (dưới 25 từ) nói vì sao hợp, nêu điểm hạn chế nếu có.
                - Tiêu chí bắt buộc quyết định điểm cao: chỉ sản phẩm đáp ứng ĐỦ mọi
                  tiêu chí bắt buộc mới được từ 70 điểm trở lên.
                - Tiêu chí ưu tiên chỉ dùng để xếp hạng giữa các sản phẩm đã đạt
                  tiêu chí bắt buộc (trong khoảng 70-100).
                - datbatbuoc = "khongdat" khi dữ liệu cho thấy rõ sản phẩm KHÔNG đáp ứng
                  một tiêu chí bắt buộc (điểm dưới 40).
                - datbatbuoc = "chuacodulieu" khi dữ liệu KHÔNG đề cập một tiêu chí bắt buộc
                  (vd khách cần dễ nuôi nhưng sản phẩm không có thông tin độ khó nuôi):
                  điểm tối đa 69 và lydo ghi rõ "chưa có dữ liệu về ...".
                  Không suy ra từ lời quảng cáo chung chung như "đẹp", "khỏe".
                - datbatbuoc = "dat" khi đáp ứng mọi tiêu chí bắt buộc, hoặc khi
                  không có tiêu chí bắt buộc nào.
                - Thang điểm: 90-100 đạt đủ bắt buộc và nhiều ưu tiên; 70-89 đạt đủ
                  bắt buộc; 40-69 đáp ứng một phần hoặc thiếu dữ liệu; dưới 40 thì loại.
                - Nếu khách có nêu khu vực hoặc địa điểm, ưu tiên cửa hàng có địa chỉ phù hợp.
                - Không dựa vào tên sản phẩm hay ID mới cũ.
                - Không suy diễn thông tin không có trong dữ liệu.
                - Không tạo ID sản phẩm, không đề xuất sản phẩm ngoài danh sách.
                - tomtat: một câu ngắn tóm tắt kết quả (không chào hỏi, không hỏi lại).
                - Nếu không sản phẩm nào phù hợp, trả goiy rỗng và nói rõ trong tomtat.
                ';
                // Bổ sung kiến thức từ tài liệu Word
                $huongDanDanhGia .= "\n\nKIẾN THỨC AQUAMARKET:\n"
                    . $kienThucDanhGia;

                $noiDungDanhGia = 'CÂU KHÁCH NHẬP:' . "\n" . $cauHienThi
                    . "\n\nNHU CẦU ĐÃ PHÂN TÍCH:\n" . ($phanTich['tomtatnhucau'] ?? '')
                    . "\n\nTIÊU CHÍ BẮT BUỘC:\n"
                    . json_encode($tieuChiBatBuoc, JSON_UNESCAPED_UNICODE)
                    . "\n\nTIÊU CHÍ ƯU TIÊN:\n"
                    . json_encode($tieuChiUuTien, JSON_UNESCAPED_UNICODE)
                    . "\n\nDANH SÁCH SẢN PHẨM THỰC TẾ:\n"
                    . json_encode($duLieuSanPham, JSON_UNESCAPED_UNICODE);

                $schemaDanhGia = [
                    'type' => 'OBJECT',
                    'properties' => [
                        'tomtat' => ['type' => 'STRING'],
                        'goiy' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'idsanpham' => ['type' => 'INTEGER'],
                                    'diemphuhop' => ['type' => 'INTEGER'],
                                    'lydo' => ['type' => 'STRING'],
                                    'datbatbuoc' => [
                                        'type' => 'STRING',
                                        'enum' => ['dat', 'chuacodulieu', 'khongdat'],
                                    ],
                                ],
                                'required' => ['idsanpham', 'diemphuhop', 'lydo', 'datbatbuoc']
                            ]
                        ]
                    ],
                    'required' => ['tomtat', 'goiy']
                ];

                $danhGia = $this->goiGemini(
                    $apiKey,
                    $huongDanDanhGia,
                    $noiDungDanhGia,
                    $schemaDanhGia
                );

                // 5. Chỉ chấp nhận ID thuộc danh sách database
                $danhSachSanPhamTheoId = $danhSachSanPham->keyBy('id_sanpham');

                foreach (($danhGia['goiy'] ?? []) as $goiY) {
                    $id = (int) ($goiY['idsanpham'] ?? 0);

                    if (!$danhSachSanPhamTheoId->has($id) || $sanPhamGoiY->contains('id', $id)) {
                        continue;
                    }

                    $diem = max(0, min(100, (int) ($goiY['diemphuhop'] ?? 0)));

                    // Laravel ép luật chấm điểm, không tin hoàn toàn điểm của Gemini
                    $datBatBuoc = $goiY['datbatbuoc'] ?? 'chuacodulieu';

                    if ($datBatBuoc === 'khongdat') {
                        continue;
                    }

                    if ($datBatBuoc === 'chuacodulieu' && !empty($tieuChiBatBuoc)) {
                        $diem = min($diem, 69);
                    }

                    if ($diem < self::DIEMTOITHIEU) {
                        continue;
                    }

                    $sp = $danhSachSanPhamTheoId->get($id);

                    $anh = $sp->hinhanh->first(function ($h) {
                        return file_exists(public_path($h->duongdan));
                    });

                    $sanPhamGoiY->push([
                        'id' => $sp->id_sanpham,
                        'url' => route('sanpham.chitiet', $sp->id_sanpham),
                        'ten' => $sp->tensanpham,
                        'gia' => $sp->gia,
                        'danhmuc' => $sp->danhmuc?->tendanhmuc,
                        'cuahang' => $sp->nhacungcap?->tencuahang,
                        'diachi' => $sp->nhacungcap?->diachi,
                        'hinhanh' => $anh?->duongdan,
                        'diemphuhop' => $diem,
                        'lydogoiy' => $goiY['lydo'] ?? '',
                    ]);
                }

                // Sắp xếp theo điểm giảm dần, lấy tối đa 10
                $sanPhamGoiY = $sanPhamGoiY
                    ->sortByDesc('diemphuhop')
                    ->take(10)
                    ->values();

                $tomTat = $danhGia['tomtat'] ?? '';

                if ($sanPhamGoiY->isEmpty() && $tomTat === '') {
                    $tomTat = 'Chưa tìm thấy sản phẩm thật sự phù hợp với yêu cầu của bạn.';
                }
            }

            // 6. Trả kết quả về giao diện
            return response()->json([
                'thanhcong' => true,
                'traloi' => $tomTat,
                'cauhoilamro' => $phanTich['cauhoilamro'] ?? '',
                'tieuchi' => [
                    'tomtatnhucau' => $phanTich['tomtatnhucau'] ?? '',
                    'tieuchidanhgia' => $tieuChiHienThi,
                    'giatoida' => $giaToiDa,
                    'id_danhmuc' => $idDanhMuc,
                ],
                'sanpham' => $sanPhamGoiY,
            ]);

        } catch (\Throwable $e) {

            Log::error('Lỗi xử lý tìm kiếm AI AquaMarket', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'thanhcong' => false,
                'traloi' => 'Tìm kiếm AI đang gặp sự cố. Bạn thử lại sau nhé!',
            ], 500);
        }
    }

    public function goiYTimKiem(Request $request)
    {
        $tuKhoa = trim((string) $request->query('tuKhoa', ''));

        if (mb_strlen($tuKhoa) < 2) {
            return response()->json([]);
        }

        $goiY = SanPham::hienThi()
            ->where('soluongton', '>', 0)
            ->where('tensanpham', 'LIKE', '%' . $tuKhoa . '%')
            ->select('tensanpham')
            ->distinct()
            ->orderBy('tensanpham')
            ->limit(8)
            ->pluck('tensanpham');

        return response()->json($goiY);
    }
}