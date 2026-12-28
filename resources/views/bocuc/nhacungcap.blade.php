<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieude', 'Kênh người bán - AquaMarket')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/chung.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bangdieukhien.css') }}">
    <link rel="stylesheet" href="{{ asset('css/quanlydonhangncc.css') }}">
    <link rel="stylesheet" href="{{ asset('css/xacnhandangxuat.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="khungbangdieukhien">

    <aside class="thanhben">
        <a href="/" class="thuonghieu d-block mb-4">Aqua<span>Market</span></a>

        @include('phanmenu.menunhacungcap')

        <div class="chancuathanhben">
            <a href="/">← Về trang mua hàng</a>
            <form method="POST" action="{{ route('dangxuat') }}" class="m-0">
                @csrf
                <button type="button" class="nutchu"
                    onclick="moXacNhanDangXuat()">
                    Đăng xuất
                </button>
            </form>
        </div>
    </aside>

    <section class="noidungchinh">
        <div class="dautrangbang">
            <h1>@yield('tieudetrang')</h1>
            <span>{{ Auth::user()->nhacungcap->tencuahang }}</span>
        </div>

        @yield('noidung')
    </section>

</div>

@include('xacthuc.thongbao')

<script>
    // Thông báo tự mờ dần rồi biến mất
    document.querySelectorAll('.thongbaonoi').forEach(function (o) {
        setTimeout(function () {
            o.style.opacity = '0';
            setTimeout(function () { o.remove(); }, 400);
        }, 5000);
    });
</script>
@include('xacthuc.xacnhandangxuat')
</body>
</html>