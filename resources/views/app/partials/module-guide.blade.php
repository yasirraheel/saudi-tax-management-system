@php $guideData = \App\Support\ModuleGuides::get($guide ?? ''); @endphp
@if($guideData)
<div class="guide card">
  @foreach(['en' => 'ltr', 'ar' => 'rtl'] as $glang => $gdir)
    @php $gc = $guideData[$glang]; @endphp
    <div class="guide-lang guide-{{ $glang }}" dir="{{ $gdir }}" lang="{{ $glang }}">
      <div class="guide-head">
        <span class="guide-badge">{{ $glang === 'ar' ? 'دليل الوحدة' : 'Module guide' }}</span>
        <h3>{{ $gc['title'] }}</h3>
      </div>
      <p class="guide-intro">{{ $gc['intro'] }}</p>
      @if(!empty($gc['fields']))
        <h4 class="guide-h">{{ $glang === 'ar' ? 'الحقول، واحدًا واحدًا' : 'Fields, one by one' }}</h4>
        <div class="guide-fields">
          @foreach($gc['fields'] as $gf)
            <div class="guide-field"><b>{{ $gf[0] }}</b><span>{{ $gf[1] }}</span></div>
          @endforeach
        </div>
      @endif
      <div class="guide-cols">
        <div class="guide-col good">
          <h4 class="guide-h">{{ $glang === 'ar' ? 'الفوائد' : 'Benefits' }}</h4>
          <ul>@foreach($gc['pros'] as $gp)<li>{{ $gp }}</li>@endforeach</ul>
        </div>
        <div class="guide-col bad">
          <h4 class="guide-h">{{ $glang === 'ar' ? 'انتبه: أخطاء وأضرار شائعة' : 'Watch out: common mistakes and risks' }}</h4>
          <ul>@foreach($gc['cons'] as $gp)<li>{{ $gp }}</li>@endforeach</ul>
        </div>
      </div>
      @if(!empty($gc['tip']))
        <p class="guide-tip"><b>{{ $glang === 'ar' ? 'نصيحة عملية: ' : 'Practical tip: ' }}</b>{{ $gc['tip'] }}</p>
      @endif
    </div>
  @endforeach
</div>
@endif
