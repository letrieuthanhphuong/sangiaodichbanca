<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XacThucController;
use App\Http\Controllers\DangKyNhaCungCapController;
use App\Http\Controllers\QuanTri\TongQuanController;
use App\Http\Controllers\QuanTri\DuyetNhaCungCapController;
use App\Http\Controllers\QuanTri\DuyetSanPhamController;
use App\Http\Controllers\QuanTri\QuanLyDonHangController;
use App\Http\Controllers\QuanTri\QuanLyTaiKhoanController;
use App\Http\Controllers\NhaCungCap\BangDieuKhienController;
use App\Http\Controllers\NhaCungCap\SanPhamController;
use App\Http\Controllers\NhaCungCap\DonHangNCCController;
use App\Http\Controllers\TrangChuController;
use App\Http\Controllers\DanhSachSanPhamController;
use App\Http\Controllers\ChiTietSanPhamController;
use App\Http\Controllers\GioHangController;
use App\Http\Controllers\TimKiemAIController;
use App\Http\Controllers\ThanhToanController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\GoiYSanPhamController;


Route::get('/', [TrangChuController::class, 'hienTrangChu']);

// Người chưa đăng nhập 
// throttle:số lần,1 phút = giới hạn số lần gửi trong 1 phút
Route::middleware('guest')->group(function () {
    Route::post('/dangky', [XacThucController::class, 'dangKy'])->middleware('throttle:6,1')->name('dangky');
    Route::post('/dangnhap', [XacThucController::class, 'dangNhap'])->middleware('throttle:10,1')->name('dangnhap');

    Route::post('/xacnhanotp', [XacThucController::class, 'xacNhanOtp'])->middleware('throttle:10,1')->name('dangky.xacnhanotp');
    Route::post('/guilaiotp', [XacThucController::class, 'guiLaiOtp'])->middleware('throttle:5,1')->name('dangky.guilaiotp');

    Route::get('/dangky', fn () => redirect('/')->with('mocuaso', 'dangky'));
});

//Gõ /dangnhap trên thanh địa chỉ, hoặc bị đẩy tới từ trang cần đăng nhập (giỏ hàng...):
//về trang chủ và mở cửa sổ đăng nhập
Route::get('/dangnhap', fn () => redirect('/')->with('mocuaso', 'dangnhap'))->name('login');

Route::post('/dangxuat', [XacThucController::class, 'dangXuat'])->middleware('auth')->name('dangxuat');

//Khách đăng ký làm nhà cung cấp 
    Route::middleware('auth')->group(function () {
    Route::get('/dangkynhacungcap', [DangKyNhaCungCapController::class, 'mo'])->name('nhacungcap.mo');
    Route::post('/dangkynhacungcap', [DangKyNhaCungCapController::class, 'guiDon'])->name('nhacungcap.guidon');
});

//Xem sản phẩm 
Route::get('/sanpham', [DanhSachSanPhamController::class, 'hienDanhSach'])->name('sanpham.danhsach');
Route::get('/sanpham/{id}', [ChiTietSanPhamController::class, 'hienChiTiet'])->whereNumber('id')->name('sanpham.chitiet');
// Gợi ý thông minh 
Route::middleware(['auth'])->group(function () {
    Route::get('/goiythongminh', [GoiYSanPhamController::class, 'hienThi'])->name('goiy.thongminh');
});
// Khu vực quản trị viên 
    Route::middleware(['auth', 'vaitro:quantri'])->prefix('quantri')->group(function () {
    Route::get('/', [TongQuanController::class, 'tongQuan'])->name('quantri.tongquan');

    Route::get('/nhacungcap', [DuyetNhaCungCapController::class, 'danhSach'])->name('quantri.nhacungcap');
    Route::post('/nhacungcap/{nhacungcap}/kiemtra', [DuyetNhaCungCapController::class, 'capNhatKiemTra'])->name('quantri.nhacungcap.kiemtra');
    Route::post('/nhacungcap/{nhacungcap}/duyet', [DuyetNhaCungCapController::class, 'duyet'])->name('quantri.nhacungcap.duyet');
    Route::post('/nhacungcap/{nhacungcap}/tuchoi', [DuyetNhaCungCapController::class, 'tuChoi'])->name('quantri.nhacungcap.tuchoi');
    
    Route::get('/sanpham', [DuyetSanPhamController::class, 'danhSach'])->name('quantri.sanpham');
    Route::post('/sanpham/{sanpham}/kiemtra', [DuyetSanPhamController::class, 'capNhatKiemTra'])->name('quantri.sanpham.kiemtra');
    Route::post('/sanpham/{sanpham}/duyet', [DuyetSanPhamController::class, 'duyet'])->name('quantri.sanpham.duyet');
    Route::post('/sanpham/{sanpham}/tuchoi', [DuyetSanPhamController::class, 'tuChoi'])->name('quantri.sanpham.tuchoi');

    Route::get('/donhang', [QuanLyDonHangController::class, 'danhSach'])->name('quantri.donhang');
    Route::post('/donhang/{id}/hoantien', [QuanLyDonHangController::class, 'hoanTien'])->name('quantri.donhang.hoantien');
    Route::get('/taikhoan', [QuanLyTaiKhoanController::class, 'danhSach'])->name('quantri.taikhoan');
    Route::post('/taikhoan/{nguoidung}/trangthai', [QuanLyTaiKhoanController::class, 'doiTrangThai'])->name('quantri.taikhoan.trangthai');
});

