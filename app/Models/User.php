<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable implements JWTSubject {
 use HasFactory, Notifiable, HasRoles;
 protected $guard_name='api';
 protected $fillable=['name','email','phone','password','is_active','no_show_count','restricted_until'];
 protected $hidden=['password','remember_token'];
 protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean','restricted_until'=>'datetime']; }
 public function getJWTIdentifier(){return $this->getKey();}
 public function getJWTCustomClaims(): array{return [];}
 public function doctorProfile(){return $this->hasOne(Doctor::class);}
 public function patientAppointments(){return $this->hasMany(Appointment::class,'patient_id');}
 public function isRestricted(): bool{return $this->restricted_until && $this->restricted_until->isFuture();}
}
