<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\KiemTraSanPham;
use Illuminate\Support\Facades\DB;
class DuyetSanPhamController extends Controller
{
    public function danhSach(Request $yeucau)
    {
        $trangthai = $yeucau->query('trangthai', 'choduyet');

        if (! in_array($trangthai, ['choduyet', 'daduyet', 'tuchoi'])) {
            $trangthai = 'choduyet';
        }

        $soluong = [
            'choduyet' => SanPham::where('trangthaiduyet', 'choduyet')->count(),
            'daduyet'  => SanPham::where('trangthaiduyet', 'daduyet')->count(),
            'tuchoi'   => SanPham::where('trangthaiduyet', 'tuchoi')->count(),
        ];

       $danhsach = SanPham::with(['nhacungcap','danhmuc','loaica','hinhanh','kiemtrasanpham'])
            ->where('trangthaiduyet', $trangthai)
            ->orderByDesc('ngaycapnhat')
            ->orderByDesc('id_sanpham')
            ->get();

        return view('quantri.sanpham', compact('danhsach', 'trangthai','soluong'));
    }

    public function capNhatKiemTra(Request $yeucau, SanPham $sanpham)
    {
        if ($sanpham->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Không thể kiểm tra',
                'noidung' => 'Sản phẩm này đã được xử lý.',
            ]);
        }

        $kiemtra = Validator::make($yeucau->all(), [
            'ten_sanpham' => 'required|in:chuakiemtra,dat,khongdat',
            'danhmuc' => 'required|in:chuakiemtra,dat,khongdat',
            'gia' => 'required|in:chuakiemtra,dat,khongdat',
            'hinhanh' => 'required|in:chuakiemtra,dat,khongdat',
            'thongtin' => 'required|in:chuakiemtra,dat,khongdat',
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

        KiemTraSanPham::updateOrCreate(
            ['id_sanpham' => $sanpham->id_sanpham],
            $kiemtra->validated()
        );

        return back()->with('thongbao', [
            'loai' => 'thanhcong',
            'tieude' => 'Đã lưu kết quả kiểm tra',
            'noidung' => 'Kết quả kiểm tra sản phẩm đã được cập nhật.',
        ]);
    }

    public function duyet(SanPham $sanpham)
    {
        if ($sanpham->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Đã xử lý',
                'noidung' => 'Sản phẩm này đã được xử lý rồi.',
            ]);
        }

        $kiemtra = $sanpham->kiemtrasanpham;
        if (
            !$kiemtra ||
            $kiemtra->ten_sanpham !== 'dat' ||
            $kiemtra->danhmuc !== 'dat' ||
            $kiemtra->gia !== 'dat' ||
            $kiemtra->hinhanh !== 'dat' ||
            $kiemtra->thongtin !== 'dat'
        ) {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Chưa đủ điều kiện duyệt',
                'noidung' => 'Cả 5 tiêu chí kiểm tra sản phẩm phải đạt trước khi duyệt.',
            ]);
        }

        // Kiểm tra nhà cung cấp đã được duyệt
        if (!$sanpham->nhacungcap ||
            $sanpham->nhacungcap->trangthaiduyet !== 'daduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Chưa đủ điều kiện duyệt',
                'noidung' => 'Nhà cung cấp chưa được duyệt.',
            ]);
        }

        // Kiểm tra thông tin sản phẩm
        if (
            empty(trim($sanpham->tensanpham ?? '')) ||
            !$sanpham->danhmuc ||
            $sanpham->gia <= 0 ||
            !$sanpham->hinhanh()->exists()
        ) {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Chưa đủ điều kiện duyệt',
                'noidung' => 'Sản phẩm phải có tên, danh mục hợp lệ, giá bán lớn hơn 0 và ít nhất một hình ảnh.',
            ]);
        }

        $sanpham->update([
            'trangthaiduyet' => 'daduyet',
            'lydotuchoi' => null,
        ]);

        return back()->with([
            'thongbao' => [
                'loai' => 'thanhcong',
                'tieude' => 'Đã lưu kết quả kiểm tra',
                'noidung' => 'Kết quả kiểm tra sản phẩm đã được cập nhật.',
            ],
            'popupsanpham' => $sanpham->id_sanpham,
        ]);
    }


    public function tuChoi(Request $yeucau, SanPham $sanpham)
    {
        if ($sanpham->trangthaiduyet !== 'choduyet') {
            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Đã xử lý',
                'noidung' => 'Sản phẩm này đã được xử lý rồi.',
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

        DB::transaction(function () use ($sanpham, $kiemtra) {
            $sanpham->update([
                'trangthaiduyet' => 'tuchoi',
                'lydotuchoi' => $kiemtra->validated()['lydotuchoi'],
            ]);

            KiemTraSanPham::where('id_sanpham', $sanpham->id_sanpham)->delete();
        });

        return back()->with('thongbao', [
            'loai' => 'thongtin',
            'tieude' => 'Đã từ chối',
            'noidung' => 'Đã từ chối sản phẩm "' . $sanpham->tensanpham . '". Nhà cung cấp sẽ thấy lý do và sửa lại.',
        ]);
    }
}