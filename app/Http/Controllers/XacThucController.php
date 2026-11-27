<?php

namespace App\Http\Controllers;

use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class XacThucController extends Controller
{
    // Quay lại trang trước, hiện thông báo và mở lại đúng cửa sổ
    private function baoLoi(Request $yeucau, string $cuaso, string $loai, string $tieude, string $noidung)
    {
        return back()
            ->withInput($yeucau->only('taikhoan'))
            ->with('thongbao', ['loai' => $loai, 'tieude' => $tieude, 'noidung' => $noidung])
            ->with('mocuaso', $cuaso);
    }

    // Gửi mã OTP 6 số qua PHPMailer
    private function guiOtpEmail(string $email, string $hoten, string $otp): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = config('mail.mailers.smtp.host', env('MAIL_HOST', 'smtp.gmail.com'));
            $mail->SMTPAuth   = true;
            $mail->Username   = config('mail.mailers.smtp.username', env('MAIL_USERNAME'));
            $mail->Password   = config('mail.mailers.smtp.password', env('MAIL_PASSWORD'));
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int) config('mail.mailers.smtp.port', env('MAIL_PORT', 587));
            $mail->CharSet    = 'UTF-8';

            $fromAddress = config('mail.from.address', env('MAIL_FROM_ADDRESS', $mail->Username));
            $fromName    = config('mail.from.name', env('MAIL_FROM_NAME', 'AquaMarket'));

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($email, $hoten);

            $mail->isHTML(true);
            $mail->Subject = 'Mã OTP xác nhận đăng ký - ' . $fromName;
            $mail->Body    = '<p>Xin chào <b>' . e($hoten) . '</b>,</p>'
                           . '<p>Mã OTP xác nhận email của bạn là:</p>'
                           . '<p style="font-size:24px;font-weight:bold;letter-spacing:4px;color:#0d6efd;">' . e($otp) . '</p>'
                           . '<p>Mã có hiệu lực trong <b>5 phút</b>. Vui lòng không chia sẻ mã này cho người khác.</p>';

            return $mail->send();
        } catch (\Throwable $e) {
            Log::error('Lỗi gửi OTP PHPMailer: ' . $e->getMessage());
            return false;
        }
    }

    // ĐĂNG KÝ
    public function dangKy(Request $yeucau)
    {
        $taikhoan = trim($yeucau->input('taikhoan', ''));
        $matkhau  = $yeucau->input('matkhau', '');
        $nhaplai  = $yeucau->input('nhaplaimatkhau', '');
        $email    = null;
        $sdt      = null;

        // Tài khoản trống
        if ($taikhoan === '') {
            return back()->withErrors([
                'taikhoan' => 'Vui lòng nhập email hoặc số điện thoại!',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        // Phân loại email hoặc số điện thoại
        if (filter_var($taikhoan, FILTER_VALIDATE_EMAIL)) {
            $email = $taikhoan;
        } elseif (preg_match('/^0[0-9]{9,10}$/', $taikhoan)) {
            $sdt = $taikhoan;
        } else {
            return back()->withErrors([
                'taikhoan' => 'Vui lòng nhập email hoặc số điện thoại hợp lệ.',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        // Mật khẩu trống
        if ($matkhau === '') {
            return back()->withErrors([
                'matkhau' => 'Vui lòng nhập mật khẩu!',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        // Kiểm tra độ mạnh mật khẩu
        if (!preg_match('/^(?=.*[A-Z])(?=.*[^a-zA-Z0-9]).{6,}$/', $matkhau)) {
            return back()->withErrors([
                'matkhau' => 'Mật khẩu phải từ 6 ký tự, gồm ít nhất 1 chữ hoa và 1 ký tự đặc biệt!',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        // Kiểm tra nhập lại mật khẩu
        if ($matkhau !== $nhaplai) {
            return back()->withErrors([
                'nhaplaimatkhau' => 'Mật khẩu nhập lại không khớp!',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        // Kiểm tra tài khoản đã tồn tại
        $datontai = $email
            ? NguoiDung::where('email', $email)->exists()
            : NguoiDung::where('sodienthoai', $sdt)->exists();

        if ($datontai) {
            return back()->withErrors([
                'taikhoan' => 'Email hoặc số điện thoại đã được đăng ký.',
            ])->withInput()->with('mocuaso', 'dangky');
        }

        $hoten = $email
            ? explode('@', $email)[0]
            : 'Khách hàng ' . substr($sdt, -4);

        // Đăng ký bằng email: gửi OTP
        if ($email) {
            $otp = (string) random_int(100000, 999999);

            $yeucau->session()->put('otp_dangky', [
                'hoten'       => $hoten,
                'email'       => $email,
                'matkhau_bam' => Hash::make($matkhau),
                'otp'         => $otp,
                'het_han'     => now()->addMinutes(5)->timestamp,
            ]);

            if (!$this->guiOtpEmail($email, $hoten, $otp)) {
                $yeucau->session()->forget('otp_dangky');

                return $this->baoLoi(
                    $yeucau,
                    'dangky',
                    'loi',
                    'Gửi OTP thất bại!',
                    'Không thể gửi email xác nhận. Vui lòng thử lại sau.'
                );
            }

            return back()
                ->withInput(['taikhoan' => $email])
                ->with('thongbao', [
                    'loai'    => 'thongtin',
                    'tieude'  => 'Đã gửi mã OTP!',
                    'noidung' => 'Mã OTP 6 số đã được gửi tới ' . $email . ' (hiệu lực 5 phút).',
                ])
                ->with('mocuaso', 'otp');
        }

        // Đăng ký bằng số điện thoại
        NguoiDung::create([
            'hoten'       => $hoten,
            'email'       => null,
            'sodienthoai' => $sdt,
            'matkhau'     => Hash::make($matkhau),
            'vaitro'      => 'khachhang',
            'trangthai'   => 'hoatdong',
        ]);

        return redirect('/')
            ->withInput(['taikhoan' => $taikhoan])
            ->with('thongbao', [
                'loai'    => 'thanhcong',
                'tieude'  => 'Đăng ký thành công!',
                'noidung' => 'Bạn có thể đăng nhập ngay.',
            ])
            ->with('mocuaso', 'dangnhap');
    }


    // XÁC NHẬN MÃ OTP ĐĂNG KÝ
    public function xacNhanOtp(Request $yeucau)
    {
        $maOtpNhap = trim($yeucau->input('otp', ''));
        $duLieuOtp = $yeucau->session()->get('otp_dangky');

        if (! $duLieuOtp) {
            return $this->baoLoi(
                $yeucau,
                'dangky',
                'canhbao',
                'Hết phiên OTP!',
                'Phiên xác nhận đã hết hoặc không tồn tại. Vui lòng đăng ký lại.'
            );
        }

        if (now()->timestamp > (int) $duLieuOtp['het_han']) {
            $yeucau->session()->forget('otp_dangky');
            return $this->baoLoi(
                $yeucau,
                'dangky',
                'canhbao',
                'OTP hết hạn!',
                'Mã OTP đã quá 5 phút. Vui lòng đăng ký lại để nhận mã mới.'
            );
        }

        if (! preg_match('/^[0-9]{6}$/', $maOtpNhap) || ! hash_equals($duLieuOtp['otp'], $maOtpNhap)) {
            return $this->baoLoi(
                $yeucau,
                'otp',
                'loi',
                'Sai mã OTP!',
                'Mã OTP 6 số không chính xác. Vui lòng kiểm tra lại.'
            );
        }

        // Kiểm tra lại lần cuối tránh trường hợp email vừa được tạo ở phiên khác
        if (NguoiDung::where('email', $duLieuOtp['email'])->exists()) {
            $yeucau->session()->forget('otp_dangky');
            return $this->baoLoi(
                $yeucau,
                'dangky',
                'loi',
                'Đăng ký thất bại!',
                'Email này đã được đăng ký.'
            );
        }

        NguoiDung::create([
            'hoten'       => $duLieuOtp['hoten'],
            'email'       => $duLieuOtp['email'],
            'sodienthoai' => null,
            'matkhau'     => $duLieuOtp['matkhau_bam'],
            'vaitro'      => 'khachhang',
            'trangthai'   => 'hoatdong',
        ]);

        $emailDaXacNhan = $duLieuOtp['email'];
        $yeucau->session()->forget('otp_dangky');

        return redirect('/')
            ->withInput(['taikhoan' => $emailDaXacNhan])
            ->with('thongbao', [
                'loai'    => 'thanhcong',
                'tieude'  => 'Xác nhận email thành công!',
                'noidung' => 'Tài khoản đã được kích hoạt. Bạn có thể đăng nhập ngay.',
            ])
            ->with('mocuaso', 'dangnhap');
    }

    public function guiLaiOtp(Request $yeucau)
    {
        $duLieuOtp = session('otp_dangky');

        // Kiểm tra có thông tin đăng ký đang chờ xác nhận không
        if (! $duLieuOtp || empty($duLieuOtp['email'])) {
            return redirect('/')->with('thongbao', [
                'loai' => 'thatbai',
                'tieude' => 'Không thể gửi mã',
                'noidung' => 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại.',
            ])->with('mocuaso', 'dangky');
        }

        // Tạo mã OTP mới
        $maOtp = (string) random_int(100000, 999999);

        // Gửi mã mới đến Gmail
        $guiThanhCong = $this->guiOtpEmail(
            $duLieuOtp['email'],
            $duLieuOtp['hoten'],
            $maOtp
        );

        if (! $guiThanhCong) {
            return back()->with('thongbao', [
                'loai' => 'thatbai',
                'tieude' => 'Gửi mã thất bại',
                'noidung' => 'Không thể gửi email. Vui lòng thử lại.',
            ])->with('mocuaso', 'otp');
        }

        // Cập nhật mã OTP và thời hạn mới
        $duLieuOtp['otp'] = $maOtp;
        $duLieuOtp['het_han'] = now()->addMinutes(5)->timestamp;

        session(['otp_dangky' => $duLieuOtp]);

        return back()->with('thongbao', [
            'loai' => 'thanhcong',
            'tieude' => 'Đã gửi mã OTP',
            'noidung' => 'Mã xác nhận mới đã được gửi đến email của bạn.',
        ])->with('mocuaso', 'otp');
    }

    // ĐĂNG NHẬP
    public function dangNhap(Request $yeucau)
    {
        $taikhoan = trim($yeucau->input('taikhoan', ''));
        $matkhau  = $yeucau->input('matkhau', '');

        if ($taikhoan === '' || $matkhau === '') {
            return $this->baoLoi(
                $yeucau,
                'dangnhap',
                'canhbao',
                'Thông tin trống!',
                'Vui lòng nhập đầy đủ email hoặc số điện thoại và mật khẩu.'
            );
        }

        $nguoidung = NguoiDung::where('email', $taikhoan)->orWhere('sodienthoai', $taikhoan)->first();

        if (! $nguoidung || ! Hash::check($matkhau, $nguoidung->matkhau)) {
            return $this->baoLoi($yeucau, 'dangnhap', 'loi', 'Đăng nhập thất bại!', 'Tên đăng nhập hoặc mật khẩu không đúng.');
        }

        if ($nguoidung->trangthai === 'khoa') {
            return $this->baoLoi(
                $yeucau,
                'dangnhap',
                'canhbao',
                'Tài khoản bị khóa!',
                'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'
            );
        }

        Auth::login($nguoidung);
        $yeucau->session()->regenerate();

        if ($nguoidung->vaitro === 'quantri') {
            return redirect('/quantri/nhacungcap')->with('thongbao', [
                'loai'    => 'thanhcong',
                'tieude'  => 'Đăng nhập thành công!',
                'noidung' => 'Chào mừng quản trị viên ' . $nguoidung->hoten,
            ]);
        }

        return redirect()->intended('/')->with('thongbao', [
            'loai'    => 'thanhcong',
            'tieude'  => 'Đăng nhập thành công!',
            'noidung' => 'Chào mừng bạn quay lại AquaMarket!',
        ]);
    }

    // ĐĂNG XUẤT
    public function dangXuat(Request $yeucau)
    {
        Auth::logout();
        $yeucau->session()->invalidate();
        $yeucau->session()->regenerateToken();

        return redirect('/')->with('thongbao', [
            'loai'    => 'thongtin',
            'tieude'  => 'Đã đăng xuất',
            'noidung' => 'Hẹn gặp lại bạn!',
        ]);
    }
}