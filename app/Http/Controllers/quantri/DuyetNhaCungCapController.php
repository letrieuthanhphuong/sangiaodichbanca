<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NhaCungCap;
use App\Models\KiemTraHoSo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DuyetNhaCungCapController extends Controller
{
    public function danhSach(Request $yeucau)
    {
        $trangthai = $yeucau->query('trangthai', 'choduyet');

        if (! in_array($trangthai, ['choduyet', 'daduyet', 'tuchoi'])) {
            $trangthai = 'choduyet';
        }

        $soluong = [
            'choduyet' => NhaCungCap::where('trangthaiduyet', 'choduyet')->count(),
            'daduyet'  => NhaCungCap::where('trangthaiduyet', 'daduyet')->count(),
            'tuchoi'   => NhaCungCap::where('trangthaiduyet', 'tuchoi')->count(),
        ];

        $danhsach = NhaCungCap::with(['nguoidung','kiemtrahoso',])
            ->where('trangthaiduyet', $trangthai)
            ->orderByDesc('ngaytao')
            ->get();

        return view('quantri.nhacungcap', compact('danhsach', 'trangthai','soluong'));
    }
    public function capNhatKiemTra(Request $yeucau, NhaCungCap $nhacungcap)
    {
        if ($nhacungcap->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Không thể kiểm tra',
                'noidung' => 'Hồ sơ này đã được xử lý.',
            ]);
        }

        $kiemtra = Validator::make($yeucau->all(), [
            'email' => 'required|in:chuakiemtra,dat,khongdat',
            'sodienthoai' => 'required|in:chuakiemtra,dat,khongdat',
            'diachi' => 'required|in:chuakiemtra,dat,khongdat',
            'hinhanh' => 'required|in:chuakiemtra,dat,khongdat',
            'noidung' => 'required|in:chuakiemtra,dat,khongdat',
        ], [
            'required' => 'Vui lòng chọn trạng thái cho tất cả tiêu chí.',
            'in' => 'Trạng thái kiểm tra không hợp lệ.',
        ]);

        if ($kiemtra->fails()) {
            return back()->with('thongbao', [
                'loai' => 'loi',
                'tieude' => 'Chưa lưu được kết quả',
                'noidung' => $kiemtra->errors()->first(),
            ]);
        }

        KiemTraHoSo::updateOrCreate(
            ['id_nhacungcap' => $nhacungcap->id_nhacungcap],
            $kiemtra->validated()
        );

        return back()->with([
            'thongbao' => [
                'loai' => 'thanhcong',
                'tieude' => 'Đã lưu kết quả kiểm tra',
                'noidung' => 'Kết quả kiểm tra hồ sơ đã được cập nhật.',
            ],
            'popuphoso' => $nhacungcap->id_nhacungcap,
        ]);
    }

    
    public function duyet(Request $yeucau, NhaCungCap $nhacungcap)
    {
        if ($nhacungcap->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Đã xử lý',
                'noidung' => 'Đơn này đã được xử lý rồi.',
            ]);
        }

        // Lấy kết quả kiểm tra hồ sơ của nhà cung cấp
        $kiemtra = KiemTraHoSo::where(
            'id_nhacungcap',
            $nhacungcap->id_nhacungcap
        )->first();

        // Kiểm tra đủ 5 tiêu chí đều phải đạt
        if (
            !$kiemtra ||
            $kiemtra->email !== 'dat' ||
            $kiemtra->sodienthoai !== 'dat' ||
            $kiemtra->diachi !== 'dat' ||
            $kiemtra->hinhanh !== 'dat' ||
            $kiemtra->noidung !== 'dat'
        ) {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Chưa đủ điều kiện duyệt',
                'noidung' => 'Cả 5 tiêu chí kiểm tra hồ sơ phải đạt trước khi duyệt cửa hàng.',
            ]);
        }

        // Cập nhật trạng thái nhà cung cấp
        $nhacungcap->update([
            'trangthaiduyet' => 'daduyet',
            'lydotuchoi' => null,
            'id_quantri' => $yeucau->user()->id_nguoidung,
            'ngayduyet' => now(),
        ]);

        $nhacungcap->nguoidung()->update([
            'vaitro' => 'nhacungcap',
        ]);

        return back()->with('thongbao', [
            'loai' => 'thanhcong',
            'tieude' => 'Đã duyệt',
            'noidung' => 'Cửa hàng "' . $nhacungcap->tencuahang . '" đã trở thành người bán.',
        ]);
    }


    public function tuChoi(Request $yeucau, NhaCungCap $nhacungcap)
    {
        if ($nhacungcap->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Đã xử lý',
                'noidung' => 'Đơn này đã được xử lý rồi.',
            ]);
        }

        $kiemtra = Validator::make($yeucau->all(), [
            'lydotuchoi' => 'required|string|max:500',
        ], [
            'required' => 'Vui lòng nhập lý do từ chối.',
            'max' => 'Lý do quá dài (tối đa 500 ký tự).',
        ]);

        if ($kiemtra->fails()) {
            return back()->with('thongbao', [
                'loai' => 'loi',
                'tieude' => 'Chưa từ chối được',
                'noidung' => $kiemtra->errors()->first(),
            ]);
        }

        $nhacungcap->update([
            'trangthaiduyet' => 'tuchoi',
            'lydotuchoi' => $kiemtra->validated()['lydotuchoi'],
            'id_quantri' => $yeucau->user()->id_nguoidung,
            'ngayduyet' => now(),
        ]);
        

        return back()->with('thongbao', [
            'loai' => 'thongtin',
            'tieude' => 'Đã từ chối',
            'noidung' => 'Đã từ chối cửa hàng "' . $nhacungcap->tencuahang . '".',
        ]);
    }
}