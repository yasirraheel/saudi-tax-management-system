@php($lead = $lead ?? null)
<div class="grid2">
  <div class="field"><label>Business name *</label><input class="input" type="text" name="business_name" value="{{ old('business_name', $lead?->business_name) }}" required></div>
  <div class="field"><label>Phone / WhatsApp *</label><input class="input" type="text" name="phone" value="{{ old('phone', $lead?->phone) }}" required></div>
</div>
<div class="grid3">
  <div class="field"><label>Category</label><input class="input" type="text" name="category" value="{{ old('category', $lead?->category) }}" placeholder="Trading, Restaurant, Auto Parts"></div>
  <div class="field"><label>City</label><input class="input" type="text" name="city" value="{{ old('city', $lead?->city) }}" placeholder="Riyadh"></div>
  <div class="field"><label>Status</label>
    <select class="input" name="status">
      @foreach($statuses as $key => $label)
      <option value="{{ $key }}" @selected(old('status', $lead?->status ?? 'new') === $key)>{{ $label }}</option>
      @endforeach
    </select>
  </div>
</div>
<div class="grid3">
  <div class="field"><label>Website</label><input class="input" type="text" name="website" value="{{ old('website', $lead?->website) }}" placeholder="https://"></div>
  <div class="field"><label>Email</label><input class="input" type="email" name="email" value="{{ old('email', $lead?->email) }}" placeholder="info@company.sa"></div>
  <div class="field"><label>Google Maps URL</label><input class="input" type="text" name="maps_url" value="{{ old('maps_url', $lead?->maps_url) }}"></div>
</div>
<div class="field"><label>Address</label><input class="input" type="text" name="address" value="{{ old('address', $lead?->address) }}"></div>
<div class="field"><label>Description</label><textarea class="input" name="description" rows="3" placeholder="What this business does">{{ old('description', $lead?->description) }}</textarea></div>
<div class="field"><label>Services</label><textarea class="input" name="services" rows="2" placeholder="Services they offer, separated by commas">{{ old('services', $lead?->services) }}</textarea></div>
<div class="grid3">
  <div class="field"><label>Rating</label><input class="input" type="number" name="rating" step="0.1" min="0" max="5" value="{{ old('rating', $lead?->rating) }}"></div>
  <div class="field"><label>Reviews count</label><input class="input" type="number" name="reviews_count" min="0" value="{{ old('reviews_count', $lead?->reviews_count) }}"></div>
  <div class="field"><label>Source</label><input class="input" type="text" name="source" value="{{ old('source', $lead?->source ?? 'Google Maps') }}"></div>
</div>
<div class="grid2">
  <div class="field"><label>Contacted on</label><input class="input" type="date" name="contacted_at" value="{{ old('contacted_at', $lead?->contacted_at?->toDateString()) }}"></div>
  <div class="field"><label>Follow up on</label><input class="input" type="date" name="follow_up_at" value="{{ old('follow_up_at', $lead?->follow_up_at?->toDateString()) }}"></div>
</div>
<div class="field"><label>Notes</label><textarea class="input" name="notes" rows="3" placeholder="What was said, what they need, next step">{{ old('notes', $lead?->notes) }}</textarea></div>
