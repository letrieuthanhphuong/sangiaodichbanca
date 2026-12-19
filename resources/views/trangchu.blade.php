@extends('bocuc.khung')

@section('noidung')
    {{-- Banner trang chủ --}}
    <section class="bannertrangchu">
        <div class="row align-items-center">
            <div class="col-md-6">
                <span class="nhan">Sàn giao dịch cá cảnh số 1</span>
                <h1>Sàn mua bán <em>cá cảnh</em> &amp; sinh vật thủy sinh</h1>
                <p>Kết nối người nuôi và trại cá uy tín trên toàn quốc, giao hàng an toàn.</p>

                <a href="#canhmoi" class="nutcam">Mua ngay</a>

                {{-- Nút thứ hai thay đổi theo loại tài khoản --}}
                @guest
                    <a href="#" class="nutvien ms-2" onclick="moCuaSo('dangnhap'); return false;">Đăng ký nhà cung cấp</a>
                @else
                    @if (Auth::user()->laNhaCungCap())
                        <a href="{{ route('nhacungcap.tongquan') }}" class="nutvien ms-2">Kênh nhà cung cấp</a>
                    @elseif (! Auth::user()->laQuanTri())
                        <a href="#" class="nutvien ms-2" onclick="moCuaSo('nhacungcap'); return false;">Đăng ký nhà cung cấp</a>
                    @endif
                @endguest
            </div>
            <div class="col-md-6">
                @if (file_exists(public_path('images/ca/7.jpg')))
                    <img src="{{ asset('images/ca/7.jpg') }}" alt="Cá cảnh">
                @endif
            </div>
        </div>
    </section>
    {{-- Gợi ý sản phẩm cá nhân hóa --}}
    @if ($coDuLieuCaNhanHoa)
        <section class="goiytrangchu" id="goiy-ca-nhan">
            <h2 class="tieudemuc">Gợi ý dành riêng cho bạn</h2>

            <div class="row g-4">
                @foreach ($danhSachCaNhanHoa as $ca)
                    @php
                        $duongdananh = $ca->hinhanh->first()?->duongdan;
                        $coanh = $duongdananh && file_exists(public_path($duongdananh));
                    @endphp

                    <div class="col-lg-4 col-md-6">
                        <div class="theca">
                            <div class="anhca">
                                <a href="{{ route('sanpham.chitiet', $ca->id_sanpham) }}" class="anhca d-block">
                                    @if ($coanh)
                                        <img src="{{ asset($duongdananh) }}" alt="{{ $ca->tensanpham }}">
                                    @endif
                                </a>
                            </div>

                            <div class="noidungthe">
                                <div class="tenca">{{ $ca->tensanpham }}</div>

                                <div class="tencuahang">
                                    {{ $ca->nhacungcap->tencuahang }}
                                </div>

                                <div class="giaca">
                                    {{ number_format($ca->gia, 0, ',', '.') }}đ
                                </div>

                                @auth
                                    <form action="{{ route('giohang.them', $ca->id_sanpham) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="nutcam w-100">Thêm vào giỏ</button>
                                    </form>
                                @else
                                    <a href="#" class="nutcam" onclick="moCuaSo('dangnhap'); return false;">
                                        Thêm vào giỏ
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Phân trang gợi ý --}}
            @if ($danhSachCaNhanHoa->lastPage() > 1)
                <nav class="phantrang" aria-label="Phân trang gợi ý">
                    @if ($danhSachCaNhanHoa->onFirstPage())
                        <span class="disabled">&laquo;</span>
                    @else
                        <a href="{{ $danhSachCaNhanHoa->previousPageUrl() }}#goiy-ca-nhan">&laquo;</a>
                    @endif

                    @for ($i = 1; $i <= $danhSachCaNhanHoa->lastPage(); $i++)
                        @if ($i === $danhSachCaNhanHoa->currentPage())
                            <span class="dangchon" aria-current="page">{{ $i }}</span>
                        @else
                            <a href="{{ $danhSachCaNhanHoa->url($i) }}">{{ $i }}</a>
                        @endif
                    @endfor

                    @if ($danhSachCaNhanHoa->hasMorePages())
                        <a href="{{ $danhSachCaNhanHoa->nextPageUrl() }}#goiy-ca-nhan">&raquo;</a>
                    @else
                        <span class="disabled">&raquo;</span>
                    @endif
                </nav>
            @endif
        </section>
    @endif

    {{-- Cửa hàng uy tín --}}
    <h2 class="tieudemuc" id="muc-cua-hang">Cửa hàng uy tín</h2>
    <div class="row g-3" id="danhsach-cuahang">
        @forelse ($cuahang as $ch)
            <div class="col-lg-3 col-md-4 col-6 the-cua-hang">
                <a href="{{ route('sanpham.danhsach', ['cuahang' => [$ch->id_nhacungcap]]) }}" class="thecuahang">
                    <div class="chucaidau">{{ mb_strtoupper(mb_substr($ch->tencuahang, 0, 1)) }}</div>

                    <div class="tencuahangthe">{{ $ch->tencuahang }}</div>

                    <div class="diachicuahang">
                        <i class="fas fa-location-dot"></i> {{ $ch->diachi }}
                    </div>

                    @if ($ch->khoang_cach_km !== null)
                        <div class="khoangcach">
                            <i class="fas fa-map-marker-alt"></i>
                            Cách bạn {{ $ch->khoang_cach_km }} km
                        </div>
                    @endif

                    @if ($ch->mota)
                        <p class="motacuahang">{{ Str::limit($ch->mota, 70) }}</p>
                    @endif

                    <div class="soluongcuahang">{{ $ch->soluong }} sản phẩm</div>
                </a>
            </div>
        @empty
            <p class="text-secondary">Chưa có cửa hàng nào.</p>
        @endforelse
    </div>

    @if ($cuahang->lastPage() > 1)
        <nav class="phantrang" aria-label="Phân trang cửa hàng">
            @if (! $cuahang->onFirstPage())
                <a href="{{ $cuahang->previousPageUrl() }}#muc-cua-hang" aria-label="Trang trước">&laquo;</a>
            @endif

            @for ($i = 1; $i <= $cuahang->lastPage(); $i++)
                @if ($i === $cuahang->currentPage())
                    <span class="dangchon" aria-current="page">{{ $i }}</span>
                @else
                    <a href="{{ $cuahang->url($i) }}#muc-cua-hang">{{ $i }}</a>
                @endif
            @endfor

            @if ($cuahang->hasMorePages())
                <a href="{{ $cuahang->nextPageUrl() }}#muc-cua-hang" aria-label="Trang sau">&raquo;</a>
            @endif
        </nav>
    @endif

    {{-- Cá mới đăng bán: chỉ hiện sản phẩm đã duyệt và đang bán --}}
    <h2 class="tieudemuc" id="canhmoi">Cá mới đăng bán</h2>
    <div class="row g-4">
        @forelse ($danhsachca as $ca)
            @php
                $duongdananh = $ca->hinhanh->first()?->duongdan;
                $coanh = $duongdananh && file_exists(public_path($duongdananh));
            @endphp
            <div class="col-lg-4 col-md-6">
                <div class="theca">
                    <div class="anhca">
                       <a href="{{ route('sanpham.chitiet', $ca->id_sanpham) }}" class="anhca d-block">
                            @if ($coanh)
                                <img src="{{ asset($duongdananh) }}" alt="{{ $ca->tensanpham }}">
                            @endif
                        </a>
                    </div>
                    <div class="noidungthe">
                        <div class="tenca">{{ $ca->tensanpham }}</div>
                        <div class="tencuahang">
                            {{ $ca->nhacungcap->tencuahang }}
                        </div>

                        @if ($ca->khoang_cach_km !== null)
                            <div class="khoangcach">
                                <i class="fas fa-location-dot"></i>
                                Cách bạn {{ $ca->khoang_cach_km }} km
                            </div>
                        @endif

                        <div class="giaca">{{ number_format($ca->gia, 0, ',', '.') }}đ</div>
                        @auth
                            <form action="{{ route('giohang.them', $ca->id_sanpham) }}" method="POST">
                                @csrf
                                <button type="submit" class="nutcam w-100">Thêm vào giỏ</button>
                            </form>
                        @else
                            <a href="#" class="nutcam" onclick="moCuaSo('dangnhap'); return false;">Thêm vào giỏ</a>
                        @endauth
                    </div>
                </div>
            </div>
        @empty
            <p class="text-secondary">Chưa có sản phẩm nào.</p>
        @endforelse
    </div>
        @if ($danhsachca->lastPage() > 1)
        <nav class="phantrang" aria-label="Phân trang">
            @if (! $danhsachca->onFirstPage())
                <a href="{{ $danhsachca->previousPageUrl() }}" aria-label="Trang trước">&laquo;</a>
            @endif

            @for ($i = 1; $i <= $danhsachca->lastPage(); $i++)
                @if ($i === $danhsachca->currentPage())
                    <span class="dangchon" aria-current="page">{{ $i }}</span>
                @else
                    <a href="{{ $danhsachca->url($i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if ($danhsachca->hasMorePages())
                <a href="{{ $danhsachca->nextPageUrl() }}" aria-label="Trang sau">&raquo;</a>
            @endif
        </nav>
    @endif
@endsection