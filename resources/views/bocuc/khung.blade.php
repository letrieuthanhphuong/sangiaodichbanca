<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieude', 'AquaMarket - Sàn giao dịch cá cảnh')</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/chung.css') }}">
    <link rel="stylesheet" href="{{ asset('css/khung.css') }}">
    <link rel="stylesheet" href="{{ asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theca.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cuaso.css') }}">
    <link rel="stylesheet" href="{{ asset('css/timkiem.css') }}">
    <link rel="stylesheet" href="{{ asset('css/timkiemai.css') }}">
    <link rel="stylesheet" href="{{ asset('css/loc.css') }}">
    <link rel="stylesheet" href="{{ asset('css/giohang.css') }}">
    <link rel="stylesheet" href="{{ asset('css/chitiet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/thanhtoan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/donhang.css') }}">
    <link rel="stylesheet" href="{{ asset('css/xacnhandangxuat.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

    {{-- Thanh trên cùng --}}
    <div class="thanhtren">
        <div class="container d-flex justify-content-between align-items-center">
            <span>Hotline: 1900 xxxx</span>

            <div class="d-flex align-items-center" style="gap: 8px;">
                @auth
                    @if (Auth::user()->laQuanTri())
                        <a href="{{ route('quantri.tongquan') }}">Trang quản trị</a>
                    @elseif (Auth::user()->laNhaCungCap())
                        <a href="{{ route('nhacungcap.tongquan') }}">Kênh nhà cung cấp</a>
                    @elseif (Auth::user()->nhacungcap?->trangthaiduyet === 'choduyet')
                        <a href="#" onclick="moCuaSo('nhacungcap'); return false;">Đơn đăng ký đang chờ duyệt</a>
                    @else
                        <a href="#" onclick="moCuaSo('nhacungcap'); return false;">Đăng ký nhà cung cấp</a>
                    @endif

                    <span>|</span>
                    <span>Hỗ trợ</span>
                    <span>|</span>
                    <div class="quanlytaikhoan">
                    <button type="button" class="nuttaikhoan">
                        Chào, {{ Auth::user()->hoten }}
                        <i class="fas fa-chevron-down"></i>
                    </button>

                    <div class="menutaikhoan">
                        <a href="#">Thông tin cá nhân</a>
                        <a href="{{ route('donhang.lichsu') }}">Đơn hàng của tôi</a>
                        <a href="#">Đổi mật khẩu</a>

                        <form action="{{ route('dangxuat') }}" method="POST">
                            @csrf
                            <button type="button" class="nutchu"
                                onclick="moXacNhanDangXuat()">
                                Đăng xuất
                            </button>
                        </form>
                    </div>
                </div>
                @else
                    <span>Hỗ trợ</span>
                    <span>|</span>
                    <a href="#" onclick="moCuaSo('dangnhap'); return false;">Đăng nhập</a>
                    <span>|</span>
                    <a href="#" onclick="moCuaSo('dangky'); return false;">Đăng ký</a>
                @endauth
            </div>
        </div>
    </div>

    {{-- Đầu trang --}}
    <header class="dautrang">
        <div class="container d-flex align-items-center gap-4">
            <a href="/" class="thuonghieu">Aqua<span>Market</span></a>

            <form action="{{ route('sanpham.danhsach') }}" method="GET" class="formtimkiem">
                <input type="text" name="tukhoa" class="otimkiem"
                    value="{{ request('tukhoa') }}"
                    placeholder="Tìm cá Koi, Rồng, Betta..."
                    autocomplete="off">

                {{-- Giữ tọa độ khi tìm kiếm --}}
                <input type="hidden" name="vido">
                <input type="hidden" name="kinhdo">

                <button type="submit" class="nutcam">Tìm</button>
            </form>

            {{-- Lấy vị trí khách hàng --}}
            <div class="d-flex align-items-center gap-2 text-nowrap">
                <button type="button" class="nutvien" onclick="layViTriKhachHang()">
                    <i class="fas fa-location-dot"></i>
                    Vị trí của tôi
                </button>

                <small id="thongbao-vitri-khach" class="ghichuloc">
                    Chưa lấy vị trí
                </small>
            </div>

            @php
                $sodonggio = Auth::check()? \App\Models\GioHang::where('id_nguoidung', Auth::id())->count(): 0;
            @endphp

            <a href="{{ route('giohang.xem') }}" class="nutcam text-nowrap">
                Giỏ hàng ({{ $sodonggio }})
            </a>

        </div>
    </header>

    {{-- Nội dung riêng của từng trang --}}
    <main class="container pb-5">
        @yield('noidung')
    </main>

    @php
        $thongbao = session('thongbao');
    @endphp

    @if ($thongbao)
        {{-- Kiểm tra nếu $thongbao là mảng đúng chuẩn từ controller gửi sang --}}
        @if (is_array($thongbao))
            <div class="thongbaonoi {{ $thongbao['loai'] ?? 'thanhcong' }}" id="thongbaonoi">
                <strong>{{ $thongbao['tieude'] ?? 'Thông báo' }}</strong>
                <span>{{ $thongbao['noidung'] ?? '' }}</span>
            </div>
        @else
            {{-- Phòng hờ trường hợp có chỗ nào đó lỡ truyền chuỗi string đơn giản --}}
            <div class="thongbaonoi thanhcong" id="thongbaonoi">
                <strong>Thông báo</strong>
                <span>{{ $thongbao }}</span>
            </div>
        @endif
    @endif

    {{-- Chân trang --}}
    <footer class="chantrang">
        © 2026 AquaMarket - Sàn giao dịch cá cảnh trực tuyến
    </footer>

