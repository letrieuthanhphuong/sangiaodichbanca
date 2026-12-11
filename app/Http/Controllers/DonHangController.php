<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DonHangController extends Controller
{
    // Hiển thị lịch sử đơn hàng của khách hàng
    public function lichSu()
    {
        $donhang = DonHang::where('id_nguoidung', Auth::id())
            ->orderByDesc('ngaytao')
            ->paginate(5);

        return view('donhang.lichsu', compact('donhang'));
    }

    public function chiTiet($id)
    {
        $donhang = DonHang::where('id_nguoidung', Auth::id())
            ->where('id_donhang', $id)
            ->with([
                'chitietdonhang.sanpham.hinhanh',
                'chitietdonhang.nhacungcap',
            ])
            ->firstOrFail();

        return view('donhang.chitiet', compact('donhang'));
    }

    // Khách hàng hủy đơn hàng
    public function huyDonHang(Request $yeucau, $id)
    {
        $yeucau->validate([
            'lydohuy' => 'required|string|max:500',
        ], [
            'lydohuy.required' => 'Vui lòng chọn lý do hủy đơn hàng.',
            'lydohuy.max' => 'Lý do hủy không được vượt quá 500 ký tự.',
        ]);

        try {
            DB::transaction(function () use ($id, $yeucau) {
                $donhang = DonHang::where('id_donhang', $id)
                    ->where('id_nguoidung', Auth::id())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($donhang->trangthaidonhang !== 'choxacnhan') {
                    throw new \Exception('Đơn hàng không còn được phép hủy.');
                }

                // Không cho tự hủy đơn VNPay đã thanh toán
                if (
                    $donhang->phuongthucthanhtoan === 'vnpay' &&
                    $donhang->trangthaithanhtoan === 'dathanhtoan'
                ) {
                    throw new \Exception('Đơn hàng đã thanh toán VNPay. Vui lòng liên hệ quản trị viên để được hỗ trợ.');
                }
    
                // Chỉ COD mới cần hoàn lại tồn kho khi hủy
                if ($donhang->phuongthucthanhtoan === 'cod') {
                    $chitiet = ChiTietDonHang::where('id_donhang', $id)->get();

                    foreach ($chitiet as $dong) {
                        $sanpham = SanPham::where('id_sanpham', $dong->id_sanpham)
                            ->lockForUpdate()
                            ->first();

                        if ($sanpham) {
                            $sanpham->soluongton += $dong->soluong;

                            if ($sanpham->trangthai === 'hethang') {
                                $sanpham->trangthai = 'dangban';
                            }

                            $sanpham->save();
                        }
                    }
                }

                $donhang->update([
                    'trangthaidonhang' => 'dahuy',
                    'lydohuy' => $yeucau->lydohuy,
                    'ngayhuy' => now('Asia/Ho_Chi_Minh'),
                ]);
            });

            return redirect()->route('donhang.chitiet', $id)
                ->with('thongbao', [
                    'loai' => 'thanhcong',
                    'tieude' => 'Đã hủy đơn hàng',
                    'noidung' => 'Đơn hàng đã được hủy thành công.',
                ]);

        } catch (\Throwable $loi) {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Không thể hủy đơn hàng',
                'noidung' => $loi->getMessage(),
            ]);
        }
    }
    public function xacNhanNhanHang($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $donhang = DonHang::where('id_donhang', $id)
                    ->where('id_nguoidung', Auth::id())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($donhang->trangthaidonhang !== 'dagiao') {
                    throw new \Exception(
                        'Đơn hàng chưa được giao, không thể xác nhận.'
                    );
                }

                $donhang->update([
                    'trangthaidonhang' => 'hoanthanh',
                ]);
            });

            return back()->with(
                'thanhcong',
                'Bạn đã xác nhận nhận hàng thành công.'
            );

        } catch (\Throwable $loi) {
            return back()->with(
                'loi',
                $loi->getMessage()
            );
        }
    }
}