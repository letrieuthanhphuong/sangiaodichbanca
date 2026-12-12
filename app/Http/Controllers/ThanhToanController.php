<?php

namespace App\Http\Controllers;

use App\Models\GioHang;
use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Giaohang;
use Illuminate\Support\Facades\Log;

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
    // Lấy tọa độ từ địa chỉ nhận hàng bằng Photon
    public function tinhPhi(Request $yeucau)
    {
        $diachi = trim($yeucau->input('diachinhanhang', ''));

        if ($diachi === '') {
            return response()->json([
                'thanhcong' => false,
                'thongbao' => 'Vui lòng nhập địa chỉ nhận hàng.',
            ], 422);
        }

        try {
            $phanHoi = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'AquaMarket/1.0',
                ])
                ->get('https://photon.komoot.io/api/', [
                    'q' => $diachi,
                    'limit' => 1,
                    'lang' => 'en',
                ]);

            if (!$phanHoi->successful()) {
                return response()->json([
                    'thanhcong' => false,
                    'thongbao' => 'Dịch vụ định vị đang gặp lỗi.',
                ], 503);
            }

            $ketQua = $phanHoi->json();

            if (empty($ketQua['features'])) {
                return response()->json([
                    'thanhcong' => false,
                    'thongbao' => 'Không tìm thấy địa chỉ: ' . $diachi,
                ], 404);
            }

            $toado = $ketQua['features'][0]['geometry']['coordinates'];

            return response()->json([
                'thanhcong' => true,
                'vido' => (float) $toado[1],
                'kinhdo' => (float) $toado[0],
            ]);

        } catch (\Throwable $loi) {
            \Illuminate\Support\Facades\Log::error(
                'Loi tinhPhi Photon: ' . $loi->getMessage()
            );

            return response()->json([
                'thanhcong' => false,
                'thongbao' => 'Có lỗi khi xác định vị trí. Vui lòng thử lại.',
            ], 500);
        }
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

    // Xử lý đặt hàng COD
    public function datHang(Request $yeucau)
    {
        $yeucau->validate([
            'hotennguoinhan' => 'required|string|max:150',
            'sodienthoai' => 'required|string|max:20',
            'diachinhanhang' => 'required|string|max:255',
            'phuongthucthanhtoan' => 'required|in:cod,vnpay',
            'vido' => 'required|numeric|between:-90,90',
            'kinhdo' => 'required|numeric|between:-180,180',
        ]);

        try {
            $donhang = DB::transaction(function () use ($yeucau) {

                // Lấy giỏ hàng của khách
                $giohang = GioHang::where('id_nguoidung', Auth::id())
                    ->lockForUpdate()
                    ->get();

                if ($giohang->isEmpty()) {
                    throw new \Exception('Giỏ hàng đang trống.');
                }

                $idsSanpham = $giohang->pluck('id_sanpham')->unique();

                // Lấy sản phẩm và khóa dữ liệu tồn kho
                $cacSanpham = SanPham::whereIn('id_sanpham', $idsSanpham)
                    ->with('nhacungcap')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_sanpham');

                $tongtienHang = 0;
                $tongPhiShip = 0;
                $phishipcuahang = [];

                $vidoKhach = (float) $yeucau->vido;
                $kinhdoKhach = (float) $yeucau->kinhdo;

                // Kiểm tra sản phẩm và tính tiền hàng
                foreach ($giohang as $dong) {
                    $sp = $cacSanpham->get($dong->id_sanpham);

                    if (
                        !$sp ||
                        $sp->trangthai !== 'dangban' ||
                        $sp->trangthaiduyet !== 'daduyet'
                    ) {
                        throw new \Exception(
                            'Có sản phẩm không còn được phép kinh doanh.'
                        );
                    }

                    if ($sp->soluongton < $dong->soluong) {
                        throw new \Exception(
                            'Sản phẩm "' . $sp->tensanpham .
                            '" không đủ số lượng tồn kho.'
                        );
                    }

                    $tongtienHang += $sp->gia * $dong->soluong;

                    // Tính phí ship một lần cho mỗi nhà cung cấp
                    $nhacungcap = $sp->nhacungcap;
                    $idNhacungcap = $sp->id_nhacungcap;

                    if (
                        !$nhacungcap ||
                        $nhacungcap->vido === null ||
                        $nhacungcap->kinhdo === null
                    ) {
                        throw new \Exception(
                            'Nhà cung cấp "' .
                            ($nhacungcap->tencuahang ?? '') .
                            '" chưa có tọa độ.'
                        );
                    }

                    if (!isset($phishipcuahang[$idNhacungcap])) {
                        $khoangCach = $this->tinhKhoangCach(
                            $vidoKhach,
                            $kinhdoKhach,
                            (float) $nhacungcap->vido,
                            (float) $nhacungcap->kinhdo
                        );

                        $phiShip = $this->tinhPhiVanChuyen($khoangCach);

                        $phishipcuahang[$idNhacungcap] = $phiShip;
                        $tongPhiShip += $phiShip;
                    }
                }

                // Tạo đơn hàng
                $donhang = DonHang::create([
                    'id_nguoidung' => Auth::id(),
                    'hotennguoinhan' => $yeucau->hotennguoinhan,
                    'sodienthoai' => $yeucau->sodienthoai,
                    'diachinhanhang' => $yeucau->diachinhanhang,
                    'tongtien' => $tongtienHang + $tongPhiShip,
                    'phivanchuyen' => $tongPhiShip,
                    'phuongthucthanhtoan' => $yeucau->phuongthucthanhtoan,
                    'trangthaithanhtoan' => 'chuathanhtoan',
                    'trangthaidonhang' => 'choxacnhan',
                    'magiaodich' => null,
                ]);

                // Tạo thông tin giao hàng riêng cho từng nhà cung cấp
                foreach ($phishipcuahang as $idNhacungcap => $phiShip) {
                    Giaohang::create([
                        'id_donhang' => $donhang->id_donhang,
                        'id_nhacungcap' => $idNhacungcap,
                        'phivanchuyen' => $phiShip,
                        'trangthaigiaohang' => 'choxacnhan',
                    ]);
                }

                // Lưu chi tiết đơn hàng
                foreach ($giohang as $dong) {
                    $sp = $cacSanpham->get($dong->id_sanpham);

                    ChiTietDonHang::create([
                        'id_donhang' => $donhang->id_donhang,
                        'id_sanpham' => $sp->id_sanpham,
                        'id_nhacungcap' => $sp->id_nhacungcap,
                        'tensanpham' => $sp->tensanpham,
                        'gia' => $sp->gia,
                        'soluong' => $dong->soluong,
                        'thanhtien' => $sp->gia * $dong->soluong,
                    ]);

                    // Chỉ COD mới trừ tồn kho ngay
                    if ($yeucau->phuongthucthanhtoan === 'cod') {
                        $sp->soluongton -= $dong->soluong;

                        if ($sp->soluongton <= 0) {
                            $sp->soluongton = 0;
                            $sp->trangthai = 'hethang';
                        }

                        $sp->save();
                    }
                }

                // Chỉ COD mới xóa giỏ hàng ngay
                if ($yeucau->phuongthucthanhtoan === 'cod') {
                    GioHang::where('id_nguoidung', Auth::id())->delete();
                }

                return $donhang;
            });

            // Nếu khách chọn VNPay
            if ($donhang->phuongthucthanhtoan === 'vnpay') {
                return redirect()->away($this->taoUrlVNPay($donhang));
            }

            // Nếu khách chọn COD
            return redirect()->route('giohang.xem')->with('thongbao', [
                'loai' => 'thanhcong',
                'tieude' => 'Đặt hàng thành công',
                'noidung' => 'Đơn hàng #' . $donhang->id_donhang .
                    ' đã được tạo. Bạn thanh toán khi nhận hàng.',
            ]);

        } catch (\Throwable $loi) {
            return back()->withInput()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Không thể đặt hàng',
                'noidung' => $loi->getMessage(),
            ]);
        }
    }

    private function taoUrlVNPay($donhang)
    {
        $vnpUrl = config('services.vnpay.url');
        $vnpTmnCode = config('services.vnpay.tmn_code');
        $vnpHashSecret = config('services.vnpay.hash_secret');
        $vnpReturnUrl = config('services.vnpay.return_url');

        $vnpTxnRef = (string) $donhang->id_donhang;
        $thoiGianTao = now('Asia/Ho_Chi_Minh');
        // Lưu thời gian tạo giao dịch để dùng khi hoàn tiền
        $donhang->vnp_ngaytaogd = $thoiGianTao->format('YmdHis');
        $donhang->save();
        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $vnpTmnCode,
            'vnp_Amount' => (int) round($donhang->tongtien * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $vnpTxnRef,
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $donhang->id_donhang,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $vnpReturnUrl,
            'vnp_IpAddr' => request()->ip(),
            'vnp_CreateDate' => $thoiGianTao->format('YmdHis'),
            'vnp_ExpireDate' => $thoiGianTao->copy()->addMinutes(15)->format('YmdHis'),
        ];

        // Sắp xếp tham số theo thứ tự chữ cái
        ksort($inputData);

        $hashData = '';
        $query = '';
        $i = 0;

        // Mã hóa tham số theo quy tắc VNPay
        foreach ($inputData as $key => $value) {
            if ($i > 0) {
                $hashData .= '&';
                $query .= '&';
            }

            $hashData .= urlencode($key) . '=' . urlencode((string) $value);
            $query .= urlencode($key) . '=' . urlencode((string) $value);

            $i++;
        }

        // Tạo chữ ký HMAC SHA512
        $vnpSecureHash = hash_hmac(
            'sha512',
            $hashData,
            $vnpHashSecret
        );

        return $vnpUrl . '?' . $query . '&vnp_SecureHash=' . $vnpSecureHash;
    }


    public function ketQuaVNPay(Request $yeucau)
    {
        // Lấy dữ liệu VNPay trả về dưới dạng mảng
        $dulieu = $yeucau->query->all();

        $secureHash = (string) ($dulieu['vnp_SecureHash'] ?? '');

        // Bỏ chữ ký ra khỏi dữ liệu cần kiểm tra
        unset(
            $dulieu['vnp_SecureHash'],
            $dulieu['vnp_SecureHashType']
        );

        ksort($dulieu);

        $hashData = '';
        $i = 0;

        foreach ($dulieu as $key => $value) {
            if ($i > 0) {
                $hashData .= '&';
            }

            $hashData .= urlencode($key) . '=' . urlencode((string) $value);

            $i++;
        }

        $hashSecret = (string) config('services.vnpay.hash_secret');

        $chuKy = hash_hmac(
            'sha512',
            $hashData,
            $hashSecret
        );

        // Kiểm tra chữ ký
        if ($secureHash === '' || !hash_equals($chuKy, $secureHash)) {
            return redirect()->route('donhang.lichsu')
                ->with('thongbao', [
                    'loai' => 'canhbao',
                    'tieude' => 'Thanh toán không hợp lệ',
                    'noidung' => 'Không thể xác minh kết quả từ VNPay.',
                ]);
        }

        // Tìm đơn hàng của khách đang đăng nhập
        $donhang = DonHang::where('id_donhang', $dulieu['vnp_TxnRef'] ?? null)
            ->where('id_nguoidung', Auth::id())
            ->first();

        if (!$donhang || $donhang->phuongthucthanhtoan !== 'vnpay') {
            return redirect()->route('donhang.lichsu');
        }

        // Kiểm tra mã website VNPay
        if (
            ($dulieu['vnp_TmnCode'] ?? '') !==
            (string) config('services.vnpay.tmn_code')
        ) {
            return redirect()->route('donhang.lichsu')
                ->with('thongbao', [
                    'loai' => 'canhbao',
                    'tieude' => 'Thanh toán không hợp lệ',
                    'noidung' => 'Mã website VNPay không khớp.',
                ]);
        }

        // Kiểm tra số tiền
        if (
            (int) ($dulieu['vnp_Amount'] ?? 0) !==
            (int) round($donhang->tongtien * 100)
        ) {
            return redirect()->route('donhang.lichsu')
                ->with('thongbao', [
                    'loai' => 'canhbao',
                    'tieude' => 'Thanh toán không hợp lệ',
                    'noidung' => 'Số tiền thanh toán không khớp với đơn hàng.',
                ]);
        }

        // Kiểm tra kết quả thanh toán
        $thanhToanThanhCong =
            ($dulieu['vnp_ResponseCode'] ?? '') === '00' &&
            ($dulieu['vnp_TransactionStatus'] ?? '') === '00';
            if ($thanhToanThanhCong) {
            Log::info('THONG TIN THANH TOAN GOC VNPAY', [
                'id_donhang' => $dulieu['vnp_TxnRef'] ?? null,
                'vnp_TxnRef' => $dulieu['vnp_TxnRef'] ?? null,
                'vnp_TransactionNo' => $dulieu['vnp_TransactionNo'] ?? null,
                'vnp_CreateDate' => $dulieu['vnp_CreateDate'] ?? null,
                'vnp_Amount' => $dulieu['vnp_Amount'] ?? null,
                'vnp_ResponseCode' => $dulieu['vnp_ResponseCode'] ?? null,
                'vnp_TransactionStatus' => $dulieu['vnp_TransactionStatus'] ?? null,
            ]);
        }

        try {
            if ($thanhToanThanhCong) {

                // Xử lý thanh toán và tồn kho trong một giao dịch
                $ketQuaXuLy = DB::transaction(function () use ($donhang, $dulieu) {

                    // Khóa đơn hàng để tránh xử lý nhiều lần
                    $donhangKhoa = DonHang::where(
                        'id_donhang',
                        $donhang->id_donhang
                    )->lockForUpdate()->first();

                    // Đơn hàng đã thanh toán thì không trừ kho lần nữa
                    if ($donhangKhoa->trangthaithanhtoan === 'dathanhtoan') {
                        return 'dadathanh';
                    }
                    // Không xử lý thanh toán cho đơn hàng đã bị hủy
                    if ($donhangKhoa->trangthaidonhang === 'dahuy') {
                        return 'donhangdahuy';
                    }

                    if ($donhangKhoa->trangthaithanhtoan !== 'chuathanhtoan') {
                        return 'khonghople';
                    }

                    // Lấy chi tiết đơn hàng
                    $chitiet = ChiTietDonHang::where(
                        'id_donhang',
                        $donhangKhoa->id_donhang
                    )->get();

                    if ($chitiet->isEmpty()) {
                        throw new \Exception('Đơn hàng không có sản phẩm.');
                    }

                    $idsSanpham = $chitiet->pluck('id_sanpham')->unique();

                    // Khóa các sản phẩm để kiểm tra tồn kho
                    $cacSanpham = SanPham::whereIn('id_sanpham', $idsSanpham)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_sanpham');

                    // Kiểm tra tồn kho trước khi trừ
                    foreach ($chitiet as $dong) {
                        $sp = $cacSanpham->get($dong->id_sanpham);

                        if (!$sp || $sp->soluongton < $dong->soluong) {
                            throw new \Exception(
                                'Sản phẩm "' . $dong->tensanpham .
                                '" không còn đủ số lượng tồn kho. Vui lòng liên hệ quản trị viên.'
                            );
                        }
                    }

                    // Trừ tồn kho
                    foreach ($chitiet as $dong) {
                        $sp = $cacSanpham->get($dong->id_sanpham);

                        $sp->soluongton -= $dong->soluong;

                        if ($sp->soluongton <= 0) {
                            $sp->soluongton = 0;
                            $sp->trangthai = 'hethang';
                        }

                        $sp->save();
                    }

                    // Cập nhật trạng thái thanh toán
                    $donhangKhoa->update([
                        'trangthaithanhtoan' => 'dathanhtoan',
                        'magiaodich' => $dulieu['vnp_TransactionNo'] ?? null,
                    ]);

                    // Chỉ xóa các sản phẩm thuộc đơn hàng này khỏi giỏ
                    GioHang::where('id_nguoidung', $donhangKhoa->id_nguoidung)
                        ->whereIn('id_sanpham', $idsSanpham)
                        ->delete();

                    return 'thanhcong';
                });

                if ($ketQuaXuLy === 'dadathanh') {
                    return redirect()->route('donhang.lichsu')
                        ->with('thongbao', [
                            'loai' => 'thanhcong',
                            'tieude' => 'Đơn hàng đã thanh toán',
                            'noidung' => 'Đơn hàng #' . $donhang->id_donhang .
                                ' đã được xác nhận thanh toán trước đó.',
                        ]);
                }

                if ($ketQuaXuLy === 'khonghople') {
                    return redirect()->route('donhang.lichsu')
                        ->with('thongbao', [
                            'loai' => 'canhbao',
                            'tieude' => 'Không thể xử lý thanh toán',
                            'noidung' => 'Trạng thái đơn hàng không hợp lệ.',
                        ]);
                }

                if ($ketQuaXuLy === 'donhangdahuy') {
                    return redirect()->route('donhang.lichsu')
                        ->with('thongbao', [
                            'loai' => 'canhbao',
                            'tieude' => 'Đơn hàng đã bị hủy',
                            'noidung' => 'Không thể xác nhận thanh toán cho đơn hàng đã bị hủy. Nếu VNPay đã trừ tiền, vui lòng liên hệ quản trị viên để được hỗ trợ hoàn tiền.',
                        ]);
                }

                return redirect()->route('donhang.lichsu')
                    ->with('thongbao', [
                        'loai' => 'thanhcong',
                        'tieude' => 'Thanh toán thành công',
                        'noidung' => 'Đơn hàng #' . $donhang->id_donhang .
                            ' đã được thanh toán.',
                    ]);
            }

            // Thanh toán thất bại: không trừ kho, không xóa giỏ hàng
            DB::transaction(function () use ($donhang) {
                $donhangKhoa = DonHang::where(
                    'id_donhang',
                    $donhang->id_donhang
                )->lockForUpdate()->first();

                if ($donhangKhoa->trangthaithanhtoan === 'chuathanhtoan') {
                    $donhangKhoa->update([
                        'trangthaithanhtoan' => 'thatbai',
                    ]);
                }
            });

            return redirect()->route('donhang.lichsu')
                ->with('thongbao', [
                    'loai' => 'canhbao',
                    'tieude' => 'Thanh toán thất bại',
                    'noidung' => 'Đơn hàng #' . $donhang->id_donhang .
                        ' chưa được thanh toán. Giỏ hàng và tồn kho vẫn được giữ nguyên.',
                ]);

        } catch (\Throwable $loi) {
            return redirect()->route('donhang.lichsu')
                ->with('thongbao', [
                    'loai' => 'canhbao',
                    'tieude' => 'Không thể xử lý thanh toán',
                    'noidung' => $loi->getMessage(),
                ]);
        }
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