@guest
    @include('xacthuc.cuaso')
@endguest

@auth
    @if (! Auth::user()->laQuanTri() && ! Auth::user()->laNhaCungCap())
        @include('nhacungcap.cuasonhacungcap')
    @endif
@endauth

@include('xacthuc.thongbao')

{{-- Đưa dữ liệu session từ Laravel ra các thuộc tính data-* để JavaScript đọc an toàn --}}
<div id="laravel-data" 
     data-mocuaso="{{ session('mocuaso') }}" 
     style="display: none;">
</div>

{{-- Nút mở trang tìm kiếm AI --}}
<a href="{{ route('ai.trang') }}"
   class="nutai"
   title="Tìm kiếm cá cảnh bằng AI"
   aria-label="Tìm kiếm cá cảnh bằng AI">
    <i class="fa-solid fa-robot"></i>
</a>

{{-- Nút mở trang gợi ý thông minh --}}
<a href="{{ route('goiy.thongminh') }}"
   class="nutgoiy"
   title="Gợi ý cá cảnh thông minh"
   aria-label="Gợi ý cá cảnh thông minh">
    <i class="fas fa-wand-magic-sparkles"></i>
</a>

<script>
    // Mở một cửa sổ: 'dangnhap' hoặc 'dangky'
    function moCuaSo(ten) {
        var o = document.getElementById('cuaso-' + ten);
        if (!o) return;
        dongCuaSo();
        o.classList.add('mo');
    }

    function dongCuaSo() {
        document.querySelectorAll('.nencuaso').forEach(function (o) {
            o.classList.remove('mo');
        });
    }

    // Bấm con mắt để hiện hoặc ẩn mật khẩu
    function hienAnMatKhau(idtruong, bieutuong) {
        var truong = document.getElementById(idtruong);
        var dangAn = truong.type === 'password';
        truong.type = dangAn ? 'text' : 'password';
        bieutuong.classList.toggle('fa-eye', !dangAn);
        bieutuong.classList.toggle('fa-eye-slash', dangAn);
    }

    document.querySelectorAll('.thongbaonoi').forEach(function (thongbao) {
        setTimeout(function () {
            thongbao.style.opacity = '0';

            setTimeout(function () {
                thongbao.remove();
            }, 400);
        }, 2000);
    });

    document.addEventListener('DOMContentLoaded', function () {
        var duLieu = document.getElementById('laravel-data');

        if (!duLieu) return;

        var tenCuaSo = duLieu.dataset.mocuaso;

        if (tenCuaSo) {
            moCuaSo(tenCuaSo);
        }
    });

    // Lấy tọa độ vị trí khách hàng dùng chung toàn website
    function layViTriKhachHang() {
        const thongbao = document.getElementById('thongbao-vitri-khach');

        if (!navigator.geolocation) {
            if (thongbao) {
                thongbao.textContent = 'Trình duyệt không hỗ trợ lấy vị trí.';
            }
            return;
        }

        if (thongbao) {
            thongbao.textContent = 'Đang lấy vị trí...';
        }

        navigator.geolocation.getCurrentPosition(
            function (vitri) {
                const vido = vitri.coords.latitude;
                const kinhdo = vitri.coords.longitude;

                // Lưu tọa độ để sử dụng khi chuyển trang
                sessionStorage.setItem('vido_khachhang', vido);
                sessionStorage.setItem('kinhdo_khachhang', kinhdo);

                // Cập nhật tọa độ vào tất cả các form đang có
                document.querySelectorAll('[name="vido"]').forEach(function (o) {
                    o.value = vido;
                });

                document.querySelectorAll('[name="kinhdo"]').forEach(function (o) {
                    o.value = kinhdo;
                });

                if (thongbao) {
                    thongbao.textContent = 'Đã lấy vị trí thành công!';
                }

                // Gửi tọa độ lên Laravel, đồng thời giữ nguyên bộ lọc và trang hiện tại
                const url = new URL(window.location.href);

                url.searchParams.set('vido', vido);
                url.searchParams.set('kinhdo', kinhdo);

                window.location.href = url.toString();
            },
            function (loi) {
                if (!thongbao) return;

                if (loi.code === 1) {
                    thongbao.textContent = 'Bạn chưa cấp quyền truy cập vị trí.';
                } else if (loi.code === 2) {
                    thongbao.textContent = 'Không xác định được vị trí.';
                } else {
                    thongbao.textContent = 'Đã hết thời gian lấy vị trí.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    }

    // Khôi phục tọa độ khi chuyển sang trang khác
    document.addEventListener('DOMContentLoaded', function () {
        const vido = sessionStorage.getItem('vido_khachhang');
        const kinhdo = sessionStorage.getItem('kinhdo_khachhang');

        if (vido && kinhdo) {
            // Điền tọa độ vào các form có trường tương ứng
            document.querySelectorAll('[name="vido"]').forEach(function (o) {
                o.value = vido;
            });

            document.querySelectorAll('[name="kinhdo"]').forEach(function (o) {
                o.value = kinhdo;
            });

            const thongbao = document.getElementById('thongbao-vitri-khach');

            if (thongbao) {
                thongbao.textContent = 'Đã có vị trí của bạn';
            }
        }
    });
</script>
@include('xacthuc.xacnhandangxuat')
</body>

</html>