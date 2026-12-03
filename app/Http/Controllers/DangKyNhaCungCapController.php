<?php

namespace App\Http\Controllers;

use App\Models\NhaCungCap;
use App\Models\KiemTraHoSo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class DangKyNhaCungCapController extends Controller
{
        // Gõ thẳng /dang-ky-nguoi-ban thì về trang chủ và mở cửa sổ đăng ký bán hàng
    public function mo()
    {
        return redirect('/')->with('mocuaso', 'nhacungcap');
    }

    // Xử lý gửi đơn đăng ký
    public function guiDon(Request $yeucau)
    {
        $nguoidung = Auth::user();

        // Chỉ khách hàng mới được đăng ký
        if (!$nguoidung || $nguoidung->vaitro !== 'khachhang') {
            return redirect('/')->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Không thể đăng ký',
                'noidung' => 'Tài khoản quản trị không thể đăng ký bán hàng.',
            ]);
        }

        $hoso = NhaCungCap::where(
            'id_nguoidung',
            $nguoidung->id_nguoidung
        )->first();

        // Đang chờ duyệt
        if ($hoso && $hoso->trangthaiduyet === 'choduyet') {
            return redirect('/')->with('thongbao', [
                'loai' => 'thongtin',
                'tieude' => 'Đơn đang chờ duyệt',
                'noidung' => 'Bạn đã gửi đơn trước đó, vui lòng chờ quản trị viên duyệt.',
            ]);
        }

        // Đã được duyệt
        if ($hoso && $hoso->trangthaiduyet === 'daduyet') {
            return redirect('/')->with('thongbao', [
                'loai' => 'thongtin',
                'tieude' => 'Đã là người bán',
                'noidung' => 'Cửa hàng của bạn đã được duyệt rồi.',
            ]);
        }

        // Kiểm tra dữ liệu nhập vào
        $kiemtra = Validator::make($yeucau->all(), [
            'tencuahang' => 'required|string|max:150',
            'diachi' => 'required|string|max:255',
            'sodienthoai' => ['required', 'regex:/^0[0-9]{9,10}$/'],
            'masothue' => 'nullable|string|max:20',
            'mota' => 'nullable|string|max:2000',

            // Tọa độ cửa hàng
            'vido' => 'nullable|numeric|between:-90,90',
            'kinhdo' => 'nullable|numeric|between:-180,180',

            // Ảnh cửa hàng: tối đa 2 MB mỗi ảnh
            'anhmatien' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'anhkhonggian' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute không hợp lệ.',
            'max' => ':attribute quá dài (tối đa :max ký tự).',
            'regex' => 'Số điện thoại cửa hàng không hợp lệ (bắt đầu bằng 0, gồm 10 hoặc 11 số).',

            'anhmatien.image' => 'Ảnh mặt tiền phải là hình ảnh hợp lệ.',
            'anhmatien.mimes' => 'Ảnh mặt tiền chỉ được dùng JPG, JPEG, PNG hoặc WEBP.',
            'anhmatien.max' => 'Ảnh mặt tiền không được vượt quá 2 MB.',

            'anhkhonggian.image' => 'Ảnh không gian phải là hình ảnh hợp lệ.',
            'anhkhonggian.mimes' => 'Ảnh không gian chỉ được dùng JPG, JPEG, PNG hoặc WEBP.',
            'anhkhonggian.max' => 'Ảnh không gian không được vượt quá 2 MB.',

            'vido.numeric' => 'Vĩ độ phải là một số hợp lệ.',
            'vido.between' => 'Vĩ độ phải nằm trong khoảng từ -90 đến 90.',
            'kinhdo.numeric' => 'Kinh độ phải là một số hợp lệ.',
            'kinhdo.between' => 'Kinh độ phải nằm trong khoảng từ -180 đến 180.',
        ], [
            'tencuahang' => 'Tên cửa hàng',
            'diachi' => 'Địa chỉ',
            'sodienthoai' => 'Số điện thoại',
            'masothue' => 'Mã số thuế',
            'mota' => 'Mô tả',
            'vido' => 'Vĩ độ',
            'kinhdo' => 'Kinh độ',
        ]);

        if ($kiemtra->fails()) {
            return back()
                ->withErrors($kiemtra)
                ->withInput()
                ->with('mocuaso', 'nhacungcap');
        }

        // Lấy dữ liệu hợp lệ, không đưa file ảnh vào dữ liệu thông thường
        $dulieu = $kiemtra->safe()->except([
            'anhmatien',
            'anhkhonggian',
        ]);

        // Lưu ảnh mặt tiền nếu người dùng có tải ảnh mới
        if ($yeucau->hasFile('anhmatien')) {
            $anh = $yeucau->file('anhmatien');
            $tenAnh = time() . '_' . uniqid() . '.' . $anh->extension();

            $anh->move(public_path('images/cuahang'), $tenAnh);

            $dulieu['anhmatien'] = 'images/cuahang/' . $tenAnh;
        }

        // Lưu ảnh không gian nếu người dùng có tải ảnh mới
        if ($yeucau->hasFile('anhkhonggian')) {
            $anh = $yeucau->file('anhkhonggian');
            $tenAnh = time() . '_' . uniqid() . '.' . $anh->extension();

            $anh->move(public_path('images/cuahang'), $tenAnh);

            $dulieu['anhkhonggian'] = 'images/cuahang/' . $tenAnh;
        }

        // Lưu hồ sơ nhà cung cấp
        $dulieu += [
            'trangthaiduyet' => 'choduyet',
            'lydotuchoi' => null,
            'id_quantri' => null,
            'ngayduyet' => null,
        ];

        $hoso = NhaCungCap::updateOrCreate(
            ['id_nguoidung' => $nguoidung->id_nguoidung],
            $dulieu
        );

        // Tạo hoặc đặt lại kết quả kiểm tra hồ sơ
        KiemTraHoSo::updateOrCreate(
            ['id_nhacungcap' => $hoso->id_nhacungcap],
            [
                'email' => 'chuakiemtra',
                'sodienthoai' => 'chuakiemtra',
                'diachi' => 'chuakiemtra',
                'hinhanh' => 'chuakiemtra',
                'noidung' => 'chuakiemtra',
            ]
        );

        // Gửi Gmail thông báo cho Admin
        try {
            $mail = new PHPMailer(true);

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = env('MAIL_USERNAME');
            $mail->Password = env('MAIL_PASSWORD');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';

            $mail->setFrom(env('MAIL_USERNAME'), 'AquaMarket');
            $mail->addAddress(env('MAIL_ADMIN'));

            $mail->isHTML(true);
            $mail->Subject = 'AquaMarket - Có hồ sơ đăng ký nhà cung cấp mới';

            $mail->Body = "
                <h2>Thông báo đăng ký nhà cung cấp</h2>
                <p>Có một hồ sơ đăng ký nhà cung cấp mới.</p>

                <h3>Thông tin người đăng ký</h3>
                <p>Email: " . e($nguoidung->email) . "</p>

                <h3>Thông tin cửa hàng</h3>
                <p>Tên cửa hàng: " . e($hoso->tencuahang) . "</p>
                <p>Địa chỉ: " . e($hoso->diachi) . "</p>
                <p>Số điện thoại: " . e($hoso->sodienthoai) . "</p>
                <p>Mã số thuế: " . e($hoso->masothue ?: 'Không cung cấp') . "</p>
                <p>Mô tả: " . nl2br(e($hoso->mota ?: 'Không có mô tả')) . "</p>

                <hr>
                <p>Vui lòng đăng nhập AquaMarket để xem và duyệt hồ sơ.</p>
                <p>Email này chỉ mang tính thông báo, không tự động duyệt hồ sơ.</p>
            ";

            $mail->send();

            return back()->with('thongbao', [
                'loai' => 'thanhcong',
                'tieude' => 'Đã gửi đơn đăng ký!',
                'noidung' => 'Hồ sơ đã được lưu và email thông báo đã gửi đến quản trị viên.',
            ]);

        } catch (Exception $e) {
            Log::error('Lỗi gửi Gmail nhà cung cấp: ' . $e->getMessage());

            return back()->with('thongbao', [
                'loai' => 'canhbao',
                'tieude' => 'Đã lưu hồ sơ nhưng chưa gửi được Gmail',
                'noidung' => 'Hồ sơ đã được lưu nhưng chưa gửi được email. Vui lòng kiểm tra cấu hình Gmail.',
            ]);
        }
    }
}