
@extends('bocuc.khung')

@section('tieude', 'Gợi ý thông minh - AquaMarket')

@section('noidung')
<link rel="stylesheet" href="{{ asset('css/goiy.css') }}">

<div class="container goiytrang">

    <div class="goiyheader">
        <h2>
            <i class="fas fa-fish me-2"></i>
            Gợi ý cá cảnh thông minh
        </h2>
        <p>
            Khám phá những loài cá phù hợp với sở thích và nhu cầu của bạn.
            Hệ thống phân tích sở thích, lịch sử xem, tìm kiếm và mua hàng
            để đưa ra gợi ý.
        </p>
    </div>

    {{-- Nhập nhu cầu hiện tại --}}
    <form action="{{ route('goiy.thongminh') }}" method="GET" class="formnhucau">
        <label for="nhucau">
            Bạn đang có nhu cầu nuôi cá như thế nào?
        </label>

        <textarea
            name="nhucau"
            id="nhucau"
            rows="3"
            placeholder="Ví dụ: Tôi muốn nuôi cá dễ chăm sóc, phù hợp với hồ nhỏ..."
        >{{ $nhuCauHienTai ?? '' }}</textarea>

        <button type="submit">
            Phân tích nhu cầu
        </button>
    </form>

    {{-- Danh sách gợi ý theo nhu cầu --}}
    @if ($danhSachGoiY->isEmpty())

        @if ($khongPhuHopNuoiChung)
            <div class="khongcogoiy">
                <i class="fas fa-exclamation-circle fa-2x mb-3"></i>
                <h5>Không tìm thấy loài cá phù hợp để nuôi chung</h5>
                <p class="mb-0">
                    Theo dữ liệu chăm sóc cá cảnh, các loài cá bạn lựa chọn
                    chưa có thông tin xác nhận khả năng nuôi chung an toàn.
                    Vì vậy, AquaMarket chưa đề xuất các loài cá này để nuôi chung
                    nhằm hạn chế nguy cơ xung đột và gây thương tích cho cá.
                </p>
            </div>

        @elseif ($danhSachCaNhanHoa->isEmpty())
            <div class="khongcogoiy">
                <i class="fas fa-fish fa-3x mb-3"></i>
                <h5>Chưa có gợi ý phù hợp</h5>
                <p class="mb-0">
                    Hiện chưa có loài cá phù hợp hoặc sản phẩm đang bán.
                    Bạn có thể khám phá thêm sản phẩm để hệ thống hiểu nhu cầu của mình.
                </p>
            </div>

        @else
            <div class="khongcogoiy">
                <p class="mb-0">
                    Chưa tìm thấy loài cá phù hợp với nhu cầu hiện tại.
                    Bạn có thể tham khảo danh sách cá nhân hóa bên dưới.
                </p>
            </div>
        @endif

    @else

        <h4 class="goiytieude">
            <i class="fas fa-lightbulb me-2"></i>
            Gợi ý theo nhu cầu của bạn
        </h4>

        {{-- Thẻ loài cá theo nhu cầu --}}
        <div class="row g-4">

            @foreach ($danhSachGoiY as $viTri => $loaiCa)

                @php
                    $sanPhamDaiDien = $loaiCa['sanpham']->first();
                    $anhDaiDien = $sanPhamDaiDien
                        ? $sanPhamDaiDien->hinhanh->first()
                        : null;
                @endphp

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="loaicaca {{ $viTri === 0 ? 'active' : '' }}"
                         data-loai-ca="{{ $loaiCa['id_loaica'] }}">

                        <div class="anhloaica">
                            @if ($anhDaiDien)
                                <img src="{{ asset($anhDaiDien->duongdan) }}"
                                     alt="{{ $loaiCa['tenloaica'] }}">
                            @else
                                <i class="fas fa-fish fa-3x"></i>
                            @endif
                        </div>

                        <div class="noidungloaica">
                            <h5>{{ $loaiCa['tenloaica'] }}</h5>

                            <div class="tenkhoahoc">
                                {{ $loaiCa['tenkhoahoc'] }}
                            </div>

                            <ul class="lydogoiy">
                                <li>
                                    <strong>Điểm phù hợp:</strong>
                                    {{ number_format($loaiCa['diem'], 1) }}/100
                                </li>
                                <li>
                                    <strong>Độ khó chăm sóc:</strong>
                                    {{ $loaiCa['thongtin']['dokhonuoi'] }}
                                </li>
                                <li>
                                    <strong>Kích thước trưởng thành:</strong>
                                    {{ $loaiCa['thongtin']['kichthuoctruongthanh'] }}
                                </li>
                                <li>
                                    <strong>Môi trường sống:</strong>
                                    {{ $loaiCa['thongtin']['moitruongsong'] }}
                                </li>
                                <li>
                                    <strong>Nhiệt độ:</strong>
                                    {{ $loaiCa['thongtin']['nhietdo'] }}
                                </li>
                                <li>
                                    <strong>Độ pH:</strong>
                                    {{ $loaiCa['thongtin']['ph'] }}
                                </li>
                                <li>
                                    <strong>Khả năng nuôi chung:</strong>
                                    {{ $loaiCa['thongtin']['khanangnuoichung'] }}
                                </li>
                            </ul>

                            <button type="button"
                                    class="nutchonloai"
                                    onclick="chonLoaiCa(this)">
                                Xem sản phẩm
                            </button>
                        </div>
                    </div>
                </div>

            @endforeach

        </div>

        {{-- Sản phẩm theo nhu cầu --}}
        <h4 class="goiytieude" id="tieuDeSanPham">
            <i class="fas fa-shopping-bag me-2"></i>
            Sản phẩm thuộc loài cá được chọn
        </h4>

        @foreach ($danhSachGoiY as $viTri => $loaiCa)

            <div class="nhomsanpham {{ $viTri === 0 ? 'active' : '' }}"
                 id="sanpham-loai-{{ $loaiCa['id_loaica'] }}">

                <div class="motaloai">
                    Các sản phẩm thuộc dòng
                    <strong>{{ $loaiCa['tenloaica'] }}</strong>
                </div>

                <div class="row g-4">

                    @foreach ($loaiCa['sanpham'] as $sanPham)

                        @php
                            $anhSanPham = $sanPham->hinhanh->first();
                        @endphp

                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="sanphamgoiy">

                                <div class="anhsanpham">
                                    @if ($anhSanPham)
                                        <img src="{{ asset($anhSanPham->duongdan) }}"
                                             alt="{{ $sanPham->tensanpham }}">
                                    @else
                                        <i class="fas fa-fish fa-3x"></i>
                                    @endif
                                </div>

                                <div class="noidungsanpham">
                                    <h6>{{ $sanPham->tensanpham }}</h6>

                                    <div class="giagoiy">
                                        {{ number_format($sanPham->gia, 0, ',', '.') }}đ
                                    </div>

                                    <div class="cuahanggoiy">
                                        <i class="fas fa-store me-1"></i>
                                        {{ $sanPham->nhacungcap->tencuahang ?? 'Nhà cung cấp' }}
                                    </div>

                                    <a href="{{ route('sanpham.chitiet', $sanPham->id_sanpham) }}"
                                       class="nutxemsanpham">
                                        Xem chi tiết
                                    </a>
                                </div>

                            </div>
                        </div>

                    @endforeach

                </div>
            </div>

        @endforeach

    @endif

    {{-- Danh sách cá nhân hóa --}}
    @if ($danhSachCaNhanHoa->isNotEmpty())

        <h4 class="goiytieude">
            <i class="fas fa-user-check me-2"></i>
            Đề xuất dựa trên sở thích,
            lịch sử xem, tìm kiếm và mua hàng của bạn.
        </h4>

        {{-- Thẻ loài cá cá nhân hóa --}}
        <div class="row g-4">

            @foreach ($danhSachCaNhanHoa as $viTri => $loaiCa)

                @php
                    $sanPhamDaiDien = $loaiCa['sanpham']->first();
                    $anhDaiDien = $sanPhamDaiDien
                        ? $sanPhamDaiDien->hinhanh->first()
                        : null;
                @endphp

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="loaicaca loaicaca-canhan {{ $viTri === 0 ? 'active' : '' }}"
                         data-loai-ca="{{ $loaiCa['id_loaica'] }}">

                        <div class="anhloaica">
                            @if ($anhDaiDien)
                                <img src="{{ asset($anhDaiDien->duongdan) }}"
                                     alt="{{ $loaiCa['tenloaica'] }}">
                            @else
                                <i class="fas fa-fish fa-3x"></i>
                            @endif
                        </div>

                        <div class="noidungloaica">
                            <h5>{{ $loaiCa['tenloaica'] }}</h5>

                            <div class="tenkhoahoc">
                                {{ $loaiCa['tenkhoahoc'] }}
                            </div>

                            <ul class="lydogoiy">
                                <li>
                                    <strong>Điểm phù hợp:</strong>
                                    {{ number_format($loaiCa['diem'], 1) }}/100
                                </li>
                                <li>
                                    <strong>Độ khó chăm sóc:</strong>
                                    {{ $loaiCa['thongtin']['dokhonuoi'] }}
                                </li>
                                <li>
                                    <strong>Kích thước trưởng thành:</strong>
                                    {{ $loaiCa['thongtin']['kichthuoctruongthanh'] }}
                                </li>
                                <li>
                                    <strong>Môi trường sống:</strong>
                                    {{ $loaiCa['thongtin']['moitruongsong'] }}
                                </li>
                                <li>
                                    <strong>Nhiệt độ:</strong>
                                    {{ $loaiCa['thongtin']['nhietdo'] }}
                                </li>
                                <li>
                                    <strong>Độ pH:</strong>
                                    {{ $loaiCa['thongtin']['ph'] }}
                                </li>
                                <li>
                                    <strong>Khả năng nuôi chung:</strong>
                                    {{ $loaiCa['thongtin']['khanangnuoichung'] }}
                                </li>
                            </ul>

                            <button type="button"
                                    class="nutchonloai"
                                    onclick="chonLoaiCaCaNhan(this)">
                                Xem sản phẩm
                            </button>
                        </div>
                    </div>
                </div>

            @endforeach

        </div>

        {{-- Sản phẩm cá nhân hóa --}}
        <h4 class="goiytieude" id="tieuDeSanPhamCaNhan">
            <i class="fas fa-shopping-bag me-2"></i>
            Sản phẩm thuộc loài cá cá nhân hóa được chọn
        </h4>

        @foreach ($danhSachCaNhanHoa as $viTri => $loaiCa)

            <div class="nhomsanpham nhomsanpham-canhan {{ $viTri === 0 ? 'active' : '' }}"
                 id="canhan-sanpham-loai-{{ $loaiCa['id_loaica'] }}">

                <div class="motaloai">
                    Các sản phẩm thuộc dòng
                    <strong>{{ $loaiCa['tenloaica'] }}</strong>
                </div>

                <div class="row g-4">

                    @foreach ($loaiCa['sanpham'] as $sanPham)

                        @php
                            $anhSanPham = $sanPham->hinhanh->first();
                        @endphp

                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="sanphamgoiy">

                                <div class="anhsanpham">
                                    @if ($anhSanPham)
                                        <img src="{{ asset($anhSanPham->duongdan) }}"
                                             alt="{{ $sanPham->tensanpham }}">
                                    @else
                                        <i class="fas fa-fish fa-3x"></i>
                                    @endif
                                </div>

                                <div class="noidungsanpham">
                                    <h6>{{ $sanPham->tensanpham }}</h6>

                                    <div class="giagoiy">
                                        {{ number_format($sanPham->gia, 0, ',', '.') }}đ
                                    </div>

                                    <div class="cuahanggoiy">
                                        <i class="fas fa-store me-1"></i>
                                        {{ $sanPham->nhacungcap->tencuahang ?? 'Nhà cung cấp' }}
                                    </div>

                                    <a href="{{ route('sanpham.chitiet', $sanPham->id_sanpham) }}"
                                       class="nutxemsanpham">
                                        Xem chi tiết
                                    </a>
                                </div>

                            </div>
                        </div>

                    @endforeach

                </div>
            </div>

        @endforeach

    @endif

