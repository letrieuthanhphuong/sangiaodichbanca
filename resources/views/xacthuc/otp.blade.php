{{-- Cửa sổ nhập mã OTP. Mã gốc không bao giờ được hiện ra trang, chỉ gửi qua email. --}}
@php
    $otpdangky = session('otp_dangky');
@endphp
<div class="hopxacthuc">
    <button type="button" class="nutdong" onclick="dongCuaSo()">&times;</button>

    <div class="bieutuongxacthuc"><i class="fas fa-shield-halved"></i></div>
    <h2>Xác nhận mã OTP</h2>
    <p class="ghichuxacthuc" style="text-align: center;">
        Nhập mã 6 số đã gửi tới
        @if (! empty($otpdangky['email']))
            <strong>{{ $otpdangky['email'] }}</strong>
        @endif
        (hiệu lực 5 phút). Chưa thấy thư thì kiểm tra mục thư rác.
    </p>

    <form method="POST" action="{{ route('dangky.xacnhanotp') }}">
        @csrf
        <div class="onhap">
            <input type="text" name="otp" placeholder="Nhập mã OTP 6 số"
                   maxlength="6" pattern="[0-9]{6}" inputmode="numeric"
                   autocomplete="one-time-code" required>
        </div>

        <button type="submit" class="nutchinh">Xác nhận</button>
    </form>

    <div class="chuyenhuong">
        Chưa nhận được mã?
        <form method="POST" action="{{ route('dangky.guilaiotp') }}" class="d-inline m-0">
            @csrf
            <button type="submit" class="nutchu" style="color: var(--mauxanh);">Gửi lại mã</button>
        </form>
        <br>
        <a href="#" onclick="moCuaSo('dangky'); return false;">Quay lại đăng ký</a>
    </div>
</div>