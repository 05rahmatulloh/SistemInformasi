<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PredictionLog extends Model {
    protected $fillable = ['model_evaluation_id','input_values','label_prediksi','probabilitas','user_id','ip_address'];
    protected $casts = ['input_values' => 'array'];
}
