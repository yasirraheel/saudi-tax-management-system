@php $b = $budget ?? null; $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; @endphp
<div class="grid3">
  <div class="field"><label>Budget name *</label><input name="name" required value="{{ old('name', $b->name ?? '') }}" placeholder="e.g. 2027 operating budget"></div>
  <div class="field"><label>Fiscal year *</label><input name="fiscal_year" type="number" min="2000" max="2100" required value="{{ old('fiscal_year', $b->fiscal_year ?? now()->year) }}"></div>
  <div class="field"><label>Budget period *</label><select name="period">@foreach(\App\Models\Budget::PERIODS as $per)<option {{ old('period', $b->period ?? 'Monthly') === $per ? 'selected' : '' }}>{{ $per }}</option>@endforeach</select></div>
</div>
<p class="muted" style="margin:14px 0 10px">Enter the planned amount per account per month. Leave a month at zero when nothing is planned. The Budget vs Actuals report compares these figures with the real journal balances.</p>
@foreach($accounts->groupBy('type') as $type => $group)
  <h3 style="margin:18px 0 8px">{{ $type }}</h3>
  <div class="tbl-wrap"><table class="data budget-grid">
    <tr><th>Account</th>@foreach($months as $m)<th class="num">{{ $m }}</th>@endforeach<th class="num">Total</th></tr>
    @foreach($group as $a)
      @php $rowVals = $b ? $b->monthsFor($a->id) : array_fill(0, 12, 0); @endphp
      <tr>
        <td style="white-space:nowrap">{{ $a->name }}</td>
        @foreach(range(0, 11) as $i)
          <td class="num"><input class="budget-cell" type="number" step="0.01" min="0" name="amounts[{{ $a->id }}][{{ $i }}]" value="{{ $rowVals[$i] ?: '' }}" style="width:86px"></td>
        @endforeach
        <td class="num"><b>{{ number_format(array_sum($rowVals), 2) }}</b></td>
      </tr>
    @endforeach
  </table></div>
@endforeach
