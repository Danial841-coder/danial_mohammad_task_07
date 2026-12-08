<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class AppointmentRequest extends FormRequest {public function authorize():bool{return true;}public function rules():array{return ['patient_id'=>'sometimes|integer|exists:users,id','doctor_id'=>'required|integer|exists:doctors,id','starts_at'=>'required|date_format:Y-m-d H:i:s'];}}
