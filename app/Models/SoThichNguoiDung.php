<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoThichNguoiDung extends Model
{
    protected $table = 'sothichnguoidung';

    protected $primaryKey = 'id_sothich';

    public $timestamps = false;

    protected $fillable = [
        'id_nguoidung',
        'id_loaica',
        'mucdoquantam',
    ];

    public function nguoidung()
    {
        return $this->belongsTo(
            NguoiDung::class,
            'id_nguoidung',
            'id_nguoidung'
        );
    }

    public function loaica()
    {
        return $this->belongsTo(
            LoaiCa::class,
            'id_loaica',
            'id_loaica'
        );
    }
}