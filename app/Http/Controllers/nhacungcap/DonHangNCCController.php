<?php

namespace App\Http\Controllers\NhaCungCap;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use Illuminate\Support\Facades\Auth;
use App\Models\Giaohang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class DonHangNCCController extends Controller
{
    public function danhSach()
    {
        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        $donhang = DonHang::whereHas('chitietdonhang', function ($query) use ($idNhaCungCap) {
            $query->where('id_nhacungcap', $idNhaCungCap);
        })
        ->with([
            'chitietdonhang' => function ($query) use ($idNhaCungCap) {
                $query->where('id_nhacungcap', $idNhaCungCap);
            },
            'giaohang' => function ($query) use ($idNhaCungCap) {
                $query->where('id_nhacungcap', $idNhaCungCap);
            }
        ])
        ->orderByDesc('ngaytao')
        ->paginate(10);

        return view('nhacungcap.donhang.danhsach', compact('donhang'));
    }
    public function capNhatGiaoHang(Request $yeucau, $id)
    {
        $yeucau->validate([
            'trangthaigiaohang' => 'required|in:daxacnhan,danggiao,dagiao',
        ]);

        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        try {
            DB::transaction(function () use ($yeucau, $id, $idNhaCungCap) {

                $donhang = DonHang::where('id_donhang', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($donhang->trangthaidonhang === 'dahuy') {
                    throw new \Exception('Đơn hàng đã bị hủy, không thể cập nhật giao hàng.');
                }

                // VNPay phải thanh toán thành công mới được giao hàng
                if (
                    $donhang->phuongthucthanhtoan === 'vnpay' &&
                    $donhang->trangthaithanhtoan !== 'dathanhtoan'
                ) {
                    throw new \Exception('Đơn hàng VNPay chưa được thanh toán.');
                }

                $giaohang = Giaohang::where('id_donhang', $id)
                    ->where('id_nhacungcap', $idNhaCungCap)
                    ->lockForUpdate()
                    ->firstOrFail();

                $trangThaiCu = $giaohang->trangthaigiaohang;
                $trangThaiMoi = $yeucau->trangthaigiaohang;

                $cacBuoc = [
                    'choxacnhan' => 'daxacnhan',
                    'daxacnhan' => 'danggiao',
                    'danggiao' => 'dagiao',
                ];

                if (
                    !isset($cacBuoc[$trangThaiCu]) ||
                    $cacBuoc[$trangThaiCu] !== $trangThaiMoi
                ) {
                    throw new \Exception('Trạng thái giao hàng không hợp lệ.');
                }

                $dulieu = [
                    'trangthaigiaohang' => $trangThaiMoi,
                ];

                if ($trangThaiMoi === 'daxacnhan') {
                    $dulieu['ngayxacnhan'] = now('Asia/Ho_Chi_Minh');
                } elseif ($trangThaiMoi === 'danggiao') {
                    $dulieu['ngaygiaohang'] = now('Asia/Ho_Chi_Minh');
                } elseif ($trangThaiMoi === 'dagiao') {
                    $dulieu['ngaydagiao'] = now('Asia/Ho_Chi_Minh');
                }

                $giaohang->update($dulieu);

                // Tính trạng thái giao hàng chung
                $cacGiaoHang = Giaohang::where('id_donhang', $id)->get();

                $trangThaiDonHang = 'choxacnhan';

                if ($cacGiaoHang->isNotEmpty()) {
                    if ($cacGiaoHang->every(fn($g) => $g->trangthaigiaohang === 'dagiao')) {
                        $trangThaiDonHang = 'dagiao';
                    } elseif ($cacGiaoHang->contains('trangthaigiaohang', 'choxacnhan')) {
                        $trangThaiDonHang = 'choxacnhan';
                    } elseif ($cacGiaoHang->contains('trangthaigiaohang', 'daxacnhan')) {
                        $trangThaiDonHang = 'daxacnhan';
                    } elseif ($cacGiaoHang->contains('trangthaigiaohang', 'danggiao')) {
                        $trangThaiDonHang = 'danggiao';
                    }
                }

                $donhang->update([
                    'trangthaidonhang' => $trangThaiDonHang,
                ]);
            });

            return back()
                ->with('thanhcong', 'Cập nhật trạng thái giao hàng thành công.')
                ->withFragment('donhang-' . $id);

        } catch (\Throwable $loi) {
            return back()->with('loi', $loi->getMessage());
        }
    }

    public function xacNhanThuTien($id)
    {
        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        $giaohang = Giaohang::where('id_donhang', $id)
            ->where('id_nhacungcap', $idNhaCungCap)
            ->firstOrFail();

        $donhang = DonHang::where('id_donhang', $id)->firstOrFail();
        if ($donhang->trangthaidonhang === 'dahuy') {
            return back()->with('loi', 'Đơn hàng đã bị hủy, không thể cập nhật giao hàng.');
        }

        // Chỉ áp dụng cho đơn COD
        if ($donhang->phuongthucthanhtoan !== 'cod') {
            return back()->with('loi', 'Đơn hàng này không sử dụng COD.');
        }

        // Chỉ được xác nhận thu tiền sau khi giao hàng
        if ($giaohang->trangthaigiaohang !== 'dagiao') {
            return back()->with('loi', 'Bạn cần giao hàng thành công trước khi xác nhận thu tiền.');
        }

        // Không cho xác nhận thu tiền lần hai
        if ($giaohang->trangthaithutien === 'dathu') {
            return back()->with('loi', 'Bạn đã xác nhận thu tiền đơn hàng này rồi.');
        }

        // Lưu trạng thái thu tiền của nhà cung cấp
        $giaohang->update([
            'trangthaithutien' => 'dathu',
            'ngaythutien' => now(),
        ]);

        // Kiểm tra tất cả nhà cung cấp trong đơn hàng
        $cacGiaoHang = Giaohang::where('id_donhang', $id)->get();

        if (
            $cacGiaoHang->isNotEmpty() &&
            $cacGiaoHang->every(fn($g) => $g->trangthaithutien === 'dathu')
        ) {
            $donhang->update([
                'trangthaithanhtoan' => 'dathanhtoan',
            ]);
        }

        return back()
            ->with('thanhcong', 'Xác nhận đã thu tiền thành công.')
            ->withFragment('donhang-' . $id);
    }

    public function xacNhanHoanTien($id)
    {
        $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

        $donhang = DonHang::where('id_donhang', $id)->firstOrFail();

        if (
            $donhang->phuongthucthanhtoan !== 'vnpay' ||
            $donhang->trangthaithanhtoan !== 'dathanhtoan' ||
            $donhang->trangthaidonhang !== 'dahuy'
        ) {
            return back()->with('loi', 'Đơn hàng không đủ điều kiện xác nhận hoàn tiền.');
        }

        $giaohang = Giaohang::where('id_donhang', $id)
            ->where('id_nhacungcap', $idNhaCungCap)
            ->firstOrFail();

        if ($giaohang->trangthaihoantien === 'daxacnhan') {
            return back()->with('loi', 'Bạn đã xác nhận hoàn tiền đơn hàng này rồi.');
        }

        $giaohang->update([
            'trangthaihoantien' => 'daxacnhan',
        ]);

        // Kiểm tra tất cả nhà cung cấp đã xác nhận chưa
        $cacGiaoHang = Giaohang::where('id_donhang', $id)->get();

        if ($cacGiaoHang->contains('trangthaihoantien', 'chuaxacnhan')) {
            return back()
                ->with('thanhcong', 'Đã ghi nhận xác nhận hoàn tiền của bạn. Đang chờ nhà cung cấp còn lại.')
                ->withFragment('donhang-' . $id);
        }
        // Tất cả nhà cung cấp đã xác nhận, chuyển sang chờ hoàn tiền
        $donhang->update(['trangthaithanhtoan' => 'chohoantien',]);

        return back()
            ->with('thanhcong', 'Tất cả nhà cung cấp đã xác nhận. Đơn hàng đang chờ quản trị hoàn tiền.')
            ->withFragment('donhang-' . $id);
    }
}
