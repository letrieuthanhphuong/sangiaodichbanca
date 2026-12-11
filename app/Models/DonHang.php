<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonHang extends Model
{
    protected $table = 'donhang';
    protected $primaryKey = 'id_donhang';

    const CREATED_AT = 'ngaytao';
    const UPDATED_AT = 'ngaycapnhat';

    protected $fillable = [
        'id_nguoidung','hotennguoinhan','sodienthoai','diachinhanhang','tongtien','phivanchuyen',
        'phuongthucthanhtoan','trangthaithanhtoan','trangthaidonhang','magiaodich','lydohuy','ngayhuy',
    ];

    // Đơn hàng thuộc về một khách hàng
    public function nguoidung()
    {
        return $this->belongsTo(NguoiDung::class, 'id_nguoidung', 'id_nguoidung');
    }

    // Đơn hàng có nhiều chi tiết
    public function chitietdonhang()
    {
        return $this->hasMany(ChiTietDonHang::class, 'id_donhang', 'id_donhang');
    }
    public function giaohang()
    {
        return $this->hasMany(Giaohang::class, 'id_donhang', 'id_donhang');
    }
}
