<fieldset class="art-options"><legend>Server identity</legend>
<p>PNG, JPEG or WebP up to 4 MB each. Use artwork you have permission to share.</p>
@foreach(['logo'=>'Logo','cover'=>'Background artwork'] as $key=>$label)
@php($url = isset($egg) ? ($key==='logo'?$egg->logoUrl():$egg->coverUrl()) : null)
<div class="art-upload">
<img @if($url)src="{{ $url }}"@else hidden @endif alt="{{ $label }} preview" class="art-{{ $key }}">
<label>{{ $label }}<input type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp"></label>
@if(isset($egg)&&$egg->{$key.'_file'})<label><input type="checkbox" name="reset_{{ $key }}" value="1"> Restore default</label>@endif
</div>
@endforeach
<a href="/logos/NOTICE.txt">Logo credits</a></fieldset>
<div class="field">
<label for="category">Category</label>
<input class="control" id="category" name="category" maxlength="80" value="{{ old('category', $egg->category ?? '') }}">
</div>
