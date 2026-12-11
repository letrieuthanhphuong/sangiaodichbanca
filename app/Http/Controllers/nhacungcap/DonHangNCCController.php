<?php

namespace App\Http\Controllers\NhaCungCap;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use Illuminate\Support\Facades\Auth;
use App\Models\Giaohang;
use Illuminate\Http\Request;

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

        $giaohang = Giaohang::where('id_donhang', $id)
            ->where('id_nhacungcap', $idNhaCungCap)
            ->firstOrFail();

        $donhang = DonHang::where('id_donhang', $id)->firstOrFail();
        if ($donhang->trangthaidonhang === 'dahuy') {
            return back()->with('loi', 'Đơn hàng đã bị hủy, không thể cập nhật giao hàng.');
        }

        // VNPay phải thanh toán thành công mới được giao hàng
        if (
            $donhang->phuongthucthanhtoan === 'vnpay' &&
            $donhang->trangthaithanhtoan !== 'dathanhtoan'
        ) {
            return back()->with('loi', 'Đơn hàng VNPay chưa được thanh toán.');
        }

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
            return back()->with('loi', 'Trạng thái giao hàng không hợp lệ.');
        }

        $dulieu = [
            'trangthaigiaohang' => $trangThaiMoi,
        ];

        if ($trangThaiMoi === 'daxacnhan') {
            $dulieu['ngayxacnhan'] = now();
        } elseif ($trangThaiMoi === 'danggiao') {
            $dulieu['ngaygiaohang'] = now();
        } elseif ($trangThaiMoi === 'dagiao') {
            $dulieu['ngaydagiao'] = now();
        }

        $giaohang->update($dulieu);
        
        // Lấy trạng thái giao hàng của tất cả nhà cung cấp trong đơn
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

        // Cập nhật trạng thái chung của đơn hàng
        if ($donhang->trangthaidonhang !== 'dahuy') {
            $donhang->update([
                'trangthaidonhang' => $trangThaiDonHang,
            ]);
        }
        
        return back()->with('thanhcong', 'Cập nhật trạng thái giao hàng thành công.')->withFragment('donhang-' . $id);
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
}