//Khu vực nhà cung cấp 
    Route::middleware(['auth', 'nhacungcap'])->prefix('nhacungcap')->group(function () {
    Route::get('/', [BangDieuKhienController::class, 'tongQuan'])->name('nhacungcap.tongquan');
    Route::get('/doanhthu', [BangDieuKhienController::class, 'duLieuBieuDo'])->name('nhacungcap.doanhthu');
    Route::get('/doanhthu/chitiet', [BangDieuKhienController::class, 'chiTietDoanhThu'])->name('nhacungcap.doanhthu.chitiet');

    Route::get('/sanpham', [SanPhamController::class, 'danhSach'])->name('nhacungcap.sanpham');
    Route::get('/sanpham/them', [SanPhamController::class, 'them'])->name('nhacungcap.sanpham.them');
    Route::post('/sanpham', [SanPhamController::class, 'luu'])->name('nhacungcap.sanpham.luu');
    Route::get('/sanpham/{id}/sua', [SanPhamController::class, 'sua'])->name('nhacungcap.sanpham.sua');
    Route::put('/sanpham/{id}', [SanPhamController::class, 'capNhat'])->name('nhacungcap.sanpham.capnhat');
    Route::delete('/sanpham/{id}', [SanPhamController::class, 'xoa'])->name('nhacungcap.sanpham.xoa');

    Route::get('/donhang', [DonHangNCCController::class, 'danhSach'])->name('nhacungcap.donhang.danhsach');
    Route::post('/donhang/{id}/capnhatgiaohang', [DonHangNCCController::class, 'capNhatGiaoHang'])->name('nhacungcap.donhang.capnhatgiaohang');
    Route::post('/donhang/{id}/xacnhanthutien', [DonHangNCCController::class, 'xacNhanThuTien'])->name('nhacungcap.donhang.xacnhanthutien');
    Route::post('/donhang/{id}/xacnhanhoantien', [DonHangNCCController::class, 'xacNhanHoanTien'])->name('nhacungcap.donhang.xacnhanhoantien');
});

//Giỏ hàng 
    Route::middleware('auth')->prefix('giohang')->name('giohang.')->group(function () {
    Route::get('/', [GioHangController::class, 'xem'])->name('xem');
    Route::post('/them/{id}', [GioHangController::class, 'them'])->name('them');
    Route::patch('/{id}', [GioHangController::class, 'capNhat'])->name('capnhat');
    Route::delete('/{id}', [GioHangController::class, 'xoa'])->name('xoa');
});

//tìm kiếm ai
Route::get('/timkiemai', function () {
    return view('timkiemai');
})->name('ai.trang');
Route::post('/ai/guitinnhan', [TimKiemAIController::class, 'guiTinNhan'])->name('ai.guiTinNhan');
// Gợi ý từ khóa tìm kiếm
Route::get('/ai/goiytimkiem', [TimKiemAIController::class, 'goiYTimKiem'])->name('ai.goiYTimKiem');
// Thanh toán
Route::middleware('auth')->group(function () {
    Route::get('/thanhtoan', [ThanhToanController::class, 'hienThi'])->name('thanhtoan.hienthi');
    Route::post('/thanhtoan/tinhphi', [ThanhToanController::class, 'tinhPhi'])->name('thanhtoan.tinhphi');
    Route::post('/thanhtoan/dathang', [ThanhToanController::class, 'datHang'])->name('thanhtoan.dathang');
    Route::get('/thanhtoan/vnpay/ketqua', [ThanhToanController::class, 'ketQuaVNPay'])->name('thanhtoan.vnpay.ketqua');
    
    Route::get('/donhang', [DonHangController::class, 'lichSu'])->name('donhang.lichsu');
    Route::get('/donhang/{id}', [DonHangController::class, 'chiTiet'])->name('donhang.chitiet');
    Route::post('/donhang/{id}/huy', [DonHangController::class, 'huyDonHang'])->name('donhang.huy');
    Route::post('/donhang/{id}/xacnhannhanhang', [DonHangController::class, 'xacNhanNhanHang'])->name('donhang.xacnhannhanhang');
});