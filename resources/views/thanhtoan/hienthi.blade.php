
@extends('bocuc.khung')

@section('tieude', 'Thanh toán - AquaMarket')

@section('noidung')
<div class="dausanpham">
    <h1>Thanh toán</h1>
</div>

<div class="trangthanhtoan">
    <form action="{{ route('thanhtoan.dathang') }}" method="POST" id="formthanhtoan">
        @csrf

        <input type="hidden" name="vido" id="vido" value="{{ $vidoKhach }}">
        <input type="hidden" name="kinhdo" id="kinhdo" value="{{ $kinhdoKhach }}">

        {{-- Thông tin người nhận --}}
        <div class="thongtinnguoinhan">
            <h3><i class="fas fa-user"></i> Thông tin người nhận</h3>

            <div class="mb-3">
                <label for="hotennguoinhan">Họ và tên người nhận</label>
                <input type="text" name="hotennguoinhan" id="hotennguoinhan"
                       value="{{ $nguoidung->hoten }}" required>
            </div>

            <div class="mb-3">
                <label for="sodienthoai">Số điện thoại</label>
                <input type="text" name="sodienthoai" id="sodienthoai"
                       value="{{ $nguoidung->sodienthoai }}" required>
            </div>

            <div class="mb-0">
                <label for="diachinhanhang">Địa chỉ nhận hàng</label>
                <input type="text" name="diachinhanhang" id="diachinhanhang"
                       value="{{ request('diachinhanhang') }}" required>

                <button type="button" class="nutvien" id="nuttinhphi"
                    data-url="{{ route('thanhtoan.tinhphi') }}"
                    data-trang-thanh-toan="{{ route('thanhtoan.hienthi') }}">
                    <i class="fas fa-truck"></i> Tính phí vận chuyển
                </button>

                <div id="thongbaovitri" role="status" aria-live="polite"></div>
            </div>
        </div>

        {{-- Danh sách sản phẩm theo cửa hàng --}}
        @foreach ($theocuahang as $idNhacungcap => $cacdong)
            <div class="sanphamthanhtoan">
                <div class="tieudecuahangthanhtoan">
                    <i class="fas fa-store"></i>
                    {{ $cacdong->first()->sanpham->nhacungcap->tencuahang }}
                </div>

                @foreach ($cacdong as $d)
                    @php
                        $sp = $d->sanpham;
                        $duongdan = $sp->hinhanh->first()?->duongdan;
                        $coanh = $duongdan && file_exists(public_path($duongdan));
                    @endphp

                    <div class="dongthanhtoan">
                        <div class="anhthanhtoan">
                            @if ($coanh)
                                <img src="{{ asset($duongdan) }}" alt="{{ $sp->tensanpham }}">
                            @endif
                        </div>

                        <div class="thongtinsanphamthanhtoan">
                            <div class="tensanphamthanhtoan">
                                {{ $sp->tensanpham }}
                            </div>
                            <div class="giathanhtoan">
                                {{ number_format($sp->gia, 0, ',', '.') }}đ
                            </div>
                            <div class="text-white-50">
                                Số lượng: {{ $d->soluong }}
                            </div>
                        </div>

                        <div class="thanhtienmotasanpham">
                            {{ number_format($d->soluong * $sp->gia, 0, ',', '.') }}đ
                        </div>
                    </div>
                @endforeach

                <div class="chitietphiship">
                    <span>Tiền hàng</span>
                    <strong>
                        {{ number_format($cacdong->sum(fn ($d) => $d->soluong * $d->sanpham->gia), 0, ',', '.') }}đ
                    </strong>
                </div>

                <div class="chitietphiship">
                    <span>Phí vận chuyển</span>
                    <strong>
                        {{ number_format($phishipcuahang[$idNhacungcap]['phiship'], 0, ',', '.') }}đ
                    </strong>
                </div>
            </div>
        @endforeach

        {{-- Tổng thanh toán --}}
        <div class="tongthanhtoan">
            <div class="dongtongtien">
                <span>Tổng tiền hàng</span>
                <strong>{{ number_format($tongtien, 0, ',', '.') }}đ</strong>
            </div>

            <div class="dongtongtien">
                <span>Tổng phí vận chuyển</span>
                <strong>{{ number_format($tongPhiShip, 0, ',', '.') }}đ</strong>
            </div>

            <div class="dongtongtien cuoicung">
                <span>Tổng thanh toán</span>
                <strong>{{ number_format($tongthanhtoan, 0, ',', '.') }}đ</strong>
            </div>
        </div>

        {{-- Phương thức thanh toán --}}
        <div class="thongtinnguoinhan">
            <h3><i class="fas fa-wallet"></i> Phương thức thanh toán</h3>

            <label class="chonphuongthucthanhtoan">
                <input type="radio" name="phuongthucthanhtoan"
                    value="cod" checked required>
                <span>
                    <i class="fas fa-money-bill-wave"></i>
                    Thanh toán khi nhận hàng (COD)
                </span>
            </label>

            <label class="chonphuongthucthanhtoan">
                <input type="radio" name="phuongthucthanhtoan"
                    value="vnpay">
                <span>
                    <i class="fas fa-credit-card"></i>
                    Thanh toán qua VNPay
                </span>
            </label>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
        <a href="{{ route('giohang.xem') }}" class="nutvien">
            <i class="fas fa-arrow-left"></i> Quay lại giỏ hàng
        </a>

        <button type="submit" class="nutcam">
            Xác nhận đặt hàng <i class="fas fa-arrow-right"></i>
        </button>
</div>
    </form>
</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {
        const diachi = document.getElementById('diachinhanhang');
        const vido = document.getElementById('vido');
        const kinhdo = document.getElementById('kinhdo');
        const nuttinhphi = document.getElementById('nuttinhphi');
        const thongbao = document.getElementById('thongbaovitri');

        // Khi khách thay đổi địa chỉ, xóa tọa độ cũ
        diachi.addEventListener('input', function () {
            vido.value = '';
            kinhdo.value = '';
        });

        nuttinhphi.addEventListener('click', async function () {
            const diachinhanhang = diachi.value.trim();

            if (!diachinhanhang) {
                thongbao.textContent = 'Vui lòng nhập địa chỉ nhận hàng.';
                return;
            }

            nuttinhphi.disabled = true;
            thongbao.textContent = 'Đang xác định vị trí từ địa chỉ...';

            try {
                const duLieu = new FormData();
                duLieu.append('_token', '{{ csrf_token() }}');
                duLieu.append('diachinhanhang', diachinhanhang);

                const phanHoi = await fetch(nuttinhphi.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json'
                    },
                    body: duLieu
                });

                const ketQua = await phanHoi.json();

                if (!phanHoi.ok || !ketQua.thanhcong) {
                    throw new Error(ketQua.thongbao || 'Không thể xác định địa chỉ.');
                }

                vido.value = ketQua.vido;
                kinhdo.value = ketQua.kinhdo;

                thongbao.textContent = 'Đã xác định địa chỉ. Đang cập nhật phí vận chuyển...';

                const duongdan = new URL(
                    nuttinhphi.dataset.trangThanhToan,
                    window.location.origin
                );

                duongdan.searchParams.set('vido', ketQua.vido);
                duongdan.searchParams.set('kinhdo', ketQua.kinhdo);
                duongdan.searchParams.set('diachinhanhang', diachinhanhang);

                window.location.href = duongdan.toString();

            } catch (loi) {
                thongbao.textContent = loi.message;
                nuttinhphi.disabled = false;
            }
        });
    });

</script>
@endsection