</div>

<script>
    // Chọn loài cá trong danh sách theo nhu cầu
    function chonLoaiCa(nut) {
        var card = nut.closest('.loaicaca:not(.loaicaca-canhan)');
        var idLoaiCa = card.dataset.loaiCa;

        // Chỉ bỏ chọn trong danh sách nhu cầu
        document.querySelectorAll('.loaicaca:not(.loaicaca-canhan)').forEach(function (item) {
            item.classList.remove('active');
        });

        document.querySelectorAll('.nhomsanpham:not(.nhomsanpham-canhan)').forEach(function (item) {
            item.classList.remove('active');
        });

        card.classList.add('active');

        var nhomSanPham = document.getElementById('sanpham-loai-' + idLoaiCa);

        if (nhomSanPham) {
            nhomSanPham.classList.add('active');
        }

        document.getElementById('tieuDeSanPham').scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    // Chọn loài cá trong danh sách cá nhân hóa
    function chonLoaiCaCaNhan(nut) {
        var card = nut.closest('.loaicaca-canhan');
        var idLoaiCa = card.dataset.loaiCa;

        // Chỉ bỏ chọn trong danh sách cá nhân hóa
        document.querySelectorAll('.loaicaca-canhan').forEach(function (item) {
            item.classList.remove('active');
        });

        document.querySelectorAll('.nhomsanpham-canhan').forEach(function (item) {
            item.classList.remove('active');
        });

        card.classList.add('active');

        var nhomSanPham = document.getElementById(
            'canhan-sanpham-loai-' + idLoaiCa
        );

        if (nhomSanPham) {
            nhomSanPham.classList.add('active');
        }

        document.getElementById('tieuDeSanPhamCaNhan').scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
</script>
@endsection
