<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RecurringProfile extends Model
{
    protected $table = 'recurring_profiles';
    protected $guarded = [];
    protected $casts = [
        'starts_on' => 'date', 'next_run_on' => 'date', 'ends_on' => 'date', 'last_run_on' => 'date',
        'discount_after_tax' => 'boolean',
    ];
    public function contact() { return $this->belongsTo(Contact::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function tax() { return $this->belongsTo(Tax::class); }

    public function lineRows(): array
    {
        $rows = json_decode($this->lines ?? '[]', true);
        return is_array($rows) ? $rows : [];
    }

    public function typeLabel(): string
    {
        return ['invoice' => 'Recurring Invoice', 'bill' => 'Recurring Bill', 'expense' => 'Recurring Expense'][$this->type] ?? ucfirst($this->type);
    }

    public function frequencyLabel(): string
    {
        $every = (int) $this->frequency_every;
        $unit = $this->frequency_unit;
        return $every <= 1 ? 'Every '.$unit : "Every {$every} {$unit}s";
    }
}
