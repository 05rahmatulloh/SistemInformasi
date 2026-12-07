<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ModelEvaluationClass extends Model {
    public $timestamps = false;
    protected $fillable = ['model_evaluation_id','label','precision','recall','f1_score','support'];
}